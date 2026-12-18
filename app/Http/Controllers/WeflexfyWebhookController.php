<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\WeflexfyPaymentService;
use App\Services\WeflexfyWebhookToken;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class WeflexfyWebhookController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'webhook' => 'weflexfy',
        ]);
    }

    public function __invoke(Request $request, WeflexfyWebhookToken $tokens, WeflexfyPaymentService $payments): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'requestType' => 'required|string|in:payment,transfer',
        ]);

        if ($validator->fails()) {
            logger()->warning('Weflexfy webhook payload rejected.', [
                'request_type' => $request->input('requestType'),
                'keys' => array_keys($request->all()),
            ]);

            return response()->json([
                'message' => 'Invalid webhook payload.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $payload = $tokens->decodeAndVerify($validated['token']);
        } catch (RuntimeException $e) {
            logger()->warning('Weflexfy webhook signature rejected.', [
                'request_type' => $validated['requestType'],
                'reason' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $requestToken = $payload['requestToken'] ?? null;
        if (!is_string($requestToken) || $requestToken === '') {
            return response()->json(['message' => 'Missing payment request token.'], 422);
        }

        $payment = Payment::where('request_token', $requestToken)->first();
        if (!$payment) {
            logger()->warning('Weflexfy webhook referenced unknown request token.', [
                'request_type' => $validated['requestType'],
            ]);

            return response()->json(['message' => 'Payment request not found.'], 404);
        }

        if ($validated['requestType'] === 'transfer') {
            return $this->recordTransferUpdate($payment, $payload);
        }

        return $this->recordPaymentUpdate($payment, $payload, $payments);
    }

    private function recordTransferUpdate(Payment $payment, array $payload): JsonResponse
    {
        $transferReference = $payload['transferRef'] ?? null;
        $parentPaymentReference = $payload['paymentRef'] ?? null;
        $status = $payload['status'] ?? null;
        if (
            isset($payload['paymentMethod'])
            || !is_string($transferReference) || $transferReference === ''
            || !is_string($parentPaymentReference) || $parentPaymentReference === ''
            || !is_string($status) || $status === ''
        ) {
            return response()->json(['message' => 'Malformed transfer update.'], 422);
        }
        if ($payment->payment_reference && $payment->payment_reference !== $parentPaymentReference) {
            return response()->json(['message' => 'Transfer does not match its payment.'], 422);
        }

        DB::transaction(function () use ($payment, $payload, $transferReference, $parentPaymentReference, $status): void {
            $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $transfers = $lockedPayment->transfers ?? [];
            $found = false;

            foreach ($transfers as &$transfer) {
                if (($transfer['transferRef'] ?? null) === $transferReference) {
                    $transfer['status'] = strtoupper($status);
                    $found = true;
                    break;
                }
            }
            unset($transfer);

            if (!$found) {
                $entry = [
                    'transferRef' => $transferReference,
                    'status' => strtoupper($status),
                ];
                if (isset($payload['amount']) && is_numeric($payload['amount'])) {
                    $entry['amount'] = $payload['amount'];
                }
                if (is_string($payload['recipientNumber'] ?? null) && $payload['recipientNumber'] !== '') {
                    $entry['recipientNumber'] = $payload['recipientNumber'];
                }
                if (isset($payload['payload']) && is_array($payload['payload'])) {
                    $entry['payload'] = $payload['payload'];
                }
                $transfers[] = $entry;
            }

            $lockedPayment->update(['transfers' => $transfers]);
            if (!$lockedPayment->payment_reference) {
                $lockedPayment->update(['payment_reference' => $parentPaymentReference]);
            }
        });

        return response()->json(['received' => true]);
    }

    private function recordPaymentUpdate(Payment $payment, array $payload, WeflexfyPaymentService $payments): JsonResponse
    {
        $status = strtoupper((string) ($payload['status'] ?? ''));
        $statusMap = [
            'PENDING' => 'pending',
            'SUCCESS' => 'succeeded',
            'COMPLETED' => 'succeeded',
            'FAILED' => 'failed',
        ];

        if (!isset($statusMap[$status])) {
            return response()->json(['message' => 'Unsupported payment status.'], 422);
        }

        if (!isset($payload['amount']) || !is_numeric($payload['amount']) || (int) round((float) $payload['amount']) !== $payment->amount) {
            return response()->json(['message' => 'Payment amount does not match the application.'], 422);
        }

        if (isset($payload['currency']) && strtoupper((string) $payload['currency']) !== 'RWF') {
            return response()->json(['message' => 'Payment currency does not match the application.'], 422);
        }

        $newStatus = $statusMap[$status];
        $reference = $payload['paymentRef'] ?? null;
        $paymentMethod = $payload['paymentMethod'] ?? null;

        // requestType is outside the signed token, so reject transfer shapes and require
        // payment metadata before marking a payment succeeded.
        if (isset($payload['transferRef'])) {
            return response()->json(['message' => 'Malformed payment event.'], 422);
        }

        if ($reference !== null && !is_string($reference)) {
            return response()->json(['message' => 'Malformed payment reference.'], 422);
        }

        if ($paymentMethod !== null && !is_string($paymentMethod)) {
            return response()->json(['message' => 'Malformed payment event.'], 422);
        }

        if ($newStatus === 'succeeded' && ($reference === null || $reference === '' || $paymentMethod === null || $paymentMethod === '')) {
            return response()->json(['message' => 'Malformed payment confirmation.'], 422);
        }

        $cleanReference = is_string($reference) && $reference !== '' ? $reference : null;
        $cleanPaymentMethod = is_string($paymentMethod) && $paymentMethod !== '' ? $paymentMethod : null;

        if ($cleanReference !== null && Payment::where('payment_reference', $cleanReference)->whereKeyNot($payment->id)->exists()) {
            return response()->json(['message' => 'Payment reference is already assigned.'], 409);
        }

        try {
            $payments->applyPaymentOutcome(
                $payment,
                $newStatus,
                $cleanReference,
                $cleanPaymentMethod
            );
        } catch (UniqueConstraintViolationException|RuntimeException) {
            return response()->json(['message' => 'Payment reference could not be recorded.'], 409);
        }

        return response()->json(['received' => true]);
    }
}

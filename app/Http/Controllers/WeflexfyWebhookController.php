<?php

namespace App\Http\Controllers;

use App\Mail\ApplicationPaymentConfirmedStudentMail;
use App\Mail\CommissionVerifiedInfluencerMail;
use App\Models\Application;
use App\Models\Payment;
use App\Services\WeflexfyWebhookToken;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class WeflexfyWebhookController extends Controller
{
    public function __invoke(Request $request, WeflexfyWebhookToken $tokens): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string',
            'requestType' => 'required|string|in:payment,transfer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid webhook payload.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        try {
            $payload = $tokens->decodeAndVerify($validated['token']);
        } catch (RuntimeException) {
            return response()->json(['message' => 'Invalid webhook signature.'], 401);
        }

        $requestToken = $payload['requestToken'] ?? null;
        if (!is_string($requestToken) || $requestToken === '') {
            return response()->json(['message' => 'Missing payment request token.'], 422);
        }

        $payment = Payment::where('request_token', $requestToken)->first();
        if (!$payment) {
            return response()->json(['message' => 'Payment request not found.'], 404);
        }

        if ($validated['requestType'] === 'transfer') {
            return $this->recordTransferUpdate($payment, $payload);
        }

        return $this->recordPaymentUpdate($payment, $payload);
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

    private function recordPaymentUpdate(Payment $payment, array $payload): JsonResponse
    {
        $status = strtoupper((string) ($payload['status'] ?? ''));
        $statusMap = [
            'PENDING' => 'pending',
            'SUCCESS' => 'succeeded',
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

        $notifyStudent = false;
        $notifyInfluencer = false;

        try {
            DB::transaction(function () use ($payment, $newStatus, $cleanReference, $cleanPaymentMethod, &$notifyStudent, &$notifyInfluencer): void {
                $lockedPayment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

                // A repeated or delayed failure event must never downgrade a confirmed payment.
                if ($lockedPayment->status === 'succeeded' && $newStatus !== 'succeeded') {
                    return;
                }

                $lockedPayment->update([
                    'status' => $newStatus,
                    'payment_reference' => $cleanReference ?? $lockedPayment->payment_reference,
                    'payment_method' => $cleanPaymentMethod ?? $lockedPayment->payment_method,
                    'paid_at' => $newStatus === 'succeeded' ? ($lockedPayment->paid_at ?? now()) : $lockedPayment->paid_at,
                    'failure_reason' => $newStatus === 'failed' ? 'Payment was declined or cancelled.' : null,
                ]);

                if ($newStatus !== 'succeeded') {
                    return;
                }

                $application = Application::whereKey($lockedPayment->application_id)->lockForUpdate()->firstOrFail();
                if ($application->payment_status !== 'verified_paid') {
                    $application->update([
                        'payment_status' => 'verified_paid',
                        'payout_status' => $application->influencer_id ? 'confirmed' : 'unearned',
                        'verified_at' => now(),
                        'verified_by' => null,
                    ]);
                    $notifyStudent = true;
                    $notifyInfluencer = (bool) $application->influencer_id && (bool) $application->influencer?->email;
                }
            });
        } catch (UniqueConstraintViolationException|RuntimeException) {
            return response()->json(['message' => 'Payment reference could not be recorded.'], 409);
        }

        if ($notifyStudent || $notifyInfluencer) {
            $application = $payment->application()->with('influencer')->first();
            try {
                if ($notifyStudent && $application?->email) {
                    Mail::to($application->email)->send(new ApplicationPaymentConfirmedStudentMail($application));
                }
                if ($notifyInfluencer && $application?->influencer?->email) {
                    Mail::to($application->influencer->email)->send(new CommissionVerifiedInfluencerMail($application, 'verified'));
                }
            } catch (\Throwable $e) {
                logger()->error('Payment confirmation email failed.', [
                    'application_reference' => $application?->reference_no,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return response()->json(['received' => true]);
    }
}

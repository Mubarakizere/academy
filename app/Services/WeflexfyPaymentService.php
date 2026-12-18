<?php

namespace App\Services;

use App\Mail\ApplicationPaymentConfirmedStudentMail;
use App\Mail\CommissionVerifiedInfluencerMail;
use App\Mail\NewApplicationAdminMail;
use App\Models\Application;
use App\Models\Payment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class WeflexfyPaymentService
{
    public function initiate(Application $application, Payment $payment): array
    {
        $accessKey = trim((string) config('services.weflexfy.access_key'));
        $secretKey = trim((string) config('services.weflexfy.secret_key'));
        $recipient = trim((string) config('services.weflexfy.transfer_recipient'));
        $percentage = (int) config('services.weflexfy.transfer_percentage', 100);

        if ($accessKey === '' || $secretKey === '' || $recipient === '') {
            throw new RuntimeException('Payment gateway credentials or transfer recipient are not configured.');
        }

        if ($percentage !== 100) {
            throw new RuntimeException('The configured single academy transfer must total 100 percent.');
        }

        if (!preg_match('/^\+[1-9][0-9]{6,14}$/', $recipient)) {
            throw new RuntimeException('The academy transfer recipient must use international phone format.');
        }

        $baseUrl = rtrim((string) config('services.weflexfy.base_url'), '/');
        if (!str_starts_with($baseUrl, 'https://')) {
            throw new RuntimeException('The payment gateway base URL must use HTTPS.');
        }

        $request = [
            'amount' => $payment->amount,
            'currency' => 'RWF',
            'billName' => $application->full_name,
            'billEmail' => $application->email,
            'transfers' => [[
                'percentage' => $percentage,
                'recipientNumber' => $recipient,
                'payload' => [
                    'applicationReference' => $application->reference_no,
                    'paymentId' => (string) $payment->id,
                ],
            ]],
        ];

        $billPhone = $this->formatPhone($application->phone_code, $application->phone);
        if (preg_match('/^\+[1-9][0-9]{6,14}$/', $billPhone)) {
            $request['billPhone'] = $billPhone;
        }

        $response = $this->gatewayClient($baseUrl, $accessKey, 30)
            ->asJson()
            ->post('/api/v1/payment/initiate', $request);

        if (!$response->successful()) {
            $providerMessage = $response->json('message');
            $detail = is_string($providerMessage) && $providerMessage !== ''
                ? ' (' . substr(trim($providerMessage), 0, 200) . ')'
                : '';
            throw new RuntimeException("The payment provider rejected the initiation request with HTTP {$response->status()}{$detail}.");
        }

        $body = $response->json();
        if (!is_array($body) || ($body['status'] ?? null) !== 'success' || !is_array($body['data'] ?? null)) {
            throw new RuntimeException('The payment provider returned an invalid initiation response.');
        }

        $data = $body['data'];
        $requestToken = $data['requestToken'] ?? null;
        $iframeUrl = $data['iframeUrl'] ?? null;

        if (strtoupper((string) ($data['currency'] ?? '')) !== 'RWF') {
            throw new RuntimeException('The payment provider returned the wrong currency.');
        }

        if (!is_numeric($data['amount'] ?? null) || (int) round((float) $data['amount']) !== $payment->amount) {
            throw new RuntimeException('The payment provider returned the wrong amount.');
        }

        if (!is_string($requestToken) || $requestToken === '' || !is_string($iframeUrl) || !$this->isTrustedCheckoutUrl($iframeUrl)) {
            throw new RuntimeException('The payment provider response did not contain a valid checkout URL and request token.');
        }

        $payment->update([
            'status' => 'pending',
            'request_token' => $requestToken,
            'iframe_url' => $iframeUrl,
            'transfers' => is_array($data['transfers'] ?? null) ? $data['transfers'] : [],
        ]);

        return [
            'iframe_url' => $iframeUrl,
            'request_token' => $requestToken,
        ];
    }

    /**
     * Reconcile a pending checkout against Weflexfy's API in case webhooks are delayed or missed.
     */
    public function syncPaymentStatus(Payment $payment): string
    {
        if (!in_array($payment->status, ['pending', 'initiating'], true) || !$payment->request_token) {
            return $payment->status;
        }

        $baseUrl = rtrim((string) config('services.weflexfy.base_url'), '/');
        if (!str_starts_with($baseUrl, 'https://')) {
            return $payment->status;
        }

        $accessKey = trim((string) config('services.weflexfy.access_key'));
        $token = rawurlencode($payment->request_token);

        try {
            $verifyResponse = $this->gatewayClient($baseUrl, $accessKey !== '' ? $accessKey : null)
                ->get("/api/v1/payment/verify/status/{$token}");
        } catch (\Throwable $e) {
            logger()->warning('Weflexfy status verification request failed.', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return $payment->status;
        }

        if (!$verifyResponse->successful()) {
            return $payment->status;
        }

        $gatewayStatus = strtoupper((string) $verifyResponse->json('status', ''));

        if ($gatewayStatus === 'FAILED') {
            $this->applyPaymentOutcome(
                $payment,
                'failed',
                null,
                null,
                'Payment was declined or cancelled at the gateway.'
            );

            return $payment->fresh()->status;
        }

        if (!in_array($gatewayStatus, ['COMPLETED', 'SUCCESS'], true)) {
            return $payment->status;
        }

        // Verify currency and exact tuition amount from transaction details before marking paid.
        try {
            $detailsResponse = $this->gatewayClient($baseUrl, $accessKey !== '' ? $accessKey : null)
                ->get("/api/v1/payment/get/transaction/details/{$token}");
        } catch (\Throwable $e) {
            logger()->warning('Weflexfy transaction details check failed.', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return $payment->status;
        }

        $details = $detailsResponse->successful() ? $detailsResponse->json() : null;
        if (!is_array($details)) {
            return $payment->status;
        }

        $detailsStatus = strtoupper((string) ($details['status'] ?? ''));
        $currency = strtoupper((string) ($details['currency'] ?? ''));

        if (
            !in_array($detailsStatus, ['COMPLETED', 'SUCCESS'], true)
            || $currency !== strtoupper((string) $payment->currency)
            || !isset($details['amount'])
            || !is_numeric($details['amount'])
            || (int) round((float) $details['amount']) !== $payment->amount
        ) {
            return $payment->status;
        }

        $reference = is_string($details['paymentRef'] ?? null) && $details['paymentRef'] !== ''
            ? $details['paymentRef']
            : null;
        if ($reference !== null && Payment::where('payment_reference', $reference)->whereKeyNot($payment->id)->exists()) {
            $reference = null;
        }

        $paymentMethod = is_string($details['paymentMethod'] ?? null) && $details['paymentMethod'] !== ''
            ? $details['paymentMethod']
            : null;

        try {
            $this->applyPaymentOutcome($payment, 'succeeded', $reference, $paymentMethod);
        } catch (UniqueConstraintViolationException|RuntimeException $e) {
            if ($reference !== null) {
                $this->applyPaymentOutcome($payment, 'succeeded', null, $paymentMethod);
            } else {
                logger()->warning('Weflexfy status sync update skipped due to concurrent conflict.', [
                    'payment_id' => $payment->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $payment->fresh()->status;
    }

    /**
     * Atomically record a confirmed or failed gateway outcome and notify recipients once on confirmation.
     */
    public function applyPaymentOutcome(
        Payment $payment,
        string $newStatus,
        ?string $cleanReference = null,
        ?string $cleanPaymentMethod = null,
        ?string $failureReason = null,
    ): void {
        $notifyStudent = false;
        $notifyInfluencer = false;

        DB::transaction(function () use (
            $payment,
            $newStatus,
            $cleanReference,
            $cleanPaymentMethod,
            $failureReason,
            &$notifyStudent,
            &$notifyInfluencer
        ): void {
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
                'failure_reason' => $newStatus === 'failed'
                    ? ($failureReason ?: 'Payment was declined or cancelled.')
                    : null,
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

        if ($notifyStudent || $notifyInfluencer) {
            $application = $payment->application()->with(['course', 'promoCode', 'influencer'])->first();
            if ($application) {
                if ($notifyStudent && $application->email) {
                    $this->sendMailSafely(
                        fn () => Mail::to($application->email)->send(new ApplicationPaymentConfirmedStudentMail($application)),
                        'student payment confirmed',
                        $application->reference_no
                    );
                }
                if ($notifyStudent) {
                    $this->sendMailSafely(
                        fn () => Mail::to(config('mail.from.address', 'admissions@divahouse.com'))->send(new NewApplicationAdminMail($application)),
                        'admin payment notification',
                        $application->reference_no
                    );
                }
                if ($notifyInfluencer && $application->influencer?->email) {
                    $this->sendMailSafely(
                        fn () => Mail::to($application->influencer->email)->send(new CommissionVerifiedInfluencerMail($application, 'verified')),
                        'influencer commission verified',
                        $application->reference_no
                    );
                }
            }
        }
    }

    public function sendMailSafely(callable $callback, string $label, string $referenceNo): void
    {
        try {
            $callback();
        } catch (\Throwable $e) {
            logger()->error("Mail sending failed ({$label}) for application {$referenceNo}: " . $e->getMessage());
        }
    }

    private function gatewayClient(string $baseUrl, ?string $accessKey = null, int $timeoutSeconds = 15): PendingRequest
    {
        $client = Http::baseUrl($baseUrl)
            ->acceptJson()
            ->connectTimeout(8)
            ->timeout($timeoutSeconds);

        if ($accessKey !== null && $accessKey !== '') {
            $client = $client->withHeaders(['access_key' => $accessKey]);
        }

        return $client;
    }

    private function formatPhone(string $phoneCode, string $phone): string
    {
        $code = preg_replace('/\D+/', '', $phoneCode) ?? '';
        $phone = trim($phone);
        $number = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($phone, '+')) {
            return '+' . $number;
        }

        if ($code !== '' && str_starts_with($number, $code)) {
            return '+' . $number;
        }

        $number = ltrim($number, '0');

        return '+' . $code . $number;
    }

    private function isTrustedCheckoutUrl(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && is_string($host)
            && ($host === 'weflexfy.com' || str_ends_with($host, '.weflexfy.com'));
    }
}

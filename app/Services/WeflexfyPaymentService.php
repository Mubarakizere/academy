<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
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

        $response = Http::baseUrl($baseUrl)
            ->acceptJson()
            ->asJson()
            ->withHeaders(['access_key' => $accessKey])
            ->connectTimeout(10)
            ->timeout(30)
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

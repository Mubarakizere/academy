<?php

namespace Tests\Feature;

use App\Mail\ApplicationConfirmationStudentMail;
use App\Mail\ApplicationPaymentConfirmedStudentMail;
use App\Mail\CommissionVerifiedInfluencerMail;
use App\Mail\NewApplicationAdminMail;
use App\Mail\PromoCodeUsedInfluencerMail;
use App\Models\Application;
use App\Models\Course;
use App\Models\Payment;
use App\Models\PromoCode;
use App\Models\User;
use App\Services\WeflexfyWebhookToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeflexfyPaymentTest extends TestCase
{
    use RefreshDatabase;

    private string $secretKey = 'test_weflexfy_secret_key_12345';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.weflexfy.base_url' => 'https://api.weflexfy.com',
            'services.weflexfy.access_key' => 'test_access_key',
            'services.weflexfy.secret_key' => $this->secretKey,
            'services.weflexfy.transfer_recipient' => '+250780000000',
            'services.weflexfy.transfer_percentage' => 100,
        ]);
    }

    public function test_application_submission_initiates_weflexfy_payment_and_returns_iframe_url(): void
    {
        Mail::fake();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'description' => 'Extensions training',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        Http::fake([
            'https://api.weflexfy.com/api/v1/payment/initiate' => Http::response([
                'message' => 'Payment initiated successfully',
                'status' => 'success',
                'data' => [
                    'requestToken' => '1137f53c-4128-4165-bb0e-bcf3f00ca149',
                    'amount' => '350000.00',
                    'currency' => 'RWF',
                    'iframeUrl' => 'https://weflexfy.com/payment/1137f53c-4128-4165-bb0e-bcf3f00ca149',
                    'transfers' => [[
                        'amount' => 340000,
                        'recipientNumber' => '0780000000',
                        'transferRef' => 'CRPWEC9619576068',
                        'status' => 'DRAFT',
                        'payload' => ['internalRef' => 'test'],
                    ]],
                ],
            ], 201),
        ]);

        $response = $this->postJson(route('apply.submit'), [
            'full_name' => 'Keza Grace',
            'email' => 'keza@example.com',
            'phone_code' => '+250',
            'phone' => '0788 123 456',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'experience' => 'Beginner',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'email' => 'keza@example.com',
                'currency' => 'RWF',
                'final_price' => 350000,
                'payment_status' => 'pending',
                'iframe_url' => 'https://weflexfy.com/payment/1137f53c-4128-4165-bb0e-bcf3f00ca149',
                'checkout_error' => null,
            ])
            ->assertJsonStructure(['status_url', 'retry_url']);

        Http::assertSent(function (HttpClientRequest $request): bool {
            $body = $request->data();

            return $request->url() === 'https://api.weflexfy.com/api/v1/payment/initiate'
                && $request->hasHeader('access_key', 'test_access_key')
                && $body['amount'] === 350000
                && $body['currency'] === 'RWF'
                && $body['billName'] === 'Keza Grace'
                && $body['billEmail'] === 'keza@example.com'
                && $body['billPhone'] === '+250788123456'
                && count($body['transfers']) === 1
                && $body['transfers'][0]['percentage'] === 100
                && $body['transfers'][0]['recipientNumber'] === '+250780000000';
        });

        $application = Application::firstOrFail();
        $payment = Payment::firstOrFail();

        $this->assertSame('pending_verification', $application->payment_status);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('1137f53c-4128-4165-bb0e-bcf3f00ca149', $payment->request_token);
        $this->assertSame('CRPWEC9619576068', $payment->transfers[0]['transferRef']);

        Mail::assertSent(NewApplicationAdminMail::class);
        Mail::assertSent(ApplicationConfirmationStudentMail::class, function (ApplicationConfirmationStudentMail $mail): bool {
            return $mail->checkoutUrl === 'https://weflexfy.com/payment/1137f53c-4128-4165-bb0e-bcf3f00ca149';
        });
    }

    public function test_application_submission_handles_provider_rejection_gracefully(): void
    {
        Mail::fake();

        $course = Course::create([
            'name' => 'Pro Makeup Artistry Masterclass',
            'slug' => 'pro-makeup',
            'price_rwf' => 450000,
            'duration' => '6 Weeks',
            'is_active' => true,
        ]);

        Http::fake([
            'https://api.weflexfy.com/api/v1/payment/initiate' => Http::response([
                'message' => 'Invalid access_key',
            ], 401),
        ]);

        $response = $this->postJson(route('apply.submit'), [
            'full_name' => 'Amina Wanjiku',
            'email' => 'amina@example.com',
            'phone_code' => '+254',
            'phone' => '712345678',
            'course_id' => $course->id,
            'location' => 'Nairobi',
            'schedule' => 'weekend',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'iframe_url' => null,
                'checkout_error' => 'Online checkout could not start. Admissions will contact you to help complete payment.',
            ]);

        $this->assertSame('failed', Payment::firstOrFail()->status);
        $this->assertSame('pending_verification', Application::firstOrFail()->payment_status);
    }

    public function test_zero_price_application_skips_gateway_and_marks_paid(): void
    {
        Mail::fake();
        Http::fake();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $influencer = User::factory()->create(['email' => 'influencer@example.com']);
        PromoCode::create([
            'code' => 'FULL100',
            'influencer_id' => $influencer->id,
            'discount_percent' => 100,
            'commission_percent' => 0,
            'is_active' => true,
        ]);

        $response = $this->postJson(route('apply.submit'), [
            'full_name' => 'Scholarship Student',
            'email' => 'free@example.com',
            'phone_code' => '+250',
            'phone' => '0780000000',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'evening',
            'promo_code' => 'FULL100',
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'final_price' => 0,
                'iframe_url' => null,
                'checkout_error' => null,
            ]);

        Http::assertNothingSent();
        $this->assertDatabaseCount('payments', 0);

        $application = Application::firstOrFail();
        $this->assertSame('verified_paid', $application->payment_status);
        $this->assertSame('confirmed', $application->payout_status);
        Mail::assertSent(PromoCodeUsedInfluencerMail::class);
    }

    public function test_webhook_returns_json_validation_error_even_without_accept_json_header(): void
    {
        $response = $this->call(
            'POST',
            '/webhooks/weflexfy',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode(['requestType' => 'invalid'])
        );

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_webhook_rejects_invalid_and_expired_jwt_signatures(): void
    {
        $expiredToken = $this->signJwt([
            'requestToken' => 'req-123',
            'exp' => time() - 60,
        ]);

        $this->postJson('/webhooks/weflexfy', [
            'token' => $expiredToken,
            'requestType' => 'payment',
        ])->assertStatus(401);

        $wrongSecretToken = $this->signJwt([
            'requestToken' => 'req-123',
        ], 'wrong_secret');

        $this->postJson('/webhooks/weflexfy', [
            'token' => $wrongSecretToken,
            'requestType' => 'payment',
        ])->assertStatus(401);

        $noneAlgToken = $this->base64UrlEncode(json_encode(['alg' => 'none', 'typ' => 'JWT']))
            . '.' . $this->base64UrlEncode(json_encode(['requestToken' => 'req-123']))
            . '.sig';

        $this->postJson('/webhooks/weflexfy', [
            'token' => $noneAlgToken,
            'requestType' => 'payment',
        ])->assertStatus(401);
    }

    public function test_webhook_handles_pending_failed_success_and_transfer_updates(): void
    {
        Mail::fake();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $influencer = User::factory()->create(['email' => 'partner@example.com']);
        $promo = PromoCode::create([
            'code' => 'DIVA10',
            'influencer_id' => $influencer->id,
            'discount_percent' => 10,
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        $application = Application::create([
            'reference_no' => 'DH-2026-ABCDEF',
            'full_name' => 'Grace Student',
            'email' => 'grace@example.com',
            'phone_code' => '+250',
            'phone' => '780000000',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'currency' => 'RWF',
            'original_price' => 350000,
            'discount_amount' => 35000,
            'final_price' => 315000,
            'promo_code_id' => $promo->id,
            'influencer_id' => $influencer->id,
            'commission_amount' => 31500,
            'payment_status' => 'pending_verification',
            'payout_status' => 'unearned',
        ]);

        $payment = Payment::create([
            'application_id' => $application->id,
            'provider' => 'weflexfy',
            'currency' => 'RWF',
            'amount' => 315000,
            'status' => 'pending',
            'request_token' => 'req-token-123',
            'transfers' => [[
                'amount' => 305000,
                'recipientNumber' => '+250780000000',
                'transferRef' => 'TRF-100',
                'status' => 'DRAFT',
            ]],
        ]);

        // 1. FAILED event without paymentMethod/paymentRef should still record failure cleanly
        $failedJwt = $this->signJwt([
            'requestToken' => 'req-token-123',
            'status' => 'FAILED',
            'amount' => 315000,
        ]);
        $this->postJson('/webhooks/weflexfy', [
            'token' => $failedJwt,
            'requestType' => 'payment',
        ])->assertOk()->assertJson(['received' => true]);

        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame('pending_verification', $application->fresh()->payment_status);

        // 2. Transfer JWT replayed as payment event must be rejected
        $transferJwt = $this->signJwt([
            'transferRef' => 'TRF-100',
            'paymentRef' => 'PAY-999',
            'requestToken' => 'req-token-123',
            'status' => 'SUCCESS',
            'amount' => 305000,
            'recipientNumber' => '+250780000000',
        ]);
        $this->postJson('/webhooks/weflexfy', [
            'token' => $transferJwt,
            'requestType' => 'payment',
        ])->assertStatus(422);

        // 3. Legitimate SUCCESS payment webhook marks payment + application paid and notifies
        $successJwt = $this->signJwt([
            'paymentRef' => 'PAY-999',
            'requestToken' => 'req-token-123',
            'status' => 'SUCCESS',
            'amount' => 315000,
            'paymentMethod' => 'MOBILE_MONEY',
        ]);
        $this->postJson('/webhooks/weflexfy', [
            'token' => $successJwt,
            'requestType' => 'payment',
        ])->assertOk()->assertJson(['received' => true]);

        $payment->refresh();
        $application->refresh();

        $this->assertSame('succeeded', $payment->status);
        $this->assertSame('PAY-999', $payment->payment_reference);
        $this->assertSame('MOBILE_MONEY', $payment->payment_method);
        $this->assertNotNull($payment->paid_at);

        $this->assertSame('verified_paid', $application->payment_status);
        $this->assertSame('confirmed', $application->payout_status);
        $this->assertNotNull($application->verified_at);

        Mail::assertSent(ApplicationPaymentConfirmedStudentMail::class, 1);
        Mail::assertSent(CommissionVerifiedInfluencerMail::class, 1);

        // 4. Transfer webhook updates transfer leg status
        $this->postJson('/webhooks/weflexfy', [
            'token' => $transferJwt,
            'requestType' => 'transfer',
        ])->assertOk()->assertJson(['received' => true]);

        $this->assertSame('SUCCESS', $payment->fresh()->transfers[0]['status']);

        // 5. Delayed FAILED event after SUCCESS must never downgrade confirmed payment
        $this->postJson('/webhooks/weflexfy', [
            'token' => $failedJwt,
            'requestType' => 'payment',
        ])->assertOk()->assertJson(['received' => true]);

        $this->assertSame('succeeded', $payment->fresh()->status);
        $this->assertSame('verified_paid', $application->fresh()->payment_status);
    }

    public function test_webhook_token_verifier_handles_trimmed_secrets_and_padded_base64url(): void
    {
        config(['services.weflexfy.secret_key' => "  {$this->secretKey} \n"]);

        $header = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']), true);
        $payload = $this->base64UrlEncode(json_encode(['requestToken' => 'abc', 'nbf' => time() - 5]), true);
        $sig = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$payload}", $this->secretKey, true), true);

        $decoded = app(WeflexfyWebhookToken::class)->decodeAndVerify("{$header}.{$payload}.{$sig}");

        $this->assertSame('abc', $decoded['requestToken']);
    }

    public function test_apply_page_renders_with_payment_postmessage_handler(): void
    {
        Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $this->get('/apply')
            ->assertOk()
            ->assertSee('PAYMENT_STATUS')
            ->assertSee('350,000 RWF');
    }

    public function test_webhook_rejects_amount_mismatch_duplicate_payment_ref_and_mismatched_transfer(): void
    {
        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $appA = Application::create([
            'reference_no' => 'DH-2026-AAAAA1',
            'full_name' => 'Alice',
            'email' => 'alice@example.com',
            'phone_code' => '+250',
            'phone' => '780000001',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'currency' => 'RWF',
            'original_price' => 350000,
            'discount_amount' => 0,
            'final_price' => 350000,
            'payment_status' => 'pending_verification',
            'payout_status' => 'unearned',
        ]);

        $appB = Application::create([
            'reference_no' => 'DH-2026-BBBBB2',
            'full_name' => 'Bob',
            'email' => 'bob@example.com',
            'phone_code' => '+250',
            'phone' => '780000002',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'currency' => 'RWF',
            'original_price' => 350000,
            'discount_amount' => 0,
            'final_price' => 350000,
            'payment_status' => 'pending_verification',
            'payout_status' => 'unearned',
        ]);

        Payment::create([
            'application_id' => $appA->id,
            'provider' => 'weflexfy',
            'currency' => 'RWF',
            'amount' => 350000,
            'status' => 'succeeded',
            'request_token' => 'req-aaa',
            'payment_reference' => 'PAY-USED',
        ]);

        Payment::create([
            'application_id' => $appB->id,
            'provider' => 'weflexfy',
            'currency' => 'RWF',
            'amount' => 350000,
            'status' => 'pending',
            'request_token' => 'req-bbb',
            'payment_reference' => 'PAY-BBB',
        ]);

        $wrongAmount = $this->signJwt([
            'paymentRef' => 'PAY-NEW',
            'requestToken' => 'req-bbb',
            'status' => 'SUCCESS',
            'amount' => 100,
            'paymentMethod' => 'CARD',
        ]);
        $this->postJson('/webhooks/weflexfy', [
            'token' => $wrongAmount,
            'requestType' => 'payment',
        ])->assertStatus(422);

        $duplicateRef = $this->signJwt([
            'paymentRef' => 'PAY-USED',
            'requestToken' => 'req-bbb',
            'status' => 'SUCCESS',
            'amount' => 350000,
            'paymentMethod' => 'CARD',
        ]);
        $this->postJson('/webhooks/weflexfy', [
            'token' => $duplicateRef,
            'requestType' => 'payment',
        ])->assertStatus(409);

        $mismatchedTransfer = $this->signJwt([
            'transferRef' => 'TRF-X',
            'paymentRef' => 'PAY-WRONG-PARENT',
            'requestToken' => 'req-bbb',
            'status' => 'SUCCESS',
        ]);
        $this->postJson('/webhooks/weflexfy', [
            'token' => $mismatchedTransfer,
            'requestType' => 'transfer',
        ])->assertStatus(422);
    }

    public function test_webhook_route_is_exempt_from_csrf_middleware(): void
    {
        $middleware = app(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $method = new \ReflectionMethod($middleware, 'inExceptArray');
        $method->setAccessible(true);

        foreach ([
            'https://academy.divahousebeauty.com/weflexfy/webhook',
            'https://academy.divahousebeauty.com/webhooks/weflexfy',
        ] as $url) {
            $request = \Illuminate\Http\Request::create($url, 'POST');
            $this->assertTrue($method->invoke($middleware, $request), "Failed CSRF exemption for {$url}");
        }
    }

    public function test_configured_weflexfy_webhook_path_handles_payment_confirmation(): void
    {
        Mail::fake();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $application = Application::create([
            'reference_no' => 'DH-2026-PATH1',
            'full_name' => 'Path Tester',
            'email' => 'path@example.com',
            'phone_code' => '+250',
            'phone' => '780000009',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'currency' => 'RWF',
            'original_price' => 350000,
            'discount_amount' => 0,
            'final_price' => 350000,
            'payment_status' => 'pending_verification',
            'payout_status' => 'unearned',
        ]);

        $payment = Payment::create([
            'application_id' => $application->id,
            'provider' => 'weflexfy',
            'currency' => 'RWF',
            'amount' => 350000,
            'status' => 'pending',
            'request_token' => 'req-path-1',
        ]);

        $jwt = $this->signJwt([
            'paymentRef' => 'PAY-PATH-1',
            'requestToken' => 'req-path-1',
            'status' => 'SUCCESS',
            'amount' => 350000,
            'paymentMethod' => 'CARD',
        ]);

        $this->postJson('/weflexfy/webhook', [
            'token' => $jwt,
            'requestType' => 'payment',
        ])->assertOk()->assertJson(['received' => true]);

        $this->assertSame('succeeded', $payment->fresh()->status);
        $this->assertSame('verified_paid', $application->fresh()->payment_status);
    }

    public function test_signed_status_and_retry_endpoints_track_and_restart_payment_safely(): void
    {
        Mail::fake();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        Http::fake([
            'https://api.weflexfy.com/api/v1/payment/initiate' => Http::sequence()
                ->push([
                    'message' => 'Payment initiated successfully',
                    'status' => 'success',
                    'data' => [
                        'requestToken' => 'token-first',
                        'amount' => '350000.00',
                        'currency' => 'RWF',
                        'iframeUrl' => 'https://weflexfy.com/payment/token-first',
                        'transfers' => [],
                    ],
                ], 201)
                ->push([
                    'message' => 'Payment initiated successfully',
                    'status' => 'success',
                    'data' => [
                        'requestToken' => 'token-retry',
                        'amount' => '350000.00',
                        'currency' => 'RWF',
                        'iframeUrl' => 'https://weflexfy.com/payment/token-retry',
                        'transfers' => [],
                    ],
                ], 201),
        ]);

        $submit = $this->postJson(route('apply.submit'), [
            'full_name' => 'Claire Uwase',
            'email' => 'claire@example.com',
            'phone_code' => '+250',
            'phone' => '0788111222',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
        ])->assertOk();

        $ref = $submit->json('reference_no');
        $statusUrl = $submit->json('status_url');
        $retryUrl = $submit->json('retry_url');

        // Unsigned requests are rejected
        $this->getJson("/apply/status/{$ref}")->assertForbidden();
        $this->postJson("/apply/retry/{$ref}")->assertForbidden();

        // Initial status is pending
        $this->getJson($statusUrl)->assertOk()->assertJson([
            'payment_status' => 'pending',
            'iframe_url' => 'https://weflexfy.com/payment/token-first',
        ]);

        // Failed webhook updates status endpoint to failed
        $failedJwt = $this->signJwt([
            'requestToken' => 'token-first',
            'status' => 'FAILED',
            'amount' => 350000,
        ]);
        $this->postJson('/weflexfy/webhook', [
            'token' => $failedJwt,
            'requestType' => 'payment',
        ])->assertOk();

        $this->getJson($statusUrl)->assertOk()->assertJson([
            'payment_status' => 'failed',
        ]);

        // Retry creates a fresh Weflexfy session
        $this->postJson($retryUrl)->assertOk()->assertJson([
            'success' => true,
            'payment_status' => 'pending',
            'iframe_url' => 'https://weflexfy.com/payment/token-retry',
        ]);

        // Successful webhook on retry updates status endpoint to paid
        $successJwt = $this->signJwt([
            'paymentRef' => 'PAY-RETRY-1',
            'requestToken' => 'token-retry',
            'status' => 'SUCCESS',
            'amount' => 350000,
            'paymentMethod' => 'MOBILE_MONEY',
        ]);
        $this->postJson('/weflexfy/webhook', [
            'token' => $successJwt,
            'requestType' => 'payment',
        ])->assertOk();

        $this->getJson($statusUrl)->assertOk()->assertJson([
            'payment_status' => 'paid',
        ]);
    }

    public function test_apply_view_separates_payment_failed_and_congratulations_states_with_spam_notice(): void
    {
        Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $this->get('/apply')
            ->assertOk()
            ->assertSee("viewState === 'payment'", false)
            ->assertSee("viewState === 'failed'", false)
            ->assertSee("viewState === 'congratulations'", false)
            ->assertSee('Spam / Junk folder', false);
    }

    private function signJwt(array $payload, ?string $secret = null): string
    {
        $header = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body = $this->base64UrlEncode(json_encode($payload));
        $signature = $this->base64UrlEncode(hash_hmac('sha256', "{$header}.{$body}", $secret ?? $this->secretKey, true));

        return "{$header}.{$body}.{$signature}";
    }

    private function base64UrlEncode(string $value, bool $keepPadding = false): string
    {
        $encoded = strtr(base64_encode($value), '+/', '-_');

        return $keepPadding ? $encoded : rtrim($encoded, '=');
    }
}

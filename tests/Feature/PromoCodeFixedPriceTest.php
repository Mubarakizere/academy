<?php

namespace Tests\Feature;

use App\Livewire\Admin\PromoCodeIndex;
use App\Models\Application;
use App\Models\Course;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PromoCodeFixedPriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.weflexfy.base_url' => 'https://api.weflexfy.com',
            'services.weflexfy.access_key' => 'test_access_key',
            'services.weflexfy.secret_key' => 'test_weflexfy_secret_key_12345',
            'services.weflexfy.transfer_recipient' => '+250780000000',
            'services.weflexfy.transfer_percentage' => 100,
        ]);
    }

    public function test_admin_can_create_edit_and_switch_fixed_price_and_percentage_promo_codes(): void
    {
        $admin = $this->createAdmin();
        $influencer = User::factory()->create(['name' => 'Keza Grace', 'email' => 'keza@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.promo-codes'))
            ->assertOk()
            ->assertSee('Promo Codes & Influencer Partners', false);

        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'vip200k')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->set('fixed_price', '200000')
            ->set('commission_percent', '10')
            ->set('influencer_id', $influencer->id)
            ->set('usage_limit', '25')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('VIP200K')
            ->assertSee('Fixed Price')
            ->assertSee('200,000 RWF');

        $promo = PromoCode::where('code', 'VIP200K')->firstOrFail();
        $this->assertSame(PromoCode::TYPE_FIXED_PRICE, $promo->discount_type);
        $this->assertSame(200000, $promo->fixed_price);
        $this->assertSame(0.0, $promo->discount_percent);
        $this->assertSame($influencer->id, $promo->influencer_id);
        $this->assertSame(25, $promo->usage_limit);

        // Edit fixed price to 0 (free tuition)
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openEditModal', $promo->id)
            ->set('fixed_price', '0')
            ->call('save')
            ->assertHasNoErrors();

        $promo->refresh();
        $this->assertSame(0, $promo->fixed_price);
        $this->assertTrue($promo->isValid());

        // Switch promo code back to percentage discount
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openEditModal', $promo->id)
            ->set('discount_type', PromoCode::TYPE_PERCENT)
            ->set('discount_percent', '15')
            ->call('save')
            ->assertHasNoErrors();

        $promo->refresh();
        $this->assertSame(PromoCode::TYPE_PERCENT, $promo->discount_type);
        $this->assertSame(15.0, $promo->discount_percent);
        $this->assertNull($promo->fixed_price);
    }

    public function test_admin_promo_code_validation_rejects_invalid_inputs_and_duplicate_codes(): void
    {
        $admin = $this->createAdmin();

        PromoCode::create([
            'code' => 'EXISTING10',
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_percent' => 10,
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'BADFIXED')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->set('fixed_price', '')
            ->call('save')
            ->assertHasErrors(['fixed_price' => 'required']);

        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'NEGFIXED')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->set('fixed_price', '-500')
            ->call('save')
            ->assertHasErrors(['fixed_price' => 'min']);

        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'BADPCT')
            ->set('discount_type', PromoCode::TYPE_PERCENT)
            ->set('discount_percent', '')
            ->call('save')
            ->assertHasErrors(['discount_percent' => 'required']);

        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'existing10')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->set('fixed_price', '150000')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);
    }

    public function test_validate_code_endpoint_sets_chosen_price_across_courses_and_handles_edge_cases(): void
    {
        $lashes = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $makeup = Course::create([
            'name' => 'Pro Makeup Artistry Masterclass',
            'slug' => 'pro-makeup',
            'price_rwf' => 450000,
            'duration' => '6 Weeks',
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'SET200',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'fixed_price' => 200000,
            'commission_percent' => 0,
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'HIGH400',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'fixed_price' => 400000,
            'commission_percent' => 0,
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'BROKEN',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'fixed_price' => null,
            'commission_percent' => 0,
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'PCT20',
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_percent' => 20,
            'fixed_price' => null,
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        $this->postJson(route('apply.validate-code'), [
            'code' => 'set200',
            'course_id' => $lashes->id,
            'location' => 'Kigali',
        ])->assertOk()->assertJson([
            'valid' => true,
            'code' => 'SET200',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'fixed_price' => 200000,
            'original_price' => 350000,
            'discount_amount' => 150000,
            'final_price' => 200000,
            'currency' => 'RWF',
        ]);

        $this->postJson(route('apply.validate-code'), [
            'code' => 'SET200',
            'course_id' => $makeup->id,
            'location' => 'Nairobi',
        ])->assertOk()->assertJson([
            'valid' => true,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'fixed_price' => 200000,
            'original_price' => 450000,
            'discount_amount' => 250000,
            'final_price' => 200000,
        ]);

        $this->postJson(route('apply.validate-code'), [
            'code' => 'HIGH400',
            'course_id' => $lashes->id,
            'location' => 'Kigali',
        ])->assertOk()->assertJson([
            'valid' => true,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'fixed_price' => 400000,
            'original_price' => 350000,
            'discount_amount' => 0,
            'final_price' => 400000,
        ]);

        $this->postJson(route('apply.validate-code'), [
            'code' => 'BROKEN',
            'course_id' => $lashes->id,
            'location' => 'Kigali',
        ])->assertStatus(422)->assertJson(['valid' => false]);

        $this->postJson(route('apply.validate-code'), [
            'code' => 'PCT20',
            'course_id' => $lashes->id,
            'location' => 'Kigali',
        ])->assertOk()->assertJson([
            'valid' => true,
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_percent' => 20,
            'fixed_price' => null,
            'original_price' => 350000,
            'discount_amount' => 70000,
            'final_price' => 280000,
        ]);
    }

    public function test_application_submission_charges_fixed_price_and_computes_commission_properly(): void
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

        $influencerPromo = PromoCode::create([
            'code' => 'SPECIAL180',
            'influencer_id' => $influencer->id,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'fixed_price' => 180000,
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        $globalPromo = PromoCode::create([
            'code' => 'GLOBAL150',
            'influencer_id' => null,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'fixed_price' => 150000,
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        Http::fake([
            'https://api.weflexfy.com/api/v1/payment/initiate' => Http::sequence()
                ->push([
                    'message' => 'Payment initiated successfully',
                    'status' => 'success',
                    'data' => [
                        'requestToken' => 'fixed-token-1',
                        'amount' => '180000.00',
                        'currency' => 'RWF',
                        'iframeUrl' => 'https://weflexfy.com/payment/fixed-token-1',
                        'transfers' => [],
                    ],
                ], 201)
                ->push([
                    'message' => 'Payment initiated successfully',
                    'status' => 'success',
                    'data' => [
                        'requestToken' => 'fixed-token-2',
                        'amount' => '150000.00',
                        'currency' => 'RWF',
                        'iframeUrl' => 'https://weflexfy.com/payment/fixed-token-2',
                        'transfers' => [],
                    ],
                ], 201),
        ]);

        $this->postJson(route('apply.submit'), [
            'full_name' => 'Student One',
            'email' => 'one@example.com',
            'phone_code' => '+250',
            'phone' => '0788111222',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'promo_code' => 'special180',
        ])->assertOk()->assertJson([
            'success' => true,
            'original_price' => 350000,
            'discount_amount' => 170000,
            'final_price' => 180000,
            'payment_status' => 'pending',
        ]);

        $firstApp = Application::where('email', 'one@example.com')->firstOrFail();
        $this->assertSame($influencerPromo->id, $firstApp->promo_code_id);
        $this->assertSame(180000, $firstApp->final_price);
        $this->assertSame(170000, $firstApp->discount_amount);
        $this->assertSame(18000, $firstApp->commission_amount);
        $this->assertSame(1, $influencerPromo->fresh()->times_used);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://api.weflexfy.com/api/v1/payment/initiate'
                && $request->data()['amount'] === 180000;
        });

        // Global code (no influencer) should record zero commission
        $this->postJson(route('apply.submit'), [
            'full_name' => 'Student Two',
            'email' => 'two@example.com',
            'phone_code' => '+250',
            'phone' => '0788333444',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'weekend',
            'promo_code' => 'GLOBAL150',
        ])->assertOk()->assertJson([
            'success' => true,
            'original_price' => 350000,
            'discount_amount' => 200000,
            'final_price' => 150000,
        ]);

        $secondApp = Application::where('email', 'two@example.com')->firstOrFail();
        $this->assertSame($globalPromo->id, $secondApp->promo_code_id);
        $this->assertSame(0, $secondApp->commission_amount);
    }

    public function test_zero_fixed_price_promo_code_skips_payment_gateway_and_confirms_application(): void
    {
        Mail::fake();
        Http::fake();

        $course = Course::create([
            'name' => 'Pro Makeup Artistry Masterclass',
            'slug' => 'pro-makeup',
            'price_rwf' => 450000,
            'duration' => '6 Weeks',
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'FREEPASS',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'fixed_price' => 0,
            'commission_percent' => 0,
            'is_active' => true,
        ]);

        $this->postJson(route('apply.submit'), [
            'full_name' => 'Full Grant Student',
            'email' => 'grant@example.com',
            'phone_code' => '+250',
            'phone' => '0788555666',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'evening',
            'promo_code' => 'FREEPASS',
        ])->assertOk()->assertJson([
            'success' => true,
            'original_price' => 450000,
            'discount_amount' => 450000,
            'final_price' => 0,
            'payment_status' => 'paid',
            'iframe_url' => null,
        ]);

        Http::assertNothingSent();
        $this->assertDatabaseCount('payments', 0);

        $application = Application::where('email', 'grant@example.com')->firstOrFail();
        $this->assertSame('verified_paid', $application->payment_status);
    }

    public function test_apply_page_and_admin_views_render_fixed_price_promos(): void
    {
        $admin = $this->createAdmin();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $influencer = User::factory()->create(['name' => 'Promo Partner']);

        $promo = PromoCode::create([
            'code' => 'VIP200',
            'influencer_id' => $influencer->id,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'fixed_price' => 200000,
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        Application::create([
            'reference_no' => 'DH-2026-FIXED1',
            'full_name' => 'Fixed Promo Student',
            'email' => 'fixed@example.com',
            'phone_code' => '+250',
            'phone' => '788999000',
            'course_id' => $course->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'currency' => 'RWF',
            'original_price' => 350000,
            'discount_amount' => 150000,
            'final_price' => 200000,
            'promo_code_id' => $promo->id,
            'influencer_id' => $influencer->id,
            'commission_amount' => 20000,
            'payment_status' => 'pending_verification',
            'payout_status' => 'unearned',
        ]);

        $this->get(route('apply'))
            ->assertOk()
            ->assertSee('Promo Set Tuition Price', false)
            ->assertSee("discountType === 'fixed_price'", false);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('VIP200')
            ->assertSee('200,000 RWF');

        $this->actingAs($admin)
            ->get(route('admin.applications'))
            ->assertOk()
            ->assertSee('VIP200')
            ->assertSee('Fixed Price: 200,000 RWF');

        $this->actingAs($influencer)
            ->get(route('influencer.dashboard'))
            ->assertOk()
            ->assertSee('VIP200')
            ->assertSee('Set Price: 200,000 RWF');
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}

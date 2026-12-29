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

    public function test_admin_can_create_edit_and_switch_per_service_fixed_price_and_percentage_promo_codes(): void
    {
        $admin = $this->createAdmin();
        $influencer = User::factory()->create(['name' => 'Keza Grace', 'email' => 'keza@example.com']);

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

        $this->actingAs($admin)
            ->get(route('admin.promo-codes'))
            ->assertOk()
            ->assertSee('Promo Codes & Influencer Partners', false);

        // Switching to fixed_price clears influencer/commission and renders every service
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'vipservices')
            ->set('influencer_id', $influencer->id)
            ->set('commission_percent', '10')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->assertSet('influencer_id', null)
            ->assertSet('commission_percent', 0.0)
            ->assertSee('Lashes Artistry Masterclass')
            ->assertSee('350,000 RWF')
            ->assertSee('Pro Makeup Artistry Masterclass')
            ->assertSee('450,000 RWF')
            ->assertDontSee('Assigned Influencer Partner')
            ->set("coursePrices.{$lashes->id}", '200000')
            ->set("coursePrices.{$makeup->id}", '320000')
            ->set('usage_limit', '25')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('VIPSERVICES')
            ->assertSee('Fixed Service Prices')
            ->assertSee('Not Applicable (Direct Promo)')
            ->assertSee('200,000 RWF')
            ->assertSee('320,000 RWF');

        $promo = PromoCode::with('coursePrices')->where('code', 'VIPSERVICES')->firstOrFail();
        $this->assertSame(PromoCode::TYPE_FIXED_PRICE, $promo->discount_type);
        $this->assertNull($promo->influencer_id);
        $this->assertSame(0.0, $promo->commission_percent);
        $this->assertSame(0.0, $promo->discount_percent);
        $this->assertNull($promo->fixed_price);
        $this->assertSame(25, $promo->usage_limit);
        $this->assertSame(200000, $promo->getFixedPriceForCourse($lashes->id));
        $this->assertSame(320000, $promo->getFixedPriceForCourse($makeup->id));

        // Edit: set Lashes to 0 RWF (free) and leave Pro Makeup blank (excluded)
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openEditModal', $promo->id)
            ->set("coursePrices.{$lashes->id}", '0')
            ->set("coursePrices.{$makeup->id}", '')
            ->call('save')
            ->assertHasNoErrors();

        $promo->refresh()->load('coursePrices');
        $this->assertSame(0, $promo->getFixedPriceForCourse($lashes->id));
        $this->assertNull($promo->getFixedPriceForCourse($makeup->id));
        $this->assertTrue($promo->isValidForCourse($lashes->id));
        $this->assertFalse($promo->isValidForCourse($makeup->id));

        // Switch promo code back to influencer percentage discount and verify per-service rows are removed
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openEditModal', $promo->id)
            ->set('discount_type', PromoCode::TYPE_PERCENT)
            ->set('discount_percent', '15')
            ->set('commission_percent', '10')
            ->set('influencer_id', $influencer->id)
            ->call('save')
            ->assertHasNoErrors();

        $promo->refresh()->load('coursePrices');
        $this->assertSame(PromoCode::TYPE_PERCENT, $promo->discount_type);
        $this->assertSame(15.0, $promo->discount_percent);
        $this->assertSame(10.0, $promo->commission_percent);
        $this->assertSame($influencer->id, $promo->influencer_id);
        $this->assertCount(0, $promo->coursePrices);
    }

    public function test_admin_promo_code_validation_rejects_missing_service_prices_invalid_inputs_and_duplicates(): void
    {
        $admin = $this->createAdmin();

        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        PromoCode::create([
            'code' => 'EXISTING10',
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_percent' => 10,
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        // Fixed price promo with all services left blank fails
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'EMPTYSET')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->set("coursePrices.{$course->id}", '')
            ->call('save')
            ->assertHasErrors(['coursePrices']);

        // Negative service price fails
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'NEGFIXED')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->set("coursePrices.{$course->id}", '-500')
            ->call('save')
            ->assertHasErrors(["coursePrices.{$course->id}" => 'min']);

        // Empty percentage fails
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'BADPCT')
            ->set('discount_type', PromoCode::TYPE_PERCENT)
            ->set('discount_percent', '')
            ->call('save')
            ->assertHasErrors(['discount_percent' => 'required']);

        // Duplicate code fails
        Livewire::actingAs($admin)
            ->test(PromoCodeIndex::class)
            ->call('openCreateModal')
            ->set('code', 'existing10')
            ->set('discount_type', PromoCode::TYPE_FIXED_PRICE)
            ->set("coursePrices.{$course->id}", '150000')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);
    }

    public function test_validate_code_endpoint_sets_per_service_prices_and_rejects_excluded_courses(): void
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

        $nails = Course::create([
            'name' => 'Bridal Nail Artistry',
            'slug' => 'bridal-nails',
            'price_rwf' => 280000,
            'duration' => '3 Weeks',
            'is_active' => true,
        ]);

        $promo = PromoCode::create([
            'code' => 'SPECIAL26',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'commission_percent' => 0,
            'is_active' => true,
        ]);
        $promo->coursePrices()->create(['course_id' => $lashes->id, 'price_rwf' => 200000]);
        $promo->coursePrices()->create(['course_id' => $makeup->id, 'price_rwf' => 310000]);
        // Note: $nails intentionally left unconfigured

        $highPromo = PromoCode::create([
            'code' => 'HIGH400',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'commission_percent' => 0,
            'is_active' => true,
        ]);
        $highPromo->coursePrices()->create(['course_id' => $lashes->id, 'price_rwf' => 400000]);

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
            'commission_percent' => 10,
            'is_active' => true,
        ]);

        $this->postJson(route('apply.validate-code'), [
            'code' => 'special26',
            'course_id' => $lashes->id,
            'location' => 'Kigali',
        ])->assertOk()->assertJson([
            'valid' => true,
            'code' => 'SPECIAL26',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'fixed_price' => 200000,
            'original_price' => 350000,
            'discount_amount' => 150000,
            'final_price' => 200000,
            'currency' => 'RWF',
        ]);

        $this->postJson(route('apply.validate-code'), [
            'code' => 'SPECIAL26',
            'course_id' => $makeup->id,
            'location' => 'Kigali',
        ])->assertOk()->assertJson([
            'valid' => true,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'fixed_price' => 310000,
            'original_price' => 450000,
            'discount_amount' => 140000,
            'final_price' => 310000,
        ]);

        // Course without a configured price in SPECIAL26 is rejected cleanly
        $this->postJson(route('apply.validate-code'), [
            'code' => 'SPECIAL26',
            'course_id' => $nails->id,
            'location' => 'Kigali',
        ])->assertStatus(422)->assertJson([
            'valid' => false,
            'message' => 'This promo code does not apply to the selected program in this location.',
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

    public function test_application_submission_charges_per_service_fixed_price_without_influencer_commission(): void
    {
        Mail::fake();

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

        $influencer = User::factory()->create(['email' => 'partner@example.com']);

        // Even if an old/manual DB row had influencer_id/commission_percent set, fixed_price must not pay commission
        $fixedPromo = PromoCode::create([
            'code' => 'DIRECT2026',
            'influencer_id' => $influencer->id,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'commission_percent' => 10,
            'is_active' => true,
        ]);
        $fixedPromo->coursePrices()->create(['course_id' => $lashes->id, 'price_rwf' => 180000]);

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
                        'requestToken' => 'full-token-2',
                        'amount' => '450000.00',
                        'currency' => 'RWF',
                        'iframeUrl' => 'https://weflexfy.com/payment/full-token-2',
                        'transfers' => [],
                    ],
                ], 201),
        ]);

        $this->postJson(route('apply.submit'), [
            'full_name' => 'Student One',
            'email' => 'one@example.com',
            'phone_code' => '+250',
            'phone' => '0788111222',
            'course_id' => $lashes->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'promo_code' => 'direct2026',
        ])->assertOk()->assertJson([
            'success' => true,
            'original_price' => 350000,
            'discount_amount' => 170000,
            'final_price' => 180000,
            'payment_status' => 'pending',
        ]);

        $firstApp = Application::where('email', 'one@example.com')->firstOrFail();
        $this->assertSame($fixedPromo->id, $firstApp->promo_code_id);
        $this->assertNull($firstApp->influencer_id);
        $this->assertSame(0, $firstApp->commission_amount);
        $this->assertSame(180000, $firstApp->final_price);
        $this->assertSame(170000, $firstApp->discount_amount);
        $this->assertSame(1, $fixedPromo->fresh()->times_used);

        Http::assertSent(function (HttpClientRequest $request): bool {
            return $request->url() === 'https://api.weflexfy.com/api/v1/payment/initiate'
                && $request->data()['amount'] === 180000;
        });

        // Submitting for Pro Makeup (not configured in DIRECT2026) ignores promo and charges full tuition
        $this->postJson(route('apply.submit'), [
            'full_name' => 'Student Two',
            'email' => 'two@example.com',
            'phone_code' => '+250',
            'phone' => '0788333444',
            'course_id' => $makeup->id,
            'location' => 'Kigali',
            'schedule' => 'weekend',
            'promo_code' => 'DIRECT2026',
        ])->assertOk()->assertJson([
            'success' => true,
            'original_price' => 450000,
            'discount_amount' => 0,
            'final_price' => 450000,
        ]);

        $secondApp = Application::where('email', 'two@example.com')->firstOrFail();
        $this->assertNull($secondApp->promo_code_id);
        $this->assertSame(1, $fixedPromo->fresh()->times_used);
    }

    public function test_zero_service_fixed_price_promo_code_skips_payment_gateway_and_confirms_application(): void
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

        $promo = PromoCode::create([
            'code' => 'FREEPASS',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'commission_percent' => 0,
            'is_active' => true,
        ]);
        $promo->coursePrices()->create(['course_id' => $course->id, 'price_rwf' => 0]);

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
        $this->assertNull($application->influencer_id);
        $this->assertSame(0, $application->commission_amount);
    }

    public function test_apply_page_and_admin_views_render_per_service_fixed_price_promos(): void
    {
        $admin = $this->createAdmin();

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

        $promo = PromoCode::create([
            'code' => 'VIP200',
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'discount_percent' => 0,
            'commission_percent' => 0,
            'is_active' => true,
        ]);
        $promo->coursePrices()->create(['course_id' => $lashes->id, 'price_rwf' => 200000]);
        $promo->coursePrices()->create(['course_id' => $makeup->id, 'price_rwf' => 300000]);

        Application::create([
            'reference_no' => 'DH-2026-FIXED1',
            'full_name' => 'Fixed Promo Student',
            'email' => 'fixed@example.com',
            'phone_code' => '+250',
            'phone' => '788999000',
            'course_id' => $lashes->id,
            'location' => 'Kigali',
            'schedule' => 'fulltime',
            'currency' => 'RWF',
            'original_price' => 350000,
            'discount_amount' => 150000,
            'final_price' => 200000,
            'promo_code_id' => $promo->id,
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
            ->get(route('admin.promo-codes'))
            ->assertOk()
            ->assertSee('VIP200')
            ->assertSee('200,000 RWF')
            ->assertSee('300,000 RWF');

        $this->actingAs($admin)
            ->get(route('admin.applications'))
            ->assertOk()
            ->assertSee('VIP200')
            ->assertSee('Fixed Price: 200,000 RWF');
    }

    public function test_promo_code_blade_view_handles_missing_courses_variable_safely(): void
    {
        $course = Course::create([
            'name' => 'Lashes Artistry Masterclass',
            'slug' => 'lashes-artistry',
            'price_rwf' => 350000,
            'duration' => '4 Weeks',
            'is_active' => true,
        ]);

        $promoCodes = PromoCode::with(['influencer', 'applications', 'coursePrices.course'])->paginate(15);
        $influencers = collect();

        $html = view('livewire.admin.promo-code-index', [
            'errors' => new \Illuminate\Support\ViewErrorBag(),
            'promoCodes' => $promoCodes,
            'influencers' => $influencers,
            'showModal' => true,
            'editingId' => null,
            'discount_type' => PromoCode::TYPE_FIXED_PRICE,
            'code' => '',
            'influencer_id' => null,
            'discount_percent' => 0,
            'commission_percent' => 0,
            'usage_limit' => null,
            'is_active' => true,
            'coursePrices' => [$course->id => ''],
        ])->render();

        $this->assertStringContainsString('Lashes Artistry Masterclass', $html);
        $this->assertStringContainsString('350,000 RWF', $html);
    }

    private function createAdmin(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        return $admin;
    }
}

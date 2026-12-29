<?php

namespace App\Livewire\Admin;

use App\Models\Course;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class PromoCodeIndex extends Component
{
    use WithPagination;

    public string $code = '';
    public $influencer_id = null;
    public string $discount_type = PromoCode::TYPE_PERCENT;
    public $discount_percent = 10.0;
    public $commission_percent = 10.0;
    public $usage_limit = null;
    public bool $is_active = true;
    public array $coursePrices = [];
    public array $coursePricesKes = [];
    public array $coursePricesTzs = [];

    public ?int $editingId = null;
    public bool $showModal = false;
    public ?int $deleteModalPromoId = null;
    public string $deleteModalPromoCode = '';

    protected array $validationAttributes = [
        'code' => 'promo code',
        'discount_type' => 'promo type',
        'discount_percent' => 'student discount percentage',
        'commission_percent' => 'influencer commission percentage',
        'usage_limit' => 'usage limit',
        'coursePrices' => 'service prices',
        'coursePrices.*' => 'service price',
        'coursePricesKes' => 'service KES prices',
        'coursePricesKes.*' => 'service KES price',
        'coursePricesTzs' => 'service TZS prices',
        'coursePricesTzs.*' => 'service TZS price',
    ];

    protected function rules(): array
    {
        $isFixedPrice = $this->discount_type === PromoCode::TYPE_FIXED_PRICE;

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('promo_codes', 'code')->ignore($this->editingId),
            ],
            'influencer_id' => $isFixedPrice ? 'nullable' : 'nullable|exists:users,id',
            'discount_type' => ['required', Rule::in([PromoCode::TYPE_PERCENT, PromoCode::TYPE_FIXED_PRICE])],
            'discount_percent' => $isFixedPrice ? 'nullable|numeric|min:0|max:100' : 'required|numeric|min:0|max:100',
            'commission_percent' => $isFixedPrice ? 'nullable|numeric|min:0|max:100' : 'required|numeric|min:0|max:100',
            'coursePrices' => $isFixedPrice ? 'required|array' : 'nullable|array',
            'coursePrices.*' => $isFixedPrice ? 'nullable|integer|min:0|max:999999999' : 'nullable',
            'coursePricesKes' => 'nullable|array',
            'coursePricesKes.*' => $isFixedPrice ? 'nullable|integer|min:0|max:999999999' : 'nullable',
            'coursePricesTzs' => 'nullable|array',
            'coursePricesTzs.*' => $isFixedPrice ? 'nullable|integer|min:0|max:999999999' : 'nullable',
            'usage_limit' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ];
    }

    public function updatedDiscountType(string $value): void
    {
        $this->resetValidation(['discount_percent', 'commission_percent', 'influencer_id', 'coursePrices', 'coursePrices.*']);

        if ($value === PromoCode::TYPE_FIXED_PRICE) {
            $this->influencer_id = null;
            $this->commission_percent = 0.0;
            $this->discount_percent = 0.0;
            if (empty($this->coursePrices)) {
                $this->initCoursePrices();
            }
            return;
        }

        if ($this->discount_percent === null || $this->discount_percent === '' || (float) $this->discount_percent === 0.0) {
            $this->discount_percent = 10.0;
        }

        if ($this->commission_percent === null || $this->commission_percent === '' || (float) $this->commission_percent === 0.0) {
            $this->commission_percent = 10.0;
        }
    }

    public function openCreateModal()
    {
        $this->resetForm();
        $this->initCoursePrices();
        $this->showModal = true;
    }

    public function openEditModal(int $id)
    {
        $this->resetValidation();
        $promo = PromoCode::with('coursePrices')->findOrFail($id);
        $this->editingId = $promo->id;
        $this->code = $promo->code;
        $this->discount_type = $promo->isFixedPrice() ? PromoCode::TYPE_FIXED_PRICE : PromoCode::TYPE_PERCENT;
        $this->influencer_id = $promo->isFixedPrice() ? null : $promo->influencer_id;
        $this->discount_percent = (float) $promo->discount_percent;
        $this->commission_percent = $promo->isFixedPrice() ? 0.0 : (float) $promo->commission_percent;
        $this->usage_limit = $promo->usage_limit;
        $this->is_active = $promo->is_active;
        $this->initCoursePrices($promo);

        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function initCoursePrices(?PromoCode $promo = null): void
    {
        $courses = Course::orderBy('id')->get();
        $existing = $promo ? $promo->coursePrices->keyBy('course_id') : collect();
        $legacyFixedPrice = ($promo && $promo->isFixedPrice() && $promo->coursePrices->isEmpty())
            ? $promo->fixed_price
            : null;

        $prices = [];
        $pricesKes = [];
        $pricesTzs = [];
        foreach ($courses as $course) {
            if ($existing->has($course->id)) {
                $cp = $existing->get($course->id);
                $prices[$course->id] = (string) $cp->price_rwf;
                $pricesKes[$course->id] = $cp->price_kes !== null ? (string) $cp->price_kes : '';
                $pricesTzs[$course->id] = $cp->price_tzs !== null ? (string) $cp->price_tzs : '';
            } elseif ($legacyFixedPrice !== null) {
                $prices[$course->id] = (string) $legacyFixedPrice;
                $pricesKes[$course->id] = '';
                $pricesTzs[$course->id] = '';
            } else {
                $prices[$course->id] = '';
                $pricesKes[$course->id] = '';
                $pricesTzs[$course->id] = '';
            }
        }

        $this->coursePrices = $prices;
        $this->coursePricesKes = $pricesKes;
        $this->coursePricesTzs = $pricesTzs;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset([
            'code',
            'influencer_id',
            'discount_type',
            'discount_percent',
            'commission_percent',
            'usage_limit',
            'is_active',
            'coursePrices',
            'coursePricesKes',
            'coursePricesTzs',
            'editingId',
        ]);
        $this->discount_type = PromoCode::TYPE_PERCENT;
        $this->discount_percent = 10.0;
        $this->commission_percent = 10.0;
        $this->is_active = true;
    }

    public function save()
    {
        $this->code = strtoupper(trim($this->code));
        $this->influencer_id = ($this->influencer_id === '' || $this->influencer_id === null) ? null : $this->influencer_id;
        $this->discount_percent = $this->discount_percent === '' ? null : $this->discount_percent;
        $this->commission_percent = $this->commission_percent === '' ? null : $this->commission_percent;
        $this->usage_limit = $this->usage_limit === '' ? null : $this->usage_limit;

        $validCourseIds = Course::orderBy('id')->pluck('id')->all();
        $normalizedCoursePrices = [];
        $normalizedCoursePricesKes = [];
        $normalizedCoursePricesTzs = [];
        foreach ($validCourseIds as $courseId) {
            $raw = $this->coursePrices[$courseId] ?? null;
            if (is_string($raw)) {
                $raw = trim($raw);
            }
            $normalizedCoursePrices[$courseId] = ($raw === '' || $raw === null) ? null : $raw;

            $rawKes = $this->coursePricesKes[$courseId] ?? null;
            if (is_string($rawKes)) {
                $rawKes = trim($rawKes);
            }
            $normalizedCoursePricesKes[$courseId] = ($rawKes === '' || $rawKes === null) ? null : $rawKes;

            $rawTzs = $this->coursePricesTzs[$courseId] ?? null;
            if (is_string($rawTzs)) {
                $rawTzs = trim($rawTzs);
            }
            $normalizedCoursePricesTzs[$courseId] = ($rawTzs === '' || $rawTzs === null) ? null : $rawTzs;
        }
        $this->coursePrices = $normalizedCoursePrices;
        $this->coursePricesKes = $normalizedCoursePricesKes;
        $this->coursePricesTzs = $normalizedCoursePricesTzs;

        $validated = $this->validate();

        $isFixedPrice = $validated['discount_type'] === PromoCode::TYPE_FIXED_PRICE;
        $configuredPrices = collect();
        $configuredPricesKes = collect();
        $configuredPricesTzs = collect();

        if ($isFixedPrice) {
            $configuredPrices = collect($validated['coursePrices'] ?? [])
                ->filter(fn ($price) => $price !== null && $price !== '')
                ->map(fn ($price) => (int) $price);

            $configuredPricesKes = collect($validated['coursePricesKes'] ?? [])
                ->filter(fn ($price) => $price !== null && $price !== '')
                ->map(fn ($price) => (int) $price);

            $configuredPricesTzs = collect($validated['coursePricesTzs'] ?? [])
                ->filter(fn ($price) => $price !== null && $price !== '')
                ->map(fn ($price) => (int) $price);

            if ($configuredPrices->isEmpty()) {
                $this->addError('coursePrices', 'Please set a promo price for at least one service.');
                return;
            }
        }

        $codeUpper = $validated['code'];

        $attributes = [
            'code' => $codeUpper,
            'influencer_id' => $isFixedPrice ? null : ($validated['influencer_id'] !== null ? (int) $validated['influencer_id'] : null),
            'discount_type' => $validated['discount_type'],
            'discount_percent' => $isFixedPrice ? 0.0 : (float) $validated['discount_percent'],
            'fixed_price' => null,
            'commission_percent' => $isFixedPrice ? 0.0 : (float) $validated['commission_percent'],
            'usage_limit' => $validated['usage_limit'] !== null ? (int) $validated['usage_limit'] : null,
            'is_active' => (bool) $validated['is_active'],
        ];

        DB::transaction(function () use ($attributes, $isFixedPrice, $configuredPrices, $configuredPricesKes, $configuredPricesTzs, $codeUpper): void {
            if ($this->editingId) {
                $promo = PromoCode::findOrFail($this->editingId);
                $promo->update($attributes);
                session()->flash('success', "Promo Code {$codeUpper} updated successfully.");
            } else {
                $promo = PromoCode::create($attributes);
                session()->flash('success', "Promo Code {$codeUpper} created successfully.");
            }

            $promo->coursePrices()->delete();

            if ($isFixedPrice) {
                foreach ($configuredPrices as $courseId => $priceRwf) {
                    $promo->coursePrices()->create([
                        'course_id' => (int) $courseId,
                        'price_rwf' => (int) $priceRwf,
                        'price_kes' => $configuredPricesKes->get($courseId),
                        'price_tzs' => $configuredPricesTzs->get($courseId),
                    ]);
                }
            }
        });

        $this->closeModal();
    }

    public function toggleActive(int $id)
    {
        $promo = PromoCode::findOrFail($id);
        $promo->update(['is_active' => !$promo->is_active]);
        session()->flash('success', "Promo code {$promo->code} active status toggled.");
    }

    public function openDeleteModal(int $id): void
    {
        $promo = PromoCode::findOrFail($id);
        $this->deleteModalPromoId = $promo->id;
        $this->deleteModalPromoCode = $promo->code;
    }

    public function closeDeleteModal(): void
    {
        $this->deleteModalPromoId = null;
        $this->deleteModalPromoCode = '';
    }

    public function confirmDelete(): void
    {
        if (!$this->deleteModalPromoId) {
            return;
        }

        $promo = PromoCode::findOrFail($this->deleteModalPromoId);
        $code = $promo->code;
        $promo->delete();

        $this->closeDeleteModal();
        session()->flash('success', "Promo code {$code} has been deleted.");
    }

    public function render()
    {
        $promoCodes = PromoCode::with(['influencer', 'applications', 'coursePrices.course'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $influencers = User::orderBy('name')->get();
        $courses = Course::orderBy('id')->get();

        return view('livewire.admin.promo-code-index', compact('promoCodes', 'influencers', 'courses'))
            ->layout('layouts.admin', ['header' => 'Promo Codes']);
    }
}

<?php

namespace App\Livewire\Admin;

use App\Models\PromoCode;
use App\Models\User;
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
    public $fixed_price = null;
    public $commission_percent = 10.0;
    public $usage_limit = null;
    public bool $is_active = true;

    public ?int $editingId = null;
    public bool $showModal = false;

    protected array $validationAttributes = [
        'code' => 'promo code',
        'discount_type' => 'promo type',
        'discount_percent' => 'student discount percentage',
        'fixed_price' => 'fixed student price',
        'commission_percent' => 'influencer commission percentage',
        'usage_limit' => 'usage limit',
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
            'influencer_id' => 'nullable|exists:users,id',
            'discount_type' => ['required', Rule::in([PromoCode::TYPE_PERCENT, PromoCode::TYPE_FIXED_PRICE])],
            'discount_percent' => $isFixedPrice ? 'nullable|numeric|min:0|max:100' : 'required|numeric|min:0|max:100',
            'fixed_price' => $isFixedPrice ? 'required|integer|min:0|max:999999999' : 'nullable|integer|min:0|max:999999999',
            'commission_percent' => 'required|numeric|min:0|max:100',
            'usage_limit' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
        ];
    }

    public function updatedDiscountType(string $value): void
    {
        $this->resetValidation(['discount_percent', 'fixed_price']);

        if ($value === PromoCode::TYPE_PERCENT && ($this->discount_percent === null || $this->discount_percent === '' || (float) $this->discount_percent === 0.0)) {
            $this->discount_percent = 10.0;
        }
    }

    public function openCreateModal()
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEditModal(int $id)
    {
        $this->resetValidation();
        $promo = PromoCode::findOrFail($id);
        $this->editingId = $promo->id;
        $this->code = $promo->code;
        $this->influencer_id = $promo->influencer_id;
        $this->discount_type = $promo->isFixedPrice() ? PromoCode::TYPE_FIXED_PRICE : PromoCode::TYPE_PERCENT;
        $this->discount_percent = (float) $promo->discount_percent;
        $this->fixed_price = $promo->fixed_price;
        $this->commission_percent = (float) $promo->commission_percent;
        $this->usage_limit = $promo->usage_limit;
        $this->is_active = $promo->is_active;

        $this->showModal = true;
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset([
            'code',
            'influencer_id',
            'discount_type',
            'discount_percent',
            'fixed_price',
            'commission_percent',
            'usage_limit',
            'is_active',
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
        $this->fixed_price = $this->fixed_price === '' ? null : $this->fixed_price;
        $this->commission_percent = $this->commission_percent === '' ? null : $this->commission_percent;
        $this->usage_limit = $this->usage_limit === '' ? null : $this->usage_limit;

        $validated = $this->validate();

        $isFixedPrice = $validated['discount_type'] === PromoCode::TYPE_FIXED_PRICE;
        $codeUpper = $validated['code'];

        $attributes = [
            'code' => $codeUpper,
            'influencer_id' => $validated['influencer_id'] !== null ? (int) $validated['influencer_id'] : null,
            'discount_type' => $validated['discount_type'],
            'discount_percent' => $isFixedPrice ? 0.0 : (float) $validated['discount_percent'],
            'fixed_price' => $isFixedPrice ? (int) $validated['fixed_price'] : null,
            'commission_percent' => (float) $validated['commission_percent'],
            'usage_limit' => $validated['usage_limit'] !== null ? (int) $validated['usage_limit'] : null,
            'is_active' => (bool) $validated['is_active'],
        ];

        if ($this->editingId) {
            $promo = PromoCode::findOrFail($this->editingId);
            $promo->update($attributes);
            session()->flash('success', "Promo Code {$codeUpper} updated successfully.");
        } else {
            PromoCode::create($attributes);
            session()->flash('success', "Promo Code {$codeUpper} created successfully.");
        }

        $this->closeModal();
    }

    public function toggleActive(int $id)
    {
        $promo = PromoCode::findOrFail($id);
        $promo->update(['is_active' => !$promo->is_active]);
        session()->flash('success', "Promo code {$promo->code} active status toggled.");
    }

    public function render()
    {
        $promoCodes = PromoCode::with(['influencer', 'applications'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $influencers = User::orderBy('name')->get();

        return view('livewire.admin.promo-code-index', compact('promoCodes', 'influencers'))
            ->layout('layouts.admin', ['header' => 'Promo Codes & Influencer Commissions']);
    }
}

<div>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-slate-900 font-heading">Promo Codes & Influencer Partners</h2>
                <p class="text-xs text-slate-500 mt-0.5">Create influencer percentage discounts or fixed per-service promo prices.</p>
            </div>
            <button type="button" wire:click="openCreateModal()"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition shrink-0">
                + New Promo Code
            </button>
        </div>

        @if (session()->has('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-700">
                    <thead class="bg-slate-50/70 border-b border-slate-100 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                        <tr>
                            <th class="p-4">Promo Code</th>
                            <th class="p-4">Influencer</th>
                            <th class="p-4">Type / Pricing</th>
                            <th class="p-4">Commission</th>
                            <th class="p-4">Uses</th>
                            <th class="p-4">Status</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($promoCodes as $promo)
                            <tr class="hover:bg-slate-50/70 transition-colors">
                                <td class="p-4 align-top font-mono font-semibold text-amber-700 text-sm">
                                    {{ $promo->code }}
                                </td>
                                <td class="p-4 align-top">
                                    @if ($promo->isFixedPrice())
                                        <span class="text-slate-400">Not Applicable (Direct Promo)</span>
                                    @elseif ($promo->influencer)
                                        <span class="font-semibold text-slate-900 block">{{ $promo->influencer->name }}</span>
                                        <span class="text-slate-500 text-[11px] block">{{ $promo->influencer->email }}</span>
                                    @else
                                        <span class="text-slate-400">Global Code</span>
                                    @endif
                                </td>
                                <td class="p-4 align-top">
                                    @if ($promo->isFixedPrice())
                                        <span class="inline-block bg-sky-50 text-sky-700 border border-sky-200 font-semibold px-2 py-0.5 rounded text-[10px] mb-1.5">
                                            Fixed Service Prices
                                        </span>
                                        @forelse (($promo->coursePrices ?? []) as $cp)
                                            <div class="text-[11px] text-slate-700 leading-snug">
                                                <span>{{ $cp->course?->name ?? 'Service #' . $cp->course_id }}:</span>
                                                <strong class="font-semibold text-slate-900">{{ number_format($cp->price_rwf) }} RWF</strong>
                                                @if ($cp->price_kes !== null)
                                                    <span class="text-slate-500">/ {{ number_format($cp->price_kes) }} KES</span>
                                                @endif
                                                @if ($cp->price_tzs !== null)
                                                    <span class="text-slate-500">/ {{ number_format($cp->price_tzs) }} TZS</span>
                                                @endif
                                            </div>
                                        @empty
                                            @if ($promo->fixed_price !== null)
                                                <span class="block font-semibold text-slate-900 text-sm">
                                                    {{ number_format($promo->fixed_price) }} RWF
                                                </span>
                                            @endif
                                        @endforelse
                                    @else
                                        <span class="inline-block bg-amber-50 text-amber-800 border border-amber-200 font-semibold px-2 py-0.5 rounded text-[10px] mb-1">
                                            Percentage
                                        </span>
                                        <span class="block font-semibold text-emerald-700 text-sm">
                                            {{ rtrim(rtrim(number_format($promo->discount_percent, 2), '0'), '.') }}% OFF
                                        </span>
                                    @endif
                                </td>
                                <td class="p-4 align-top font-semibold text-slate-900">
                                    @if ($promo->isFixedPrice())
                                        <span class="text-slate-400 font-normal">—</span>
                                    @else
                                        {{ number_format($promo->commission_percent, 1) }}%
                                    @endif
                                </td>
                                <td class="p-4 align-top font-medium text-slate-800">
                                    {{ $promo->times_used }}{{ $promo->usage_limit ? ' / ' . $promo->usage_limit : '' }}
                                </td>
                                <td class="p-4 align-top">
                                    <button type="button" wire:click="toggleActive({{ $promo->id }})">
                                        @if ($promo->is_active)
                                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold px-2.5 py-0.5 rounded-full text-[11px]">
                                                Active
                                            </span>
                                        @else
                                            <span class="bg-slate-100 text-slate-600 border border-slate-200 font-semibold px-2.5 py-0.5 rounded-full text-[11px]">
                                                Inactive
                                            </span>
                                        @endif
                                    </button>
                                </td>
                                <td class="p-4 align-top text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button" wire:click="openEditModal({{ $promo->id }})"
                                            class="bg-slate-900 hover:bg-slate-800 text-white font-medium px-3 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Edit
                                        </button>
                                        <button type="button" wire:click="openDeleteModal({{ $promo->id }})"
                                            class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-3 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-500">
                                    No promo codes found. Click <strong>+ New Promo Code</strong> to add one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-slate-100">
                {{ $promoCodes->links() }}
            </div>
        </div>
    </div>

    {{-- Create / Edit Promo Code Modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="closeModal">
            <div class="bg-white rounded-2xl p-6 max-w-xl w-full max-h-[90vh] overflow-y-auto space-y-5 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">
                        {{ $editingId ? 'Edit Promo Code' : 'Create Promo Code' }}
                    </h3>
                    <button type="button" wire:click="closeModal()" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <form wire:submit.prevent="save" class="space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Promo Code *</label>
                        <input type="text" wire:model="code" placeholder="e.g. DIVA2026"
                            class="w-full rounded-xl border-slate-300 p-2.5 font-mono font-semibold uppercase focus:ring-slate-900 focus:border-slate-900">
                        @error('code') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1.5">Promo Type *</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label class="cursor-pointer rounded-xl border p-3 flex items-start gap-2.5 transition-all {{ $discount_type === 'percent' ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                <input type="radio" wire:model.live="discount_type" value="percent" class="mt-0.5 text-slate-900 focus:ring-slate-900">
                                <div>
                                    <span class="block font-semibold text-slate-900">Percentage Discount</span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5">Influencer or percentage discount</span>
                                </div>
                            </label>

                            <label class="cursor-pointer rounded-xl border p-3 flex items-start gap-2.5 transition-all {{ $discount_type === 'fixed_price' ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900' : 'border-slate-200 bg-white hover:border-slate-300' }}">
                                <input type="radio" wire:model.live="discount_type" value="fixed_price" class="mt-0.5 text-slate-900 focus:ring-slate-900">
                                <div>
                                    <span class="block font-semibold text-slate-900">Fixed Price per Service</span>
                                    <span class="block text-[11px] text-slate-500 mt-0.5">Set price per course (no influencer)</span>
                                </div>
                            </label>
                        </div>
                        @error('discount_type') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    @if ($discount_type === 'fixed_price')
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div>
                                <h4 class="font-semibold text-slate-900">Set Price for Each Service *</h4>
                                <p class="text-[11px] text-slate-500 mt-0.5">Leave blank if a service is excluded from this promo.</p>
                            </div>

                            @error('coursePrices')
                                <span class="text-rose-600 font-semibold text-[11px] block bg-rose-50 border border-rose-200 px-3 py-1.5 rounded-lg">{{ $message }}</span>
                            @enderror

                            @php
                                $availableCourses = $courses ?? \App\Models\Course::orderBy('id')->get();
                            @endphp
                            <div class="space-y-2.5">
                                @forelse ($availableCourses as $course)
                                    <div class="bg-white rounded-xl border border-slate-200 p-3 flex flex-col gap-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-semibold text-slate-900 text-xs">{{ $course->name }}</span>
                                            <span class="text-[11px] text-slate-500">
                                                {{ number_format($course->price_rwf) }} RWF / {{ number_format($course->price_kes) }} KES / {{ number_format($course->price_tzs) }} TZS
                                            </span>
                                        </div>
                                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                            <div>
                                                <input type="number" min="0" step="1"
                                                    wire:model="coursePrices.{{ $course->id }}"
                                                    placeholder="RWF"
                                                    aria-label="Promo RWF price for {{ $course->name }}"
                                                    class="w-full rounded-xl border-slate-300 p-2 font-semibold text-xs focus:ring-slate-900 focus:border-slate-900">
                                                @error('coursePrices.' . $course->id)
                                                    <span class="text-rose-600 text-[10px] block mt-1">{{ $message }}</span>
                                                @enderror
                                            </div>
                                            <div>
                                                <input type="number" min="0" step="1"
                                                    wire:model="coursePricesKes.{{ $course->id }}"
                                                    placeholder="KES (opt)"
                                                    aria-label="Promo KES price for {{ $course->name }}"
                                                    class="w-full rounded-xl border-slate-300 p-2 font-semibold text-xs focus:ring-slate-900 focus:border-slate-900">
                                                @error('coursePricesKes.' . $course->id)
                                                    <span class="text-rose-600 text-[10px] block mt-1">{{ $message }}</span>
                                                @enderror
                                            </div>
                                            <div>
                                                <input type="number" min="0" step="1"
                                                    wire:model="coursePricesTzs.{{ $course->id }}"
                                                    placeholder="TZS (opt)"
                                                    aria-label="Promo TZS price for {{ $course->name }}"
                                                    class="w-full rounded-xl border-slate-300 p-2 font-semibold text-xs focus:ring-slate-900 focus:border-slate-900">
                                                @error('coursePricesTzs.' . $course->id)
                                                    <span class="text-rose-600 text-[10px] block mt-1">{{ $message }}</span>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-500">No courses found. Add a course under Courses &amp; Prices first.</p>
                                @endforelse
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Student Discount % *</label>
                                <input type="number" step="0.5" min="0" max="100" wire:model="discount_percent" placeholder="10.0"
                                    class="w-full rounded-xl border-slate-300 p-2.5 font-semibold focus:ring-slate-900 focus:border-slate-900">
                                @error('discount_percent') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Influencer Commission % *</label>
                                <input type="number" step="0.5" min="0" max="100" wire:model="commission_percent" placeholder="10.0"
                                    class="w-full rounded-xl border-slate-300 p-2.5 font-semibold focus:ring-slate-900 focus:border-slate-900">
                                @error('commission_percent') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Assigned Influencer Partner</label>
                            <select wire:model="influencer_id" class="w-full rounded-xl border-slate-300 p-2.5 bg-slate-50 font-medium focus:ring-slate-900 focus:border-slate-900">
                                <option value="">-- No Influencer (Global Code) --</option>
                                @foreach ($influencers as $user)
                                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                                @endforeach
                            </select>
                            @error('influencer_id') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Usage Limit (Optional)</label>
                        <input type="number" min="1" wire:model="usage_limit" placeholder="Leave empty for unlimited"
                            class="w-full rounded-xl border-slate-300 p-2.5 focus:ring-slate-900 focus:border-slate-900">
                        @error('usage_limit') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="checkbox" wire:model="is_active" id="is_active_chk" class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        <label for="is_active_chk" class="font-medium text-slate-700">Active (Students can use code)</label>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-3 border-t border-slate-100">
                        <button type="button" wire:click="closeModal()" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                            Cancel
                        </button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs">
                            {{ $editingId ? 'Save Changes' : 'Create Promo Code' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Delete Promo Code Confirmation Modal --}}
    @if (!empty($deleteModalPromoId))
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="closeDeleteModal">
            <div class="bg-white rounded-2xl p-6 max-w-md w-full space-y-4 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Delete Promo Code</h3>
                    <button type="button" wire:click="closeDeleteModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Are you sure you want to delete promo code <strong class="font-mono text-slate-900">{{ $deleteModalPromoCode }}</strong>? Existing student applications will be preserved, and this action cannot be undone.
                </p>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="closeDeleteModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmDelete" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs">
                        Delete Promo Code
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

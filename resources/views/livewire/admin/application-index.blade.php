<div>
<div class="space-y-5">

    {{-- Flash Messages --}}
    @if (session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl text-xs font-semibold flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-xs font-semibold flex items-center justify-between">
            <span>{{ session('error') }}</span>
        </div>
    @endif

    {{-- Search, Filters & Bulk Actions --}}
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 flex flex-wrap gap-3 items-center justify-between">
        <div class="flex-1 min-w-[220px]">
            <input type="text" wire:model.live.debounce.300ms="search"
                placeholder="Search by name, email, phone, or reference..."
                class="w-full rounded-xl border-slate-200 text-xs focus:ring-slate-900 focus:border-slate-900 px-3.5 py-2.5 bg-slate-50">
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <select wire:model.live="filterLocation" class="rounded-xl border-slate-200 text-xs font-medium bg-slate-50 px-3 py-2.5 text-slate-700">
                <option value="">All Campuses</option>
                <option value="Kigali">Kigali Studio (RWF)</option>
                <option value="Rubavu">Rubavu Studio (RWF)</option>
                <option value="Nairobi">Nairobi Hub (KES)</option>
                <option value="Mombasa">Mombasa Hub (KES)</option>
                <option value="Dar es Salaam">Dar es Salaam Hub (TZS)</option>
            </select>

            <select wire:model.live="filterStatus" class="rounded-xl border-slate-200 text-xs font-medium bg-slate-50 px-3 py-2.5 text-slate-700">
                <option value="">All Statuses</option>
                <option value="pending_verification">Pending Verification</option>
                <option value="verified_paid">Verified Paid</option>
                <option value="cancelled">Cancelled</option>
            </select>

            @if (count($selectedIds) > 0)
                <button type="button" wire:click="openBulkDeleteModal"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition-colors">
                    Delete Selected ({{ count($selectedIds) }})
                </button>
            @endif
        </div>
    </div>

    {{-- Applications Table --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-700">
                <thead class="bg-slate-50/70 border-b border-slate-100 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="p-4 w-10">
                            <input type="checkbox" wire:model.live="selectAll"
                                aria-label="Select all applications on this page"
                                class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                        </th>
                        <th class="p-4">Applicant</th>
                        <th class="p-4">Course &amp; Campus</th>
                        <th class="p-4">Tuition</th>
                        <th class="p-4">Promo / Influencer</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($applications as $app)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="p-4 align-top">
                                <input type="checkbox" wire:model.live="selectedIds" value="{{ $app->id }}"
                                    aria-label="Select {{ $app->reference_no }}"
                                    class="rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                            </td>

                            <td class="p-4 align-top space-y-0.5">
                                <span class="font-mono font-semibold text-amber-700 text-[11px] block">{{ $app->reference_no }}</span>
                                <span class="font-semibold text-slate-900 block text-sm">{{ $app->full_name }}</span>
                                <span class="text-slate-500 block text-[11px]">{{ $app->email }}</span>
                                <span class="text-slate-600 block text-[11px]">{{ $app->phone_code }} {{ $app->phone }}</span>
                            </td>

                            <td class="p-4 align-top space-y-1">
                                <span class="font-semibold text-slate-900 block">{{ $app->course ? $app->course->name : 'N/A' }}</span>
                                <span class="inline-block bg-slate-100 text-slate-700 font-medium px-2 py-0.5 rounded text-[11px]">
                                    {{ $app->location }} Studio
                                </span>
                                <span class="text-[11px] text-slate-500 block capitalize">{{ $app->schedule }}</span>
                            </td>

                            <td class="p-4 align-top space-y-1">
                                <div class="flex justify-between gap-3 text-slate-500 text-[11px]">
                                    <span>Base:</span>
                                    <span>{{ number_format($app->original_price) }} {{ $app->currency }}</span>
                                </div>
                                @if ($app->discount_amount > 0)
                                    <div class="flex justify-between gap-3 text-emerald-600 text-[11px]">
                                        <span>Discount:</span>
                                        <span>- {{ number_format($app->discount_amount) }} {{ $app->currency }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between gap-3 border-t border-slate-100 pt-1 text-xs">
                                    <span class="font-medium text-slate-700">Payable:</span>
                                    <strong class="text-slate-900 font-semibold">{{ number_format($app->final_price) }} {{ $app->currency }}</strong>
                                </div>
                            </td>

                            <td class="p-4 align-top space-y-1">
                                @if ($app->promoCode)
                                    <span class="bg-slate-100 text-slate-800 font-mono font-semibold px-2 py-0.5 rounded text-[11px] inline-block">
                                        {{ $app->promoCode->code }}
                                    </span>
                                    @if ($app->promoCode->isFixedPrice())
                                        <span class="text-[11px] text-sky-700 block">
                                            Fixed Price: {{ number_format($app->final_price) }} {{ $app->currency }}
                                        </span>
                                    @endif
                                    @if ($app->influencer)
                                        <span class="text-slate-700 font-medium block text-[11px]">{{ $app->influencer->name }}</span>
                                        <span class="text-emerald-700 font-semibold block text-[11px]">
                                            Comm: {{ number_format($app->commission_amount) }} {{ $app->currency }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-slate-400 text-[11px]">Direct</span>
                                @endif
                            </td>

                            <td class="p-4 align-top space-y-1">
                                @if ($app->payment_status === 'pending_verification')
                                    <span class="bg-amber-50 text-amber-800 border border-amber-200 font-semibold px-2.5 py-0.5 rounded-full text-[11px] inline-flex items-center">
                                        {{ $app->latestPayment ? 'Pending Payment' : 'Pending Verification' }}
                                    </span>
                                @elseif ($app->payment_status === 'verified_paid')
                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold px-2.5 py-0.5 rounded-full text-[11px] inline-flex items-center">
                                        Verified Paid
                                    </span>
                                    @if ($app->verifier)
                                        <span class="text-[11px] text-slate-500 block">By: {{ $app->verifier->name }}</span>
                                    @endif
                                @else
                                    <span class="bg-slate-100 text-slate-600 font-semibold px-2.5 py-0.5 rounded-full text-[11px] inline-flex items-center">
                                        Cancelled
                                    </span>
                                @endif

                                @if ($app->latestPayment)
                                    <span class="text-[11px] text-slate-500 block">
                                        Gateway: {{ ucfirst($app->latestPayment->status) }}{{ $app->latestPayment->payment_method ? ' · ' . $app->latestPayment->payment_method : '' }}
                                    </span>
                                    @if ($app->latestPayment->payment_reference)
                                        <span class="text-[11px] text-slate-500 font-mono block">Ref: {{ $app->latestPayment->payment_reference }}</span>
                                    @endif
                                @endif

                                @if ($app->influencer_id)
                                    <div class="pt-1">
                                        @if ($app->payout_status === 'transferred')
                                            <span class="bg-emerald-700 text-white font-medium px-2 py-0.5 rounded text-[10px] inline-block">
                                                Payout Transferred
                                            </span>
                                            <span class="text-[10px] text-slate-500 font-mono block">Ref: {{ $app->payout_reference }}</span>
                                        @elseif ($app->payout_status === 'confirmed')
                                            <span class="bg-amber-500 text-white font-medium px-2 py-0.5 rounded text-[10px] inline-block">
                                                Comm Confirmed
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </td>

                            <td class="p-4 align-top text-right">
                                <div class="flex flex-wrap justify-end gap-1.5">
                                    @if ($app->payment_status === 'pending_verification')
                                        @if ($app->latestPayment?->request_token)
                                            <button type="button" wire:click="syncGatewayStatus({{ $app->id }})"
                                                class="bg-slate-900 hover:bg-slate-800 text-white font-medium px-2.5 py-1.5 rounded-lg text-[11px] transition-colors">
                                                Sync Gateway
                                            </button>
                                        @endif
                                        <button type="button" wire:click="verifyPayment({{ $app->id }})"
                                            wire:confirm="Confirm that {{ $app->full_name }} has paid tuition?"
                                            class="bg-emerald-600 hover:bg-emerald-700 text-white font-medium px-2.5 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Verify Payment
                                        </button>
                                    @endif

                                    @if ($app->payment_status === 'verified_paid' && $app->influencer_id && $app->payout_status !== 'transferred')
                                        <button type="button" wire:click="openPayoutModal({{ $app->id }})"
                                            class="bg-slate-900 hover:bg-slate-800 text-white font-medium px-2.5 py-1.5 rounded-lg text-[11px] transition-colors">
                                            Record Payout
                                        </button>
                                    @endif

                                    <button type="button" wire:click="openDeleteModal({{ $app->id }})"
                                        class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-medium px-2.5 py-1.5 rounded-lg text-[11px] transition-colors">
                                        Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-slate-500">
                                No student applications match your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $applications->links() }}
        </div>
    </div>
</div>

    {{-- PAYOUT MODAL --}}
    @if ($payoutModalAppId)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="closePayoutModal">
            <div class="bg-white rounded-2xl p-6 max-w-md w-full space-y-5 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Record Influencer Payout</h3>
                    <button type="button" wire:click="closePayoutModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Enter the MoMo, M-PESA, or bank transaction reference number to confirm funds transfer to the influencer.
                </p>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Transaction Reference Number</label>
                    <input type="text" wire:model="payoutReference" placeholder="e.g. TXN-998822"
                        class="w-full rounded-xl border-slate-300 p-2.5 text-xs font-mono focus:ring-slate-900 focus:border-slate-900">
                    @error('payoutReference') <span class="text-rose-600 text-[11px] block mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="closePayoutModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="button" wire:click="recordPayout" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs">
                        Confirm Payout
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- SINGLE DELETE MODAL --}}
    @if ($deleteModalAppId)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="closeDeleteModal">
            <div class="bg-white rounded-2xl p-6 max-w-md w-full space-y-4 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Delete Application</h3>
                    <button type="button" wire:click="closeDeleteModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Are you sure you want to delete application <strong class="font-mono text-slate-900">{{ $deleteModalRef }}</strong> for <strong class="text-slate-900">{{ $deleteModalName }}</strong>? This action cannot be undone.
                </p>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="closeDeleteModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmDelete" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs">
                        Delete Application
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- BULK DELETE MODAL --}}
    @if ($showBulkDeleteModal)
        <div class="fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4" wire:click.self="closeBulkDeleteModal">
            <div class="bg-white rounded-2xl p-6 max-w-md w-full space-y-4 shadow-xl border border-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900 font-heading">Delete Selected Applications</h3>
                    <button type="button" wire:click="closeBulkDeleteModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                </div>

                <p class="text-xs text-slate-600 leading-relaxed">
                    Are you sure you want to delete <strong class="text-slate-900">{{ count($selectedIds) }}</strong> selected {{ count($selectedIds) === 1 ? 'application' : 'applications' }}? All associated payment records will also be removed. This action cannot be undone.
                </p>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="closeBulkDeleteModal" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs">
                        Cancel
                    </button>
                    <button type="button" wire:click="confirmBulkDelete" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs">
                        Delete {{ count($selectedIds) }} Selected
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>

<div class="space-y-6">

    {{-- Top KPI Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
            <div class="text-xs font-medium text-slate-500">Total Applications</div>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-slate-900 font-heading">{{ number_format($totalApplications) }}</div>
                <a href="{{ route('admin.applications') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900">View all</a>
            </div>
            <div class="mt-2 text-xs text-slate-500">All campus intakes</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
            <div class="text-xs font-medium text-slate-500">Paid &amp; Confirmed</div>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-emerald-700 font-heading">{{ number_format($paidApplications) }}</div>
                @if ($totalApplications > 0)
                    <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">
                        {{ round(($paidApplications / $totalApplications) * 100) }}%
                    </span>
                @endif
            </div>
            <div class="mt-2 text-xs text-slate-500">Verified seats</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
            <div class="text-xs font-medium text-slate-500">Pending Payment</div>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-amber-600 font-heading">{{ number_format($pendingApplications) }}</div>
                <span class="text-xs font-medium text-slate-500">Awaiting verification</span>
            </div>
            <div class="mt-2 text-xs text-slate-500">Online &amp; local transfers</div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
            <div class="text-xs font-medium text-slate-500">Verified Revenue (RWF)</div>
            <div class="mt-2 flex items-baseline justify-between">
                <div class="text-2xl font-bold text-slate-900 font-heading">{{ number_format($rwfRevenue) }} RWF</div>
            </div>
            <div class="mt-2 text-xs text-slate-500 truncate">
                @if ($kesRevenue > 0 || $tzsRevenue > 0)
                    {{ $kesRevenue > 0 ? number_format($kesRevenue) . ' KES' : '' }}{{ $kesRevenue > 0 && $tzsRevenue > 0 ? ' · ' : '' }}{{ $tzsRevenue > 0 ? number_format($tzsRevenue) . ' TZS' : '' }}
                @else
                    {{ $activePromoCodes }} active promo {{ $activePromoCodes === 1 ? 'code' : 'codes' }}
                @endif
            </div>
        </div>
    </div>

    {{-- Graphs & Pie Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        {{-- Monthly Applications Bar Graph --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900 font-heading">Monthly Applications</h2>
                    <p class="text-xs text-slate-500">Last 6 months</p>
                </div>
                <span class="text-xs font-semibold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
                    Peak: {{ max($chartValues) }}
                </span>
            </div>

            <div class="h-48 flex items-end gap-3 pt-6 pb-2 border-b border-slate-100">
                @foreach ($chartMonths as $idx => $monthLabel)
                    @php
                        $val = $chartValues[$idx] ?? 0;
                        $heightPct = $val > 0 ? max(10, round(($val / $maxChartVal) * 100)) : 4;
                    @endphp
                    <div class="flex-1 flex flex-col items-center justify-end h-full gap-1.5">
                        <span class="text-[11px] font-semibold text-slate-700">{{ $val }}</span>
                        <div class="w-full max-w-[34px] rounded-t-lg transition-all {{ $val > 0 ? 'bg-slate-900 hover:bg-amber-500' : 'bg-slate-100' }}"
                            style="height: {{ $heightPct }}%;"
                            title="{{ $monthLabel }}: {{ $val }} applications">
                        </div>
                        <span class="text-[10px] font-medium text-slate-500 truncate w-full text-center">
                            {{ $monthLabel }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Applications by Campus (Pie / Donut Chart) --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900 font-heading">Applications by Campus</h2>
                <p class="text-xs text-slate-500">Distribution across locations</p>
            </div>

            <div class="flex items-center gap-5">
                <div class="relative w-32 h-32 shrink-0">
                    <svg viewBox="0 0 36 36" class="w-32 h-32 -rotate-90">
                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#f1f5f9" stroke-width="3.6" />
                        @if ($totalApplications > 0)
                            @foreach ($campusBreakdown as $slice)
                                @if ($slice['pct'] > 0)
                                    <circle cx="18" cy="18" r="15.915" fill="none"
                                        stroke="{{ $slice['color'] }}"
                                        stroke-width="3.6"
                                        stroke-dasharray="{{ $slice['pct'] }} {{ 100 - $slice['pct'] }}"
                                        stroke-dashoffset="{{ -$slice['offset'] }}" />
                                @endif
                            @endforeach
                        @endif
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-lg font-bold text-slate-900 font-heading">{{ $totalApplications }}</span>
                        <span class="text-[10px] text-slate-500">Total</span>
                    </div>
                </div>

                <div class="flex-1 space-y-2 min-w-0">
                    @foreach ($campusBreakdown as $slice)
                        <div class="flex items-center justify-between text-xs gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $slice['color'] }};"></span>
                                <span class="text-slate-700 truncate">{{ $slice['label'] }}</span>
                            </div>
                            <span class="font-semibold text-slate-900 shrink-0">{{ $slice['count'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Payment Status (Pie / Donut Chart) --}}
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-900 font-heading">Payment Status</h2>
                <p class="text-xs text-slate-500">Verification breakdown</p>
            </div>

            <div class="flex items-center gap-5">
                <div class="relative w-32 h-32 shrink-0">
                    <svg viewBox="0 0 36 36" class="w-32 h-32 -rotate-90">
                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#f1f5f9" stroke-width="3.6" />
                        @if ($totalApplications > 0)
                            @foreach ($statusBreakdown as $slice)
                                @if ($slice['pct'] > 0)
                                    <circle cx="18" cy="18" r="15.915" fill="none"
                                        stroke="{{ $slice['color'] }}"
                                        stroke-width="3.6"
                                        stroke-dasharray="{{ $slice['pct'] }} {{ 100 - $slice['pct'] }}"
                                        stroke-dashoffset="{{ -$slice['offset'] }}" />
                                @endif
                            @endforeach
                        @endif
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-lg font-bold text-slate-900 font-heading">
                            {{ $totalApplications > 0 ? round(($paidApplications / $totalApplications) * 100) : 0 }}%
                        </span>
                        <span class="text-[10px] text-slate-500">Paid</span>
                    </div>
                </div>

                <div class="flex-1 space-y-2.5 min-w-0">
                    @foreach ($statusBreakdown as $slice)
                        <div class="flex items-center justify-between text-xs gap-2">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $slice['color'] }};"></span>
                                <span class="text-slate-700 truncate">{{ $slice['label'] }}</span>
                            </div>
                            <span class="font-semibold text-slate-900 shrink-0">
                                {{ $slice['count'] }} ({{ $slice['pct'] }}%)
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Applications --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 font-heading">Recent Applications</h2>
                <p class="text-xs text-slate-500">Latest student submissions</p>
            </div>
            <a href="{{ route('admin.applications') }}" class="text-xs font-semibold text-slate-700 hover:text-slate-900">
                View all →
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-left">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Applicant</th>
                        <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Course</th>
                        <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Campus</th>
                        <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Amount</th>
                        <th class="px-5 py-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-5 py-3 text-right text-[11px] font-semibold uppercase tracking-wider text-slate-500">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($recentApplications as $app)
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-slate-900">{{ $app->full_name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $app->phone_code }} {{ $app->phone }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">
                                {{ $app->course?->name ?? '—' }}
                                @if ($app->promoCode)
                                    <span class="ml-1 inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold">
                                        {{ $app->promoCode->code }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">{{ $app->location }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900 whitespace-nowrap">
                                {{ number_format($app->final_price) }} {{ $app->currency ?: 'RWF' }}
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                @if ($app->payment_status === 'verified_paid')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700">
                                        Paid
                                    </span>
                                @elseif (in_array($app->payment_status, ['pending_verification', 'pending'], true))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700">
                                        Pending
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                        {{ ucfirst(str_replace('_', ' ', $app->payment_status)) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-slate-500 whitespace-nowrap">
                                {{ $app->created_at?->diffForHumans() }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">
                                No applications submitted yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

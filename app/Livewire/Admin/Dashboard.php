<?php

namespace App\Livewire\Admin;

use App\Models\Application;
use App\Models\PromoCode;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $totalApplications = Application::count();
        $pendingApplications = Application::whereIn('payment_status', ['pending_verification', 'pending'])->count();
        $paidApplications = Application::where('payment_status', 'verified_paid')->count();
        $otherApplications = max(0, $totalApplications - $pendingApplications - $paidApplications);

        $rwfRevenue = (int) Application::where('payment_status', 'verified_paid')
            ->where(fn ($q) => $q->where('currency', 'RWF')->orWhereNull('currency'))
            ->sum('final_price');
        $kesRevenue = (int) Application::where('payment_status', 'verified_paid')
            ->where('currency', 'KES')
            ->sum('final_price');
        $tzsRevenue = (int) Application::where('payment_status', 'verified_paid')
            ->where('currency', 'TZS')
            ->sum('final_price');

        $activePromoCodes = PromoCode::where('is_active', true)->count();

        // Monthly applications trend (last 6 months)
        $chartMonths = [];
        $chartValues = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $chartMonths[] = $date->format('M Y');
            $chartValues[] = Application::whereYear('created_at', $date->year)
                ->whereMonth('created_at', $date->month)
                ->count();
        }
        $maxChartVal = max(max($chartValues), 1);

        // Campus breakdown for pie/donut chart
        $campusPalette = [
            'Kigali' => '#0f172a',
            'Rubavu' => '#475569',
            'Nairobi' => '#d97706',
            'Mombasa' => '#f59e0b',
            'Dar es Salaam' => '#059669',
        ];
        $campusCounts = Application::selectRaw('location, COUNT(*) as total')
            ->groupBy('location')
            ->pluck('total', 'location');

        $campusBreakdown = [];
        $campusOffset = 0.0;
        foreach ($campusPalette as $campus => $color) {
            $count = (int) ($campusCounts[$campus] ?? 0);
            $pct = $totalApplications > 0 ? round(($count / $totalApplications) * 100, 1) : 0.0;
            $campusBreakdown[] = [
                'label' => $campus,
                'count' => $count,
                'pct' => $pct,
                'color' => $color,
                'offset' => $campusOffset,
            ];
            $campusOffset += $pct;
        }

        // Payment status breakdown for pie/donut chart
        $statusSlicesRaw = [
            ['label' => 'Paid', 'count' => $paidApplications, 'color' => '#10b981'],
            ['label' => 'Pending', 'count' => $pendingApplications, 'color' => '#f59e0b'],
            ['label' => 'Other', 'count' => $otherApplications, 'color' => '#94a3b8'],
        ];
        $statusBreakdown = [];
        $statusOffset = 0.0;
        foreach ($statusSlicesRaw as $slice) {
            $pct = $totalApplications > 0 ? round(($slice['count'] / $totalApplications) * 100, 1) : 0.0;
            $statusBreakdown[] = [
                'label' => $slice['label'],
                'count' => $slice['count'],
                'pct' => $pct,
                'color' => $slice['color'],
                'offset' => $statusOffset,
            ];
            $statusOffset += $pct;
        }

        $recentApplications = Application::with(['course', 'promoCode'])
            ->latest()
            ->take(6)
            ->get();

        return view('livewire.admin.dashboard', [
            'totalApplications' => $totalApplications,
            'pendingApplications' => $pendingApplications,
            'paidApplications' => $paidApplications,
            'rwfRevenue' => $rwfRevenue,
            'kesRevenue' => $kesRevenue,
            'tzsRevenue' => $tzsRevenue,
            'activePromoCodes' => $activePromoCodes,
            'chartMonths' => $chartMonths,
            'chartValues' => $chartValues,
            'maxChartVal' => $maxChartVal,
            'campusBreakdown' => $campusBreakdown,
            'statusBreakdown' => $statusBreakdown,
            'recentApplications' => $recentApplications,
        ])->layout('layouts.admin', ['header' => 'Dashboard']);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderEscalation;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class OrderStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;
    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $todayRevenue = Order::whereDate('created_at', today())
            ->where('payment_status', PaymentStatus::PAID)
            ->sum('total_amount');

        $yesterdayRevenue = Order::whereDate('created_at', now()->subDay()->toDateString())
            ->where('payment_status', PaymentStatus::PAID)
            ->sum('total_amount');

        $revenueTrend = $yesterdayRevenue > 0
            ? round((($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100, 1)
            : 0;

        $last7Days = Order::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', Carbon::today()->subDays(6))
            ->groupBy('date')
            ->pluck('count', 'date');

        $sparkline = collect(range(6, 0))
            ->map(fn ($d) => (int) ($last7Days[Carbon::today()->subDays($d)->toDateString()] ?? 0))
            ->values()
            ->all();

        $openEscalations  = OrderEscalation::whereIn('status', ['open', 'in_progress'])->count();
        $criticalCount    = OrderEscalation::where('priority', 'critical')->where('status', 'open')->count();

        return [
            Stat::make('Total Orders', Order::count())
                ->description('All time')
                ->descriptionIcon('heroicon-m-shopping-bag')
                ->chart($sparkline)
                ->color('primary'),

            Stat::make('Orders Today', Order::whereDate('created_at', today())->count())
                ->description('Created today')
                ->descriptionIcon('heroicon-m-calendar')
                ->color('success'),

            Stat::make('Pending Payment', Order::where('payment_status', PaymentStatus::PENDING)->count())
                ->description('Awaiting payment')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Shipped', Order::where('status', OrderStatus::SHIPPED)->count())
                ->description('In transit')
                ->descriptionIcon('heroicon-m-truck')
                ->color('info'),

            Stat::make('Revenue Today', '€' . number_format($todayRevenue, 2))
                ->description(($revenueTrend >= 0 ? '+' : '') . $revenueTrend . '% vs yesterday')
                ->descriptionIcon($revenueTrend >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($revenueTrend >= 0 ? 'success' : 'danger'),

            Stat::make('Open Escalations', $openEscalations)
                ->description($criticalCount . ' critical — needs attention')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($criticalCount > 0 ? 'danger' : ($openEscalations > 0 ? 'warning' : 'success')),
        ];
    }
}

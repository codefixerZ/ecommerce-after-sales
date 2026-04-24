<?php

namespace App\Filament\Widgets;

use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class RevenueChartWidget extends ChartWidget
{
    protected ?string $heading = 'Revenue Last 14 Days (€)';
    protected static ?int $sort = 3;
    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn ($d) => Carbon::today()->subDays($d));

        $revenue = Order::selectRaw('DATE(created_at) as date, SUM(total_amount) as total')
            ->where('payment_status', PaymentStatus::PAID)
            ->where('created_at', '>=', Carbon::today()->subDays(13))
            ->groupBy('date')
            ->pluck('total', 'date');

        return [
            'datasets' => [
                [
                    'label'           => 'Revenue (€)',
                    'data'            => $days->map(fn ($d) => round((float) ($revenue[$d->toDateString()] ?? 0), 2))->values()->all(),
                    'backgroundColor' => $days->map(fn ($d) => 'rgba(16,185,129,0.7)')->values()->all(),
                    'borderColor'     => 'rgba(16,185,129,1)',
                    'borderWidth'     => 1,
                ],
            ],
            'labels' => $days->map(fn ($d) => $d->format('M d'))->values()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}

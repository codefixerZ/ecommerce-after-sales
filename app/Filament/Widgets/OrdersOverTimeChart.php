<?php

namespace App\Filament\Widgets;

use App\Domains\Orders\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class OrdersOverTimeChart extends ChartWidget
{
    protected ?string $heading = 'Orders Over Time (30 Days)';
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn ($d) => Carbon::today()->subDays($d));

        $counts = Order::selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('created_at', '>=', Carbon::today()->subDays(29))
            ->groupBy('date')
            ->pluck('count', 'date');

        return [
            'datasets' => [
                [
                    'label'           => 'Orders',
                    'data'            => $days->map(fn ($d) => $counts[$d->toDateString()] ?? 0)->values()->all(),
                    'fill'            => true,
                    'backgroundColor' => 'rgba(99,102,241,0.1)',
                    'borderColor'     => 'rgba(99,102,241,1)',
                    'tension'         => 0.4,
                ],
            ],
            'labels' => $days->map(fn ($d) => $d->format('M d'))->values()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}

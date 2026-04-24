<?php

namespace App\Filament\Exports;

use App\Domains\Orders\Models\Order;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class OrderExporter extends Exporter
{
    protected static ?string $model = Order::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('order_number')->label('Order Number'),
            ExportColumn::make('customer.name')->label('Customer'),
            ExportColumn::make('customer.email')->label('Customer Email'),
            ExportColumn::make('status')->formatStateUsing(fn ($state) => $state?->label() ?? $state),
            ExportColumn::make('payment_status')->formatStateUsing(fn ($state) => $state?->label() ?? $state),
            ExportColumn::make('source'),
            ExportColumn::make('subtotal'),
            ExportColumn::make('tax_amount'),
            ExportColumn::make('shipping_amount'),
            ExportColumn::make('discount_amount'),
            ExportColumn::make('total_amount'),
            ExportColumn::make('currency'),
            ExportColumn::make('tracking_number'),
            ExportColumn::make('carrier'),
            ExportColumn::make('created_at'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $count = number_format($export->successful_rows);
        return "Your order export of {$count} rows is ready for download.";
    }
}

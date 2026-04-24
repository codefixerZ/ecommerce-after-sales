<?php

namespace App\Filament\Resources;

use App\Domains\Integrations\Models\IntegrationLog;
use App\Filament\Resources\IntegrationLogResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class IntegrationLogResource extends Resource
{
    protected static ?string $model = IntegrationLog::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-server-stack';
    protected static string|\UnitEnum|null $navigationGroup = 'Integrations';
    protected static ?string $navigationLabel = 'Integration Logs';
    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('integration')
                    ->badge()
                    ->color(fn (string $state) => match($state) {
                        'erp'     => 'primary',
                        'shopify' => 'success',
                        'stripe'  => 'warning',
                        default   => 'gray',
                    }),
                Tables\Columns\TextColumn::make('action')->searchable(),
                Tables\Columns\TextColumn::make('direction')->badge(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state) => match($state) {
                        'success' => 'success',
                        'failed'  => 'danger',
                        'partial' => 'warning',
                        default   => 'gray',
                    }),
                Tables\Columns\TextColumn::make('external_reference')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('response_status')->label('HTTP'),
                Tables\Columns\TextColumn::make('duration_ms')->label('ms')->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('integration')
                    ->options(['erp' => 'ERP', 'shopify' => 'Shopify', 'stripe' => 'Stripe']),
                Tables\Filters\SelectFilter::make('status')
                    ->options(['success' => 'Success', 'failed' => 'Failed', 'partial' => 'Partial']),
            ])
            ->defaultSort('created_at', 'desc')
            ->poll('30s');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListIntegrationLogs::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}

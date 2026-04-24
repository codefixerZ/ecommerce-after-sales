<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class StatusHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistories';
    protected static ?string $title = 'Status History';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('to_status')
            ->columns([
                Tables\Columns\TextColumn::make('from_status')
                    ->badge()
                    ->color(fn ($state) => $state ? \App\Domains\Orders\Enums\OrderStatus::from($state)->color() : 'gray')
                    ->formatStateUsing(fn ($state) => $state ? \App\Domains\Orders\Enums\OrderStatus::from($state)->label() : '—'),
                Tables\Columns\TextColumn::make('to_status')
                    ->badge()
                    ->color(fn ($state) => $state ? \App\Domains\Orders\Enums\OrderStatus::from($state)->color() : 'gray')
                    ->formatStateUsing(fn ($state) => $state ? \App\Domains\Orders\Enums\OrderStatus::from($state)->label() : '—'),
                Tables\Columns\TextColumn::make('comment'),
                Tables\Columns\TextColumn::make('triggered_by'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated(false);
    }
}

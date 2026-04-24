<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Schemas\Schema;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';
    protected static ?string $title = 'Order Items';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('sku')->label('SKU')->copyable(),
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('quantity')->alignCenter(),
                Tables\Columns\TextColumn::make('unit_price')->money('eur'),
                Tables\Columns\TextColumn::make('tax_rate')->suffix('%'),
                Tables\Columns\TextColumn::make('subtotal')->money('eur')->weight(\Filament\Support\Enums\FontWeight::Bold),
            ])
            ->heading('Line Items');
    }
}

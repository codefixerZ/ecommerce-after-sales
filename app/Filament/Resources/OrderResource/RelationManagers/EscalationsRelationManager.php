<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class EscalationsRelationManager extends RelationManager
{
    protected static string $relationship = 'escalations';
    protected static ?string $title = 'Escalations';

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Select::make('priority')
                ->options(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'])
                ->required(),
            Forms\Components\Select::make('reason')
                ->options([
                    'item_not_received'  => 'Item Not Received',
                    'wrong_item_shipped' => 'Wrong Item Shipped',
                    'item_damaged'       => 'Item Damaged / Defective',
                    'refund_requested'   => 'Refund Requested',
                    'payment_issue'      => 'Payment Issue',
                    'delivery_delay'     => 'Delivery Delay',
                    'customer_complaint' => 'Customer Complaint',
                    'fraud_suspicion'    => 'Fraud Suspicion',
                    'other'              => 'Other',
                ])
                ->required(),
            Forms\Components\Select::make('status')
                ->options(['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed'])
                ->required(),
            Forms\Components\TextInput::make('assigned_to')->label('Assigned To'),
            Forms\Components\Textarea::make('description')->rows(3)->columnSpanFull(),
            Forms\Components\Textarea::make('resolution_notes')->rows(3)->columnSpanFull()
                ->label('Resolution Notes'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reason')
            ->columns([
                Tables\Columns\TextColumn::make('priority')
                    ->badge()
                    ->color(fn ($state) => match($state) {
                        'critical' => 'danger',
                        'high'     => 'warning',
                        'medium'   => 'info',
                        default    => 'gray',
                    }),
                Tables\Columns\TextColumn::make('reason')
                    ->formatStateUsing(fn ($state) => str_replace('_', ' ', ucfirst($state))),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state) => match($state) {
                        'open'        => 'danger',
                        'in_progress' => 'warning',
                        'resolved'    => 'success',
                        default       => 'gray',
                    }),
                Tables\Columns\TextColumn::make('assigned_to')->label('Assigned To'),
                Tables\Columns\TextColumn::make('created_by')->label('Created By'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->headerActions([
                \Filament\Actions\CreateAction::make(),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                Action::make('resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status !== 'resolved')
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Textarea::make('resolution_notes')->required()->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update([
                            'status'           => 'resolved',
                            'resolution_notes' => $data['resolution_notes'],
                            'resolved_at'      => now(),
                        ]);
                        Notification::make()->title('Escalation resolved')->success()->send();
                    }),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}

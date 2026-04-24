<?php

namespace App\Filament\Resources;

use App\Domains\Orders\Models\OrderEscalation;
use App\Filament\Resources\OrderEscalationResource\Pages;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class OrderEscalationResource extends Resource
{
    protected static ?string $model = OrderEscalation::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';
    protected static string|\UnitEnum|null $navigationGroup = 'After-Sales';
    protected static ?int $navigationSort = 1;
    protected static ?string $navigationLabel = 'Escalations';

    public static function getNavigationBadge(): ?string
    {
        $count = OrderEscalation::where('status', 'open')->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return OrderEscalation::where('priority', 'critical')->where('status', 'open')->exists()
            ? 'danger'
            : 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('Escalation Details')
                ->schema([
                    Forms\Components\Select::make('order_id')
                        ->relationship('order', 'order_number')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->label('Order'),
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
                        ->default('open')
                        ->required(),
                ])->columns(2),

            Section::make('Assignment & Details')
                ->schema([
                    Forms\Components\TextInput::make('assigned_to')->label('Assigned To')->placeholder('agent@example.com'),
                    Forms\Components\TextInput::make('created_by')->label('Created By')->disabled(),
                    Forms\Components\Textarea::make('description')->rows(4)->columnSpanFull(),
                ])->columns(2),

            Section::make('Resolution')
                ->schema([
                    Forms\Components\Textarea::make('resolution_notes')->rows(4)->columnSpanFull(),
                    Forms\Components\DateTimePicker::make('resolved_at'),
                ])
                ->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order.order_number')
                    ->searchable()
                    ->sortable()
                    ->label('Order'),
                Tables\Columns\TextColumn::make('order.customer.name')
                    ->label('Customer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('priority')
                    ->badge()
                    ->color(fn ($state) => match($state) {
                        'critical' => 'danger',
                        'high'     => 'warning',
                        'medium'   => 'info',
                        default    => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('reason')
                    ->formatStateUsing(fn ($state) => str_replace('_', ' ', ucfirst($state))),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state) => match($state) {
                        'open'        => 'danger',
                        'in_progress' => 'warning',
                        'resolved'    => 'success',
                        default       => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('assigned_to')->label('Assigned To')->toggleable(),
                Tables\Columns\TextColumn::make('created_by')->label('Created By')->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(['open' => 'Open', 'in_progress' => 'In Progress', 'resolved' => 'Resolved', 'closed' => 'Closed']),
                Tables\Filters\SelectFilter::make('priority')
                    ->options(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical']),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),
                \Filament\Actions\Action::make('resolve')
                    ->label('Resolve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (OrderEscalation $record) => $record->status !== 'resolved')
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Textarea::make('resolution_notes')
                            ->label('Resolution Notes')
                            ->required()
                            ->rows(3),
                    ])
                    ->action(function (OrderEscalation $record, array $data) {
                        $record->update([
                            'status'           => 'resolved',
                            'resolution_notes' => $data['resolution_notes'],
                            'resolved_at'      => now(),
                        ]);
                        Notification::make()->title('Escalation resolved')->success()->send();
                    }),
                DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([
                    \Filament\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListOrderEscalations::route('/'),
            'create' => Pages\CreateOrderEscalation::route('/create'),
            'view'   => Pages\ViewOrderEscalation::route('/{record}'),
            'edit'   => Pages\EditOrderEscalation::route('/{record}/edit'),
        ];
    }
}

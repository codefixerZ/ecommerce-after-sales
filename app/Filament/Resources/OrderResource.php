<?php

namespace App\Filament\Resources;

use App\Domains\Orders\DTOs\UpdateOrderStatusDTO;
use App\Domains\Orders\Enums\OrderStatus;
use App\Domains\Orders\Enums\PaymentStatus;
use App\Domains\Orders\Models\Order;
use App\Domains\Orders\Models\OrderEscalation;
use App\Domains\Orders\Services\OrderService;
use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers\EscalationsRelationManager;
use App\Filament\Resources\OrderResource\RelationManagers\ItemsRelationManager;
use App\Filament\Resources\OrderResource\RelationManagers\StatusHistoryRelationManager;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\SpatieTagsInput;
use Filament\Tables\Columns\SpatieTagsColumn;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';
    protected static string|\UnitEnum|null $navigationGroup = 'Orders';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'order_number';

    public static function getNavigationBadge(): ?string
    {
        $open = OrderEscalation::whereIn('status', ['open', 'in_progress'])->count();
        return $open > 0 ? (string) $open : null;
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
            Section::make('Order Details')
                ->schema([
                    Forms\Components\TextInput::make('order_number')
                        ->disabled()
                        ->label('Order Number'),
                    Forms\Components\Select::make('customer_id')
                        ->relationship('customer', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Forms\Components\Select::make('status')
                        ->options(collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                        ->required(),
                    Forms\Components\Select::make('payment_status')
                        ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                        ->required(),
                    Forms\Components\Select::make('source')
                        ->options(['manual' => 'Manual', 'shopify' => 'Shopify', 'erp' => 'ERP', 'api' => 'API']),
                    SpatieTagsInput::make('tags')
                        ->label('Tags')
                        ->placeholder('VIP, Urgent, Lost Package…')
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Financials')
                ->schema([
                    Forms\Components\TextInput::make('subtotal')->numeric()->prefix('€')->disabled(),
                    Forms\Components\TextInput::make('tax_amount')->numeric()->prefix('€')->disabled(),
                    Forms\Components\TextInput::make('shipping_amount')->numeric()->prefix('€'),
                    Forms\Components\TextInput::make('discount_amount')->numeric()->prefix('€'),
                    Forms\Components\TextInput::make('total_amount')->numeric()->prefix('€')->disabled(),
                    Forms\Components\TextInput::make('currency')->maxLength(3),
                ])->columns(3),

            Section::make('Shipping')
                ->schema([
                    Forms\Components\TextInput::make('tracking_number'),
                    Forms\Components\TextInput::make('carrier'),
                ])->columns(2),

            Section::make('Customer Notes')
                ->schema([
                    Forms\Components\Textarea::make('notes')->rows(3)->columnSpanFull(),
                ]),

            Section::make('Internal Notes')
                ->description('Visible to staff only — not shared with the customer.')
                ->schema([
                    Forms\Components\RichEditor::make('internal_notes')
                        ->toolbarButtons(['bold', 'italic', 'underline', 'bulletList', 'orderedList', 'link'])
                        ->columnSpanFull(),
                ])
                ->collapsible(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight(\Filament\Support\Enums\FontWeight::Medium),
                Tables\Columns\TextColumn::make('customer.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('customer.email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (OrderStatus $state) => $state->color())
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label()),
                Tables\Columns\TextColumn::make('payment_status')
                    ->badge()
                    ->color(fn (PaymentStatus $state) => $state->color())
                    ->formatStateUsing(fn (PaymentStatus $state) => $state->label()),
                Tables\Columns\TextColumn::make('total_amount')
                    ->money('eur')
                    ->sortable(),
                Tables\Columns\TextColumn::make('source')
                    ->badge()
                    ->toggleable(),
                SpatieTagsColumn::make('tags')
                    ->toggleable(),
                Tables\Columns\IconColumn::make('has_escalation')
                    ->label('Escalated')
                    ->boolean()
                    ->getStateUsing(fn (Order $record) => $record->escalations()->whereIn('status', ['open', 'in_progress'])->exists())
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon(null)
                    ->trueColor('danger')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\SelectFilter::make('payment_status')
                    ->options(collect(PaymentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
                Tables\Filters\SelectFilter::make('source')
                    ->options(['manual' => 'Manual', 'shopify' => 'Shopify', 'erp' => 'ERP', 'api' => 'API']),
                Tables\Filters\Filter::make('has_escalation')
                    ->label('Has open escalation')
                    ->query(fn (Builder $query) => $query->whereHas(
                        'escalations', fn ($q) => $q->whereIn('status', ['open', 'in_progress'])
                    )),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        return $query
                            ->when($data['from'],  fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                            ->when($data['until'], fn ($q, $d) => $q->whereDate('created_at', '<=', $d));
                    }),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make(),

                Action::make('update_status')
                    ->label('Update Status')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->form([
                        Forms\Components\Select::make('status')
                            ->options(fn (Order $record) => collect($record->status->allowedTransitions())
                                ->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                            ->required()
                            ->label('New Status'),
                        Forms\Components\TextInput::make('tracking_number')
                            ->label('Tracking Number')
                            ->visible(fn (array $get) => $get('status') === OrderStatus::SHIPPED->value),
                        Forms\Components\TextInput::make('carrier')
                            ->label('Carrier')
                            ->visible(fn (array $get) => $get('status') === OrderStatus::SHIPPED->value),
                        Forms\Components\Textarea::make('comment')->nullable()->rows(2),
                    ])
                    ->action(function (Order $record, array $data) {
                        try {
                            app(OrderService::class)->updateStatus(
                                $record,
                                UpdateOrderStatusDTO::fromArray([
                                    'status'          => $data['status'],
                                    'comment'         => $data['comment'] ?? null,
                                    'tracking_number' => $data['tracking_number'] ?? null,
                                    'carrier'         => $data['carrier'] ?? null,
                                    'triggered_by'    => 'admin',
                                ])
                            );
                            Notification::make()
                                ->title('Status updated to ' . OrderStatus::from($data['status'])->label())
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()->title($e->getMessage())->danger()->send();
                        }
                    }),

                Action::make('escalate')
                    ->label('Escalate')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Select::make('priority')
                            ->options(['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'critical' => 'Critical'])
                            ->default('medium')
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
                        Forms\Components\TextInput::make('assigned_to')
                            ->label('Assign To')
                            ->placeholder('agent@example.com'),
                        Forms\Components\Textarea::make('description')->rows(3),
                    ])
                    ->action(function (Order $record, array $data) {
                        $record->escalations()->create([
                            'reason'      => $data['reason'],
                            'priority'    => $data['priority'],
                            'description' => $data['description'] ?? null,
                            'assigned_to' => $data['assigned_to'] ?? null,
                            'created_by'  => auth()->user()?->email ?? 'admin',
                            'status'      => 'open',
                        ]);
                        Notification::make()
                            ->title('Escalation created')
                            ->body('Order ' . $record->order_number . ' escalated as ' . strtoupper($data['priority']))
                            ->warning()
                            ->send();
                    }),

                Action::make('request_refund')
                    ->label('Request Refund')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('gray')
                    ->visible(fn (Order $record) => in_array($record->status, [OrderStatus::RETURNED, OrderStatus::CANCELLED]))
                    ->requiresConfirmation()
                    ->modalHeading('Request Refund')
                    ->modalDescription('This will log a refund escalation for the payments team.')
                    ->form([
                        Forms\Components\TextInput::make('amount')
                            ->label('Refund Amount (€)')
                            ->numeric()
                            ->default(fn (Order $record) => $record->total_amount)
                            ->required(),
                        Forms\Components\Select::make('reason')
                            ->options([
                                'customer_return'  => 'Customer Return',
                                'defective_item'   => 'Defective Item',
                                'wrong_item'       => 'Wrong Item Sent',
                                'not_delivered'    => 'Not Delivered',
                                'duplicate_charge' => 'Duplicate Charge',
                            ])
                            ->required(),
                        Forms\Components\Textarea::make('notes')->rows(2),
                    ])
                    ->action(function (Order $record, array $data) {
                        $record->escalations()->create([
                            'reason'      => 'refund_requested',
                            'priority'    => 'high',
                            'description' => 'Refund €' . $data['amount'] . ' — ' . $data['reason'] . '. ' . ($data['notes'] ?? ''),
                            'created_by'  => auth()->user()?->email ?? 'admin',
                            'status'      => 'open',
                        ]);
                        activity()->performedOn($record)
                            ->withProperties(['refund_amount' => $data['amount'], 'reason' => $data['reason']])
                            ->log('Refund requested');
                        Notification::make()
                            ->title('Refund request logged — €' . $data['amount'])
                            ->success()
                            ->send();
                    }),

                Action::make('add_note')
                    ->label('Add Note')
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->color('info')
                    ->form([
                        Forms\Components\RichEditor::make('note')
                            ->toolbarButtons(['bold', 'italic', 'bulletList'])
                            ->required(),
                    ])
                    ->action(function (Order $record, array $data) {
                        $header   = '<hr><p><strong>' . now()->format('d M Y H:i') . ' — ' . (auth()->user()?->name ?? 'Admin') . '</strong></p>';
                        $record->update(['internal_notes' => ($record->internal_notes ?? '') . $header . $data['note']]);
                        Notification::make()->title('Note added')->success()->send();
                    }),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    \pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
            EscalationsRelationManager::class,
            StatusHistoryRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view'   => Pages\ViewOrder::route('/{record}'),
            'edit'   => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return [
            'Customer' => $record->customer?->name,
            'Total'    => '€' . number_format($record->total_amount, 2),
            'Status'   => $record->status->label(),
        ];
    }
}

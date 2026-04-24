<?php

namespace App\Filament\Resources\OrderEscalationResource\Pages;

use App\Filament\Resources\OrderEscalationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOrderEscalation extends CreateRecord
{
    protected static string $resource = OrderEscalationResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->user()?->email ?? 'admin';
        return $data;
    }
}

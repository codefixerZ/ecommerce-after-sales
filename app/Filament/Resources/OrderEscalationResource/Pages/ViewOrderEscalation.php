<?php

namespace App\Filament\Resources\OrderEscalationResource\Pages;

use App\Filament\Resources\OrderEscalationResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewOrderEscalation extends ViewRecord
{
    protected static string $resource = OrderEscalationResource::class;

    protected function getHeaderActions(): array
    {
        return [EditAction::make()];
    }
}

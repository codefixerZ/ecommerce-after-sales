<?php

namespace App\Filament\Resources\OrderEscalationResource\Pages;

use App\Filament\Resources\OrderEscalationResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditOrderEscalation extends EditRecord
{
    protected static string $resource = OrderEscalationResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}

<?php

namespace App\Filament\Resources\OrderEscalationResource\Pages;

use App\Filament\Resources\OrderEscalationResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListOrderEscalations extends ListRecords
{
    protected static string $resource = OrderEscalationResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}

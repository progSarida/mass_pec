<?php

namespace App\Filament\User\Resources\ShipmentErrorResource\Pages;

use App\Filament\User\Resources\ShipmentErrorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Support\LocksRecordWhileEditing;

class EditShipmentError extends EditRecord
{
    // blocca il record mentre è in modifica [Ticket 333]
    use LocksRecordWhileEditing;

    protected static string $resource = ShipmentErrorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}

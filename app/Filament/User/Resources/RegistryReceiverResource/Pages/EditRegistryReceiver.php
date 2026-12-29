<?php

namespace App\Filament\User\Resources\RegistryReceiverResource\Pages;

use App\Filament\User\Resources\RegistryReceiverResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Support\LocksRecordWhileEditing;

class EditRegistryReceiver extends EditRecord
{
    // blocca il record mentre è in modifica [Ticket 333]
    use LocksRecordWhileEditing;

    protected static string $resource = RegistryReceiverResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}

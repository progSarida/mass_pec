<?php

namespace App\Filament\User\Resources\EmailReceiveResource\Pages;

use App\Filament\User\Resources\EmailReceiveResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Support\LocksRecordWhileEditing;

class EditEmailReceive extends EditRecord
{
    // blocca il record mentre è in modifica [Ticket 333]
    use LocksRecordWhileEditing;

    protected static string $resource = EmailReceiveResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}

<?php

namespace App\Filament\User\Resources\ArchivedEmailResource\Pages;

use App\Filament\User\Resources\ArchivedEmailResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Support\LocksRecordWhileEditing;

class EditArchivedEmail extends EditRecord
{
    // blocca il record mentre è in modifica [Ticket 333]
    use LocksRecordWhileEditing;

    protected static string $resource = ArchivedEmailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            // Actions\DeleteAction::make(),
        ];
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }
}

<?php

namespace App\Filament\User\Resources\SendEmailResource\Pages;

use App\Filament\User\Resources\SendEmailResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use App\Filament\Support\SavesFilteredNavigation;

class ListSendEmails extends ListRecords
{
    // salva gli ID filtrati per lo scorrimento dalle pagine di dettaglio [Ticket 182, 184]
    use SavesFilteredNavigation;

    protected static string $resource = SendEmailResource::class;

    public function getTitle(): string
    {
        return "Email in uscita";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    public function getMaxContentWidth(): MaxWidth|string|null                                  // allarga la tabella a tutta pagina
    {
        return MaxWidth::Full;
    }
}

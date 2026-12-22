<?php

namespace App\Filament\User\Resources\InMailResource\Pages;

use App\Filament\User\Resources\InMailResource;
use App\Jobs\DownloadInMailsWithReceiptsJob;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Support\Facades\Auth;
use App\Filament\Support\SavesFilteredNavigation;

class ListInMails extends ListRecords
{
    // salva gli ID filtrati per lo scorrimento dalle pagine di dettaglio [Ticket 182, 184]
    use SavesFilteredNavigation;

    protected static string $resource = InMailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('download_with_receipts')
                ->label('Scarico email e ricevute')
                ->icon('fluentui-mail-arrow-down-20')
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading('Scarica email e ricevute')
                ->modalDescription('Verranno scaricate tutte le mail degli account previsti e processate le ricevute PEC in background; puoi continuare a lavorare, verrai avvisato con una notifica al termine')
                ->modalSubmitActionLabel('Scarica')
                ->action(function () {
                    try {
                        session(['in_mails' => false]);

                        // Dispatch job combinato in background
                        // DownloadInMailsJob::dispatch(Auth::id());
                        DownloadInMailsWithReceiptsJob::dispatch(Auth::id());

                        Notification::make()
                            ->title('Download avviato')
                            ->body('Il download di email e ricevute è stato avviato in background. Riceverai una notifica al termine.')
                            ->success()
                            ->send();

                        sleep(20);

                        session(['in_mails' => true]);

                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Errore avvio download')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function getMaxContentWidth(): MaxWidth|string|null
    {
        return MaxWidth::Full;
    }
}

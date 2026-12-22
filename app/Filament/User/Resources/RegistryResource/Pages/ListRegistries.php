<?php

namespace App\Filament\User\Resources\RegistryResource\Pages;

use App\Enums\PecStatus;
use App\Filament\Exports\RegistryExporter;
use App\Filament\User\Resources\RegistryResource;
use App\Models\RegistryReceiver;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Actions\ExportAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use App\Filament\Support\SavesFilteredNavigation;

class ListRegistries extends ListRecords
{
    // salva gli ID filtrati per lo scorrimento dalle pagine di dettaglio [Ticket 182, 184]
    use SavesFilteredNavigation;

    protected static string $resource = RegistryResource::class;

    /**
     * Iniezione stile (non utilizzata)
     */
    public function mount(): void
    {
        parent::mount();

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): string => <<<HTML
                <style>
                    .tippy-box[data-theme~='linked-tooltip'] {
                        background-color: rgb(255 255 255);
                        color: rgb(15 23 42);
                        border-radius: 0.375rem;
                        /* font-size: 0.75rem; */
                        line-height: 1rem;
                        padding: 0.25rem 0.5rem;
                    }
                    .tippy-box[data-theme~='linked-tooltip'] .tippy-arrow {
                        color: rgb(255 255 255);
                    }
                </style>
            HTML,
            scopes: static::class,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
            Actions\Action::make('print')
                ->icon('heroicon-o-printer')
                ->label('Stampa')
                ->tooltip('Stampa elenco voci')
                ->color('print')
                ->action(function ($livewire) {
                    ini_set('memory_limit', '512M');
                    $records = $livewire->getFilteredTableQuery()
                                ->with(['registryReceivers.recipient', 'sender', 'scopeType'])
                                ->orderBy('created_at', 'asc')
                                ->get();
                    $filters = $livewire->tableFilters ?? [];
                    $search = $livewire->tableSearch ?? null;

                    if(count($records) === 0){
                        Notification::make()
                            ->title('Nessun elemento da stampare')
                            ->warning()
                            ->send();
                        return false;
                    }

                    Notification::make()
                        ->title('Stampa avviata')
                        ->success()
                        ->send();

                    return response()
                        ->streamDownload(function () use ($records, $search, $filters) {
                            echo Pdf::loadHTML(
                                Blade::render('print.registries', [
                                    'registries' => $records,
                                    'search' => $search,
                                    'filters' => $filters,
                                ])
                            )
                                ->setPaper('A4', 'landscape')
                                // ->stream();   // stream() restituiva la risposta HTTP intera: le intestazioni finivano nel file prima di %PDF
                                ->output();
                        }, "Registro protocollo.pdf");
                }),
                
            ExportAction::make('esporta')
                ->icon('heroicon-s-table-cells')
                ->label('Esporta')
                ->tooltip('Esporta protocollo')
                ->modalWidth(MaxWidth::FitContent)
                ->color('export')
                ->exporter(RegistryExporter::class)
                ->form(fn (ExportAction $action): array => [
                    \Filament\Forms\Components\Fieldset::make(__('filament-actions::export.modal.form.columns.label'))
                        ->columns(3)
                        ->inlineLabel()
                        ->schema(function () use ($action): array {
                            return array_map(
                                fn (\Filament\Actions\Exports\ExportColumn $column): \Filament\Forms\Components\Split => \Filament\Forms\Components\Split::make([
                                    \Filament\Forms\Components\Checkbox::make('isEnabled')
                                        ->label(__('filament-actions::export.modal.form.columns.form.is_enabled.label', ['column' => $column->getName()]))
                                        ->hiddenLabel()
                                        ->default($column->isEnabledByDefault())
                                        ->live()
                                        ->grow(false),
                                    \Filament\Forms\Components\TextInput::make('label')
                                        ->label(__('filament-actions::export.modal.form.columns.form.label.label', ['column' => $column->getName()]))
                                        ->hiddenLabel()
                                        ->default($column->getLabel())
                                        ->placeholder($column->getLabel())
                                        ->disabled(fn (\Filament\Forms\Get $get): bool => ! $get('isEnabled'))
                                        ->required(fn (\Filament\Forms\Get $get): bool => (bool) $get('isEnabled')),
                                ])
                                    ->verticallyAlignCenter()
                                    ->statePath($column->getName()),
                                $action->getExporter()::getColumns(),
                            );
                        })
                        ->statePath('columnMap'),
                    ...$action->getExporter()::getOptionsFormComponents(),
                ]),

            Actions\Action::make('send')
                ->label('Invia Email')
                ->icon('hugeicons-mail-send-01')
                ->color('success')
                ->visible(function() {
                    // se ci sono Registry che hanno almeno un registryReceiver con message_id null
                    $receivers = RegistryReceiver::whereHas('registry', function($q){
                                        $q->whereNotNull('send_date');
                                    })
                                    ->whereNull('message_id')
                                    ->where('pec_status', PecStatus::WAITING)
                                    ->select('registry_receivers.id')
                                    ->get();

                    return count($receivers) > 0;
                })
                ->requiresConfirmation()
                ->modalHeading('Conferma invio email')
                ->modalDescription(function () {
                    return "Le email in sospeso verranno inviate.";
                })
                ->modalSubmitActionLabel('Sì, invia')
                ->modalCancelActionLabel('Annulla')
                ->action(function () {
                    try {
                        $receivers = RegistryReceiver::whereHas('registry', function($q){
                                            $q->whereNotNull('send_date');
                                        })
                                        ->whereNull('message_id')
                                        ->where('pec_status', PecStatus::WAITING)
                                        ->select('registry_receivers.id', 'registry_receivers.registry_id', 'registry_receivers.address')
                                        ->get();
                        $count = count($receivers);

                        foreach($receivers as $receiver){
                            \App\Jobs\SendRegistryEmailJob::dispatch(
                                userId: Auth::user()->id,
                                registryId: $receiver->registry_id,
                                recipientEmail: $receiver->address,
                                registryReceiverId: $receiver->id,
                            );
                        }

                        Notification::make()
                            ->title('Invio avviato')
                            ->body("Le email in sospeso {$count} verranno inviate in background.")
                            ->success()
                            ->duration(5000)
                            ->send();

                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Errore avvio invio')
                            ->body('Impossibile avviare l\'invio: ' . $e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    public function getMaxContentWidth(): MaxWidth|string|null                                  // allarga la tabella a tutta pagina
    {
        return MaxWidth::Full;
    }
}

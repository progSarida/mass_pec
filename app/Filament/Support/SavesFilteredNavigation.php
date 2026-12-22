<?php

namespace App\Filament\Support;

use Throwable;

/**
 * Per le pagine elenco (ListRecords): a ogni aggiornamento della tabella salva in sessione gli ID
 * delle righe filtrate e ordinate, usati dalle pagine di dettaglio per lo scorrimento filtrato
 * [Ticket 182, 184]. Vedi FilteredNavigation.
 */
trait SavesFilteredNavigation
{
    /**
     * Hook Livewire eseguito prima di ogni render della pagina elenco
     */
    public function renderingSavesFilteredNavigation(): void
    {
        $resource = static::getResource();

        try {
            $baseQuery = $this->getTable()->getQuery();
            $keyName = $baseQuery->getModel()->getQualifiedKeyName();

            // stessa query della tabella: filtri applicati, ricerca e ordinamento
            $ids = $this->getFilteredSortedTableQuery()->pluck($keyName)->all();

            // nessun filtro o ricerca che escluda righe: lo scorrimento resta su tutti i record
            if (count($ids) >= $baseQuery->count()) {
                FilteredNavigation::forget($resource);

                return;
            }

            FilteredNavigation::store($resource, $ids);
        } catch (Throwable $e) {
            // un errore nel salvataggio non deve bloccare l'elenco: lo scorrimento torna su tutti i record
            report($e);
            FilteredNavigation::forget($resource);
        }
    }
}

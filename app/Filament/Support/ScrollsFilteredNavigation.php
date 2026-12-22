<?php

namespace App\Filament\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Per le pagine di dettaglio (EditRecord / ViewRecord): i pulsanti prec./succ. scorrono solo i
 * record dell'elenco filtrato salvato dalla pagina elenco, e il sottotitolo mostra la posizione
 * nell'elenco [Ticket 182, 184]. Vedi FilteredNavigation.
 */
trait ScrollsFilteredNavigation
{
    /**
     * Query di partenza per cercare il record precedente/successivo
     */
    protected function filteredNavigationQuery(): Builder
    {
        $resource = static::getResource();

        return FilteredNavigation::restrict($resource::getModel()::query(), $resource, $this->getRecord()->getKey());
    }

    public function getSubheading(): string | Htmlable | null
    {
        return FilteredNavigation::label(static::getResource(), $this->getRecord()->getKey());
    }
}

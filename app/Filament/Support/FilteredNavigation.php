<?php

namespace App\Filament\Support;

use Illuminate\Database\Eloquent\Builder;

/**
 * Scorrimento filtrato dei record dalle pagine di dettaglio [Ticket 182, 184].
 *
 * Quando nell'elenco sono attivi filtri o ricerca, la pagina elenco salva in sessione gli ID
 * delle righe filtrate, nell'ordine della tabella (trait SavesFilteredNavigation). Le pagine di
 * dettaglio limitano i pulsanti prec./succ. a quegli ID (trait ScrollsFilteredNavigation).
 *
 * L'elenco salvato resta quello del momento in cui si è lasciata la tabella: un record che nel
 * frattempo esce dal filtro (es. fattura validata con il filtro "Da validare") resta nell'elenco,
 * così lo scorrimento prosegue dalla sua posizione. Si rinnova al ritorno nella tabella.
 */
class FilteredNavigation
{
    /**
     * Chiave di sessione dell'elenco salvato: una per risorsa, condivisa da elenco e dettaglio
     */
    public static function sessionKey(string $resource): string
    {
        return 'filtered_navigation.' . md5($resource);
    }

    /**
     * Salva gli ID filtrati e ordinati dell'elenco della risorsa
     */
    public static function store(string $resource, array $ids): void
    {
        session()->put(static::sessionKey($resource), array_values(array_map('intval', $ids)));
    }

    /**
     * Elimina l'elenco salvato: senza filtri lo scorrimento torna su tutti i record
     */
    public static function forget(string $resource): void
    {
        session()->forget(static::sessionKey($resource));
    }

    /**
     * ID dell'elenco salvato, solo se contiene il record corrente. Un record aperto da un altro
     * punto (scheda cliente/fornitore, collegamento da un pagamento...) e quindi non presente
     * nell'elenco scorre su tutti i record, come prima.
     */
    public static function ids(string $resource, int | string $recordId): ?array
    {
        $ids = session()->get(static::sessionKey($resource));

        if (!is_array($ids) || !in_array((int) $recordId, $ids, true)) {
            return null;
        }

        return $ids;
    }

    /**
     * Limita la query di scorrimento ai record dell'elenco filtrato, se presente
     */
    public static function restrict(Builder $query, string $resource, int | string $recordId): Builder
    {
        $ids = static::ids($resource, $recordId);

        if ($ids !== null) {
            $query->whereIn($query->getModel()->getQualifiedKeyName(), $ids);
        }

        return $query;
    }

    /**
     * Etichetta con la posizione del record nell'elenco filtrato, es. "Elenco filtrato: 3 di 25"
     */
    public static function label(string $resource, int | string $recordId): ?string
    {
        $ids = static::ids($resource, $recordId);

        if ($ids === null) {
            return null;
        }

        $position = array_search((int) $recordId, $ids, true) + 1;

        return 'Elenco filtrato: ' . $position . ' di ' . count($ids);
    }
}

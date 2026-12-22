<?php

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/**
 * Etichetta delle colonne con ricerca veloce: lente heroicon grigia (la stessa del campo "Cerca")
 * seguita dal testo, al posto dell'emoji della lente che il sistema operativo disegna a colori [Ticket 308]
 */
class SearchLabel
{
    public static function make(string $label): HtmlString
    {
        $icon = svg('heroicon-m-magnifying-glass', 'text-gray-400 dark:text-gray-500', [
            'style' => 'width: 1rem; height: 1rem; flex-shrink: 0;',
        ])->toHtml();

        return new HtmlString(
            '<span style="display: inline-flex; align-items: center; gap: 0.25rem;">' . $icon . e($label) . '</span>'
        );
    }
}

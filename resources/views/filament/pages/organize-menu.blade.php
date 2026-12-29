{{--
    Organizza menù [Ticket 301]: l'albero del plugin filament-tree (come nella sua pagina standard, pages/tree)
    con a lato le pagine non collocate e una breve guida.
--}}
@php
    $unplaced = $this->getUnplacedItems();
@endphp

<x-filament::page class="filament-tree-page">
    <style>
        /* Icona e nome staccati dalla maniglia di trascinamento: il plugin rientra solo le righe senza icona */
        .filament-tree-page .filament-tree-row .dd-content { margin-inline-start: 0.75rem; gap: 0.5rem; align-items: center; }
        /* Lo spostamento si salva da solo al rilascio (script in fondo): il pulsante Salva del plugin non serve */
        .filament-tree-page [data-action="save"] { display: none; }
    </style>

    <x-filament::grid :default="1" :lg="3" class="gap-6">
        <x-filament::grid.column :default="1" :lg="2">
            {{ $this->tree }}
        </x-filament::grid.column>

        <x-filament::grid.column :default="1" :lg="1">
            <div class="flex flex-col gap-6">
                <x-filament::section>
                    <x-slot name="heading">
                        Pagine non collocate
                    </x-slot>

                    @if (count($unplaced))
                        <x-slot name="headerEnd">
                            <x-filament::badge color="warning">
                                {{ count($unplaced) }}
                            </x-filament::badge>
                        </x-slot>

                        <ul class="flex flex-col gap-y-2 text-sm">
                            @foreach ($unplaced as $class => $label)
                                <li class="flex items-center gap-x-2">
                                    <x-filament::icon
                                        :icon="\App\Services\MenuTree::itemIcon($class) ?? 'heroicon-o-document'"
                                        class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                    />
                                    <span @class(['italic' => str($label)->lower()->contains('archiviat')])>{{ $label }}</span>   {{-- archiviati/e in corsivo --}}
                                </li>
                            @endforeach
                        </ul>

                        <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                            Si inseriscono con <strong>Aggiungi</strong> › Pagina. Finché non sono collocate, chi può vederle le trova in fondo al loro gruppo di sempre
                            (tranne le pagine che Filament mostra solo sotto un'altra pagina, come quelle dell'Archivio).
                        </p>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            Tutte le pagine del pannello sono nel menù.
                        </p>
                    @endif
                </x-filament::section>

                <x-filament::section>
                    <x-slot name="heading">
                        Come funziona
                    </x-slot>

                    <ul class="flex flex-col gap-y-3 text-sm text-gray-600 dark:text-gray-300">
                        <li><strong>Spostare</strong>: trascina le righe dalla maniglia a sinistra, anche dentro un'altra cartella: lo spostamento si salva appena rilasci la riga.</li>
                        <li><strong>Cartelle</strong>: si creano con <strong>Aggiungi</strong>, si rinominano con la matita. Eliminando una cartella le sue pagine tornano tra le non collocate.</li>
                        <li><strong>Pagine</strong>: con la matita si cambiano pagina, nome e icona nel menù (vuoti: quelli della pagina) e cartella. I permessi restano quelli della pagina: ogni utente vede solo le pagine a cui ha accesso e le cartelle rimaste vuote non compaiono.</li>
                        <li>Le modifiche valgono per tutti gli utenti dalla pagina successiva che aprono.</li>
                    </ul>
                </x-filament::section>
            </div>
        </x-filament::grid.column>
    </x-filament::grid>

    <script>
        // Salvataggio automatico dello spostamento: al rilascio di una riga, se l'albero è cambiato, si chiama
        // il save() del componente Alpine del plugin, lo stesso del pulsante Salva (che qui è nascosto).
        // L'evento 'change' della libreria è di jQuery e non arriva agli ascoltatori normali: si confronta
        // la forma dell'albero (id:genitore in ordine) tra pressione e rilascio.
        (function () {
            if (window.menuTreeAutosave) {
                return
            }
            window.menuTreeAutosave = true

            const shape = (tree) => Array.from(tree.querySelectorAll('li.dd-item'))
                .map((li) => li.dataset.id + ':' + (li.parentElement.closest('li.dd-item')?.dataset.id ?? ''))
                .join(',')

            let tree = null
            let before = null

            const start = (event) => {
                tree = event.target.closest?.('.filament-tree.dd') ?? null
                before = tree ? shape(tree) : null
            }

            const stop = () => {
                if (! tree) {
                    return
                }

                const current = tree
                const was = before
                tree = null

                setTimeout(() => {                                                                          // dopo che la libreria ha posato la riga
                    const component = current.closest('[x-data^="treeNestableComponent"]')

                    if (component && shape(current) !== was) {
                        Alpine.$data(component).save()
                    }
                }, 0)
            }

            window.addEventListener('mousedown', start, true)
            window.addEventListener('touchstart', start, true)
            window.addEventListener('mouseup', stop, true)
            window.addEventListener('touchend', stop, true)
        })()
    </script>
</x-filament::page>

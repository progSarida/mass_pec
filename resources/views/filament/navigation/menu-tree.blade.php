{{--
    Menù ad albero della barra laterale [Ticket 301], mostrato dal render hook SIDEBAR_NAV_END dei pannelli
    al posto dell'elenco dei gruppi di Filament (il pannello ha una navigazione vuota, vedi i PanelProvider).
    La struttura viene da menu_nodes (App\Services\MenuTree), le voci sono quelle di Filament.
    Le cartelle di primo livello hanno l'aspetto dei gruppi di Filament; quelle annidate sono righe con l'icona
    della cartella. Lo stato aperto/chiuso si salva come per i gruppi di Filament ($store.sidebar, localStorage).
--}}
@php
    $tree = \App\Services\MenuTree::build();
    $rootItems = [];                                                                                        // pagine di primo livello consecutive, mostrate in un gruppo senza titolo come fa Filament
@endphp

<style>
    .fi-sidebar-nav-groups:not(.menu-tree) { display: none; }
    .menu-tree-items { margin-inline-start: 0.75rem; }                                                    /* foglie e sottocartelle rientrate rispetto al titolo della cartella */
    .menu-tree-folder-items { margin-inline-start: 1.25rem; padding-inline-start: 0.5rem; border-inline-start: 1px solid rgb(229 231 235); }
    .dark .menu-tree-folder-items { border-color: rgb(255 255 255 / 0.1); }
    .menu-tree-folder > button { width: 100%; text-align: start; }
</style>

<ul class="fi-sidebar-nav-groups menu-tree -mx-2 flex flex-col gap-y-7">
    @foreach ($tree as $node)
        @if ($node['type'] === \App\Enums\MenuNodeType::ITEM->value)
            @php $rootItems[] = $node; @endphp

            @if ($loop->last || $tree[$loop->index + 1]['type'] !== \App\Enums\MenuNodeType::ITEM->value)
                <li class="fi-sidebar-group flex flex-col gap-y-1">
                    <ul class="fi-sidebar-group-items flex flex-col gap-y-1">
                        @include('filament.navigation.menu-tree-nodes', ['nodes' => $rootItems, 'grouped' => false])
                    </ul>
                </li>
                @php $rootItems = []; @endphp
            @endif
        @else
            <li
                x-data="{ label: @js($node['key']) }"
                data-group-label="{{ $node['key'] }}"
                @if ($node['active'])
                    x-init="$store.sidebar.groupIsCollapsed(label) && $store.sidebar.toggleCollapsedGroup(label)"
                @endif
                @class([
                    'fi-sidebar-group flex flex-col gap-y-1',
                    'fi-active' => $node['active'],
                ])
            >
                <div
                    x-on:click="$store.sidebar.toggleCollapsedGroup(label)"
                    class="fi-sidebar-group-button flex cursor-pointer items-center gap-x-3 px-2 py-2"
                >
                    <span class="fi-sidebar-group-label flex-1 text-sm font-medium leading-6 text-gray-500 dark:text-gray-400">
                        {{ $node['label'] }}
                    </span>

                    <x-filament::icon-button
                        color="gray"
                        icon="heroicon-m-chevron-up"
                        :label="$node['label']"
                        x-bind:aria-expanded="! $store.sidebar.groupIsCollapsed(label)"
                        x-on:click.stop="$store.sidebar.toggleCollapsedGroup(label)"
                        class="fi-sidebar-group-collapse-button"
                        x-bind:class="{ '-rotate-180': $store.sidebar.groupIsCollapsed(label) }"
                    />
                </div>

                <ul
                    x-show="! $store.sidebar.groupIsCollapsed(label)"
                    x-collapse.duration.200ms
                    class="fi-sidebar-group-items menu-tree-items flex flex-col gap-y-1"
                >
                    @include('filament.navigation.menu-tree-nodes', ['nodes' => $node['children'], 'grouped' => true])
                </ul>
            </li>
        @endif
    @endforeach
</ul>

<script>
    // Come per i gruppi di Filament: chiude subito le cartelle chiuse dall'utente, prima che Alpine sia pronto
    (function () {
        const collapsedGroups = JSON.parse(localStorage.getItem('collapsedGroups')) ?? []

        document.querySelectorAll('.menu-tree [data-group-label]').forEach((folder) => {
            if (! collapsedGroups.includes(folder.dataset.groupLabel) || folder.classList.contains('fi-active')) {
                return
            }

            const items = folder.querySelector(':scope > ul')

            if (items) {
                items.style.display = 'none'
            }
        })
    })()
</script>

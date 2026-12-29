{{--
    Nodi di una cartella del menù ad albero [Ticket 301], ricorsivo: una cartella annidata include di nuovo questo file.
    Le pagine usano il componente di Filament (sidebar.item), quindi icona, evidenziazione, badge e comportamento
    restano quelli di sempre.
--}}
@foreach ($nodes as $node)
    @if ($node['type'] === \App\Enums\MenuNodeType::FOLDER->value)
        <li
            x-data="{ label: @js($node['key']) }"
            data-group-label="{{ $node['key'] }}"
            @if ($node['active'])
                x-init="$store.sidebar.groupIsCollapsed(label) && $store.sidebar.toggleCollapsedGroup(label)"
            @endif
            @class([
                'fi-sidebar-item menu-tree-folder flex flex-col gap-y-1',
                'fi-active' => $node['active'],
            ])
        >
            <button
                type="button"
                x-on:click="$store.sidebar.toggleCollapsedGroup(label)"
                x-bind:aria-expanded="! $store.sidebar.groupIsCollapsed(label)"
                class="fi-sidebar-item-button relative flex w-full items-center justify-center gap-x-3 rounded-lg px-2 py-2 outline-none transition duration-75 hover:bg-gray-100 focus-visible:bg-gray-100 dark:hover:bg-white/5 dark:focus-visible:bg-white/5"
            >
                <x-filament::icon
                    :icon="$node['active'] ? 'heroicon-s-folder-open' : 'heroicon-o-folder'"
                    @class([
                        'fi-sidebar-item-icon h-6 w-6',
                        'text-gray-400 dark:text-gray-500' => ! $node['active'],
                        'text-primary-600 dark:text-primary-400' => $node['active'],
                    ])
                />

                <span class="fi-sidebar-item-label flex-1 truncate text-start text-sm font-medium text-gray-700 dark:text-gray-200">
                    {{ $node['label'] }}
                </span>

                <x-filament::icon
                    icon="heroicon-m-chevron-up"
                    class="h-5 w-5 text-gray-400 transition duration-75 dark:text-gray-500"
                    x-bind:class="{ '-rotate-180': $store.sidebar.groupIsCollapsed(label) }"
                />
            </button>

            <ul
                x-show="! $store.sidebar.groupIsCollapsed(label)"
                x-collapse.duration.200ms
                class="menu-tree-folder-items flex flex-col gap-y-1"
            >
                @include('filament.navigation.menu-tree-nodes', ['nodes' => $node['children'], 'grouped' => true])
            </ul>
        </li>
    @else
        @php
            /** @var \Filament\Navigation\NavigationItem $item */
            $item = $node['navigationItem'];
        @endphp

        <x-filament-panels::sidebar.item
            :active="$item->isActive()"
            :active-child-items="$item->isChildItemsActive()"
            :active-icon="$item->getActiveIcon()"
            :badge="$item->getBadge()"
            :badge-color="$item->getBadgeColor()"
            :badge-tooltip="$item->getBadgeTooltip()"
            :child-items="$item->getChildItems()"
            :first="$loop->first"
            :grouped="$grouped"
            :icon="$item->getIcon()"
            :last="$loop->last"
            :should-open-url-in-new-tab="$item->shouldOpenUrlInNewTab()"
            :url="$item->getUrl()"
        >
            {{ $item->getLabel() }}
        </x-filament-panels::sidebar.item>
    @endif
@endforeach

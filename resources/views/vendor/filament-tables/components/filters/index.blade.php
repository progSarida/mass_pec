{{--
    Sostituisce la vista dei filtri di Filament (vendor/filament/tables/resources/views/components/filters/index.blade.php, v3.3).
    Ticket 267:
    - il pulsante "Applica filtri" è nell'intestazione accanto a "Reimposta" (prima era in fondo, dopo tutti i campi),
      così è visibile senza scorrere anche quando i filtri sono tanti;
    - al clic su "Applica filtri" il pannello a tendina dei filtri si chiude (se i filtri non sono in un menu a tendina non succede nulla).
    Se Filament viene aggiornato, confrontare con la vista originale.
--}}
@props([
    'applyAction',
    'form',
])

<div {{ $attributes->class(['fi-ta-filters grid gap-y-4']) }}>
    <div class="flex items-center justify-between gap-x-4">
        <h4
            class="text-base font-semibold leading-6 text-gray-950 dark:text-white"
        >
            {{ __('filament-tables::table.filters.heading') }}
        </h4>

        <div class="flex items-center gap-x-4">
            <div>
                <x-filament::link
                    :attributes="
                        \Filament\Support\prepare_inherited_attributes(
                            new \Illuminate\View\ComponentAttributeBag([
                                'color' => 'danger',
                                'tag' => 'button',
                                'wire:click' => 'resetTableFiltersForm',
                                'wire:loading.remove.delay.' . config('filament.livewire_loading_delay', 'default') => '',
                                'wire:target' => 'resetTableFiltersForm',
                            ])
                        )
                    "
                >
                    {{ __('filament-tables::table.filters.actions.reset.label') }}
                </x-filament::link>

                <x-filament::loading-indicator
                    :attributes="
                        \Filament\Support\prepare_inherited_attributes(
                            new \Illuminate\View\ComponentAttributeBag([
                                'wire:loading.delay.' . config('filament.livewire_loading_delay', 'default') => '',
                                'wire:target' => 'tableFilters,applyTableFilters,resetTableFiltersForm',
                            ])
                        )->class(['h-5 w-5 text-gray-400 dark:text-gray-500'])
                    "
                />
            </div>

            @if ($applyAction->isVisible())
                {{-- chiude il pannello a tendina che contiene i filtri; fuori da un menu a tendina closest() non trova nulla --}}
                <div x-on:click="$el.closest('.fi-dropdown-panel')?.close()">
                    {{ $applyAction }}
                </div>
            @endif
        </div>
    </div>

    {{ $form }}
</div>

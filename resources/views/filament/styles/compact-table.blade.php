<style>
    /*
        Tabelle compatte in tutte le pagine del pannello utente (protocollo, PEC massiva, email) [Ticket 271, stile copiato da invoice]: caratteri più piccoli e
        spaziature ridotte, perché le liste con molte colonne stiano nello schermo senza scrollbar orizzontale.
        Vale anche per il pannello dei filtri, che deve avere le stesse dimensioni della tabella.
        Le tabelle di Filament non accettano una classe propria, quindi lo stile parte dalla classe che
        Filament mette sul body del pannello (fi-panel-user). Caricato da UserPanelProvider; il pannello admin non cambia.
        Valori di Filament: testo 0.875rem, celle 0.75rem x 1rem, intestazioni 0.75rem x 0.875rem.
    */

    /* intestazioni di colonna */
    .fi-panel-user .fi-ta-header-cell {
        padding: 0.375rem 0.25rem;
    }

    .fi-panel-user .fi-ta-header-cell-label {
        font-size: 0.6875rem;
        line-height: 0.875rem;
    }

    .fi-panel-user .fi-ta-header-cell-sort-icon {
        width: 0.875rem;
        height: 0.875rem;
    }

    /* lente della ricerca veloce nelle intestazioni (SearchLabel ha la dimensione nello stile in linea) */
    .fi-panel-user .fi-ta-header-cell-label svg {
        width: 0.75rem !important;
        height: 0.75rem !important;
    }

    /* celle: testo, icone, colonne editabili, azioni e caselle di selezione */
    .fi-panel-user .fi-ta-text:not(.fi-ta-text-summary),
    .fi-panel-user .fi-ta-icon,
    .fi-panel-user .fi-ta-color,
    .fi-panel-user .fi-ta-text-input,
    .fi-panel-user .fi-ta-actions-cell > div,
    .fi-panel-user .fi-ta-selection-cell > div {
        padding: 0.375rem 0.25rem;
    }

    .fi-panel-user .fi-ta-text-item-label {
        font-size: 0.6875rem;
        line-height: 0.875rem;
    }

    .fi-panel-user .fi-ta-actions {
        gap: 0.25rem;
    }

    .fi-panel-user .fi-ta-actions .fi-link,
    .fi-panel-user .fi-ta-actions .fi-btn {
        font-size: 0.6875rem;
    }

    /*
        Pannello dei filtri delle tabelle: stesse dimensioni delle celle. Etichette, campi, select (anche
        quelle con ricerca), date, caselle e pulsanti hanno ciascuno la propria classe di dimensione
        di Filament, quindi il carattere va ridotto su tutti gli elementi del pannello.
    */
    /* valori della prima versione della tabella compatta (testo 0.75rem), più leggibili nei campi */
    .fi-panel-user .fi-ta-filters {
        row-gap: 0.75rem;
    }

    .fi-panel-user .fi-ta-filters-dropdown .fi-ta-filters {
        padding: 1rem;
    }

    .fi-panel-user .fi-ta-filters *:not(svg):not(path) {
        font-size: 0.75rem;
        line-height: 1rem;
    }

    .fi-panel-user .fi-ta-filters .fi-fo-component-ctn {
        gap: 0.75rem;
    }

    .fi-panel-user .fi-ta-filters .fi-fo-field-wrp > div {
        row-gap: 0.375rem;
    }

    .fi-panel-user .fi-ta-filters .fi-input,
    .fi-panel-user .fi-ta-filters .fi-select-input {
        padding-top: 0.375rem;
        padding-bottom: 0.375rem;
        padding-inline-start: 0.5rem;
    }

    .fi-panel-user .fi-ta-filters .choices__inner {
        padding-top: 0.375rem;
        padding-bottom: 0.375rem;
        padding-inline-start: 0.5rem;
    }

    /*
        Barra laterale (menù ad albero e voci di Filament): stesse dimensioni del pannello dei filtri.
        Testo 0.75rem (Filament 0.875rem), righe e distanze tra i gruppi ridotte, icone da 1.5rem a 1.25rem.
    */
    .fi-panel-user .fi-sidebar-nav .fi-sidebar-item-label,
    .fi-panel-user .fi-sidebar-nav .fi-sidebar-group-label {
        font-size: 0.75rem;
        line-height: 1rem;
    }

    .fi-panel-user .fi-sidebar-nav .fi-sidebar-item-button {
        padding: 0.375rem 0.5rem;
        column-gap: 0.5rem;
    }

    .fi-panel-user .fi-sidebar-nav .fi-sidebar-group-button {
        padding-top: 0.25rem;
        padding-bottom: 0.25rem;
    }

    .fi-panel-user .fi-sidebar-nav .fi-sidebar-item-icon {
        width: 1.25rem;
        height: 1.25rem;
    }

    .fi-panel-user .fi-sidebar-nav .fi-sidebar-nav-groups {
        row-gap: 1rem;
    }

    .fi-panel-user .fi-sidebar-nav .fi-sidebar-group,
    .fi-panel-user .fi-sidebar-nav .fi-sidebar-group-items,
    .fi-panel-user .fi-sidebar-nav .menu-tree-folder,
    .fi-panel-user .fi-sidebar-nav .menu-tree-folder-items {
        row-gap: 0.125rem;
    }

    /*
        Pagine delle risorse e finestre modali (moduli e schede di visualizzazione): elementi dei campi a 0.75rem
        come i filtri, titoli delle sezioni da 1rem a 0.875rem, distanze tra i campi da 1.5rem a 0.75rem.
        Restano invariati titolo della pagina, percorso di navigazione, pulsanti delle azioni e i testi a cui
        è stata data apposta una dimensione maggiore (Placeholder con classi text-base, text-lg, text-xl, text-2xl).
    */
    .fi-panel-user .fi-fo-field-wrp-label,
    .fi-panel-user .fi-fo-field-wrp-label *,
    .fi-panel-user .fi-fo-field-wrp-helper-text,
    .fi-panel-user .fi-fo-field-wrp-hint,
    .fi-panel-user .fi-fo-field-wrp-error-message,
    .fi-panel-user .fi-input,
    .fi-panel-user .fi-select-input,
    .fi-panel-user .fi-input-wrp-label,
    .fi-panel-user .fi-fo-textarea textarea,
    .fi-panel-user .fi-fo-date-time-picker-display-text-input,
    .fi-panel-user .fi-fo-checkbox-list-option-label,
    .fi-panel-user .fi-fo-repeater-item-header-label,
    .fi-panel-user .fi-fo-placeholder:not([class*="text-lg"]):not([class*="text-xl"]):not([class*="text-2xl"]):not([class*="text-base"]),
    .fi-panel-user .fi-in-entry-wrp-label,
    .fi-panel-user .fi-in-entry-wrp-label *,
    .fi-panel-user .fi-in-text-item,
    .fi-panel-user .fi-section-header-description,
    .fi-panel-user .fi-fo-fieldset > legend,
    .fi-panel-user .choices__inner,
    .fi-panel-user .choices__item,
    .fi-panel-user .choices__input {
        font-size: 0.75rem;
        line-height: 1rem;
    }

    .fi-panel-user .fi-section-header-heading {
        font-size: 0.875rem;
        line-height: 1.25rem;
    }

    .fi-panel-user .fi-fo-component-ctn {
        gap: 0.75rem;
    }

    .fi-panel-user .fi-fo-field-wrp > div {
        row-gap: 0.375rem;
    }

    .fi-panel-user .fi-input,
    .fi-panel-user .fi-select-input,
    .fi-panel-user .fi-fo-date-time-picker-display-text-input,
    .fi-panel-user .choices__inner {
        padding-top: 0.375rem;
        padding-bottom: 0.375rem;
    }

    /*
        Intestazione delle pagine (liste, visualizzazione, modifica) e pulsanti in fondo ai moduli:
        titolo da 1.875rem a 1.25rem, sottotitolo da 1.125rem a 0.875rem, percorso di navigazione e pulsanti
        a 0.75rem, pulsanti con spazio interno da 0.5rem x 0.75rem a 0.375rem x 0.625rem e icone da 1.25rem a 1rem.
    */
    .fi-panel-user .fi-page > section {
        row-gap: 1rem;
    }

    .fi-panel-user .fi-header-heading {
        font-size: 1.25rem;
        line-height: 1.75rem;
    }

    .fi-panel-user .fi-header-subheading {
        margin-top: 0.25rem;
        font-size: 0.875rem;
        line-height: 1.25rem;
    }

    .fi-panel-user .fi-breadcrumbs-item-label {
        font-size: 0.75rem;
        line-height: 1rem;
    }

    .fi-panel-user .fi-header .fi-btn,
    .fi-panel-user .fi-form-actions .fi-btn {
        padding: 0.375rem 0.625rem;
        font-size: 0.75rem;
        line-height: 1rem;
    }

    .fi-panel-user .fi-header .fi-btn-icon,
    .fi-panel-user .fi-form-actions .fi-btn-icon {
        width: 1rem;
        height: 1rem;
    }

    .fi-panel-user .fi-header .fi-dropdown-list-item-label {
        font-size: 0.75rem;
        line-height: 1rem;
    }

    /* righe dei totali */
    .fi-panel-user .fi-ta-text-summary,
    .fi-panel-user .fi-ta-icon-count-summary,
    .fi-panel-user .fi-ta-range-summary,
    .fi-panel-user .fi-ta-values-summary,
    .fi-panel-user .fi-ta-summary-row-heading,
    .fi-panel-user .fi-ta-summary-header-cell {
        padding: 0.375rem 0.25rem;
        font-size: 0.6875rem;
        line-height: 0.875rem;
    }
</style>

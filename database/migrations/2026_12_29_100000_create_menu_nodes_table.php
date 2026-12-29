<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menù ad albero [Ticket 301]: la struttura della barra laterale dei pannelli è salvata qui
 * e si modifica dalla pagina 'Organizza menù' del pannello admin.
 * Ogni riga è un nodo: una cartella (type = folder, con il suo titolo) o una pagina del gestionale
 * (type = item, con la classe della risorsa o della pagina Filament). Nome, icona, indirizzo e permessi
 * di una pagina restano quelli della sua classe: qui si decide solo dove sta e in che ordine.
 * company_id predispone i menù per azienda (come in invoice; qui il gestore è unico, quindi senza chiave esterna): con NULL è il menù standard del pannello.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('menu_nodes', function (Blueprint $table) {
            $table->id();
            $table->string('panel', 50)->comment('Pannello Filament: user o admin');
            $table->unsignedBigInteger('company_id')->nullable()->comment('Azienda del menù (predisposto, non usato); NULL = menù standard');
            $table->foreignId('parent_id')->nullable()->comment('Cartella che contiene il nodo; NULL = primo livello')
                ->constrained('menu_nodes')->cascadeOnDelete();
            $table->string('type', 10)->comment('folder = cartella, item = pagina');
            $table->string('title')->nullable()->comment('Titolo della cartella');
            $table->string('item')->nullable()->comment('Classe della risorsa o pagina Filament');
            $table->unsignedInteger('order')->default(0)->comment('Posizione tra i nodi della stessa cartella');
            $table->timestamps();

            $table->index(['panel', 'company_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_nodes');
    }
};

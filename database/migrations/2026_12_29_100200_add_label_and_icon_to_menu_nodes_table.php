<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menù ad albero [Ticket 301]: nome e icona di una pagina possono essere cambiati solo per il menù,
 * da 'Organizza menù'. Vuoti = quelli della pagina.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('menu_nodes', function (Blueprint $table) {
            $table->string('label')->nullable()->after('item')->comment('Nome della pagina nel menù; NULL = quello della pagina');
            $table->string('icon')->nullable()->after('label')->comment('Icona della pagina nel menù; NULL = quella della pagina');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_nodes', function (Blueprint $table) {
            $table->dropColumn(['label', 'icon']);
        });
    }
};

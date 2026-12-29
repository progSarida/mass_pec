<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blocco dei record in modifica [Ticket 333]
 *
 * Una riga per ogni record aperto in modifica: finché esiste ed è valida, gli altri utenti
 * possono solo visualizzarlo. Lo stesso utente può aprirlo in più schede.
 * Il blocco scade dopo 2 minuti senza segnale (last_heartbeat_at, inviato ogni 30 secondi)
 * o dopo 5 minuti senza attività di tastiera o mouse (last_activity_at).
 * Gli elementi collegati bloccati dal record principale (es. i destinatari di un
 * protocollo) non hanno una riga propria: il blocco si ricava da quello del record principale.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('record_locks', function (Blueprint $table) {
            $table->id();
            $table->morphs('lockable');                                                     // record bloccato (classe del modello e id)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();                 // utente che ha il record in modifica
            $table->timestamp('locked_at');                                                 // apertura della modifica
            $table->timestamp('last_heartbeat_at')->index();                                // ultimo segnale della pagina
            $table->timestamp('last_activity_at');                                          // ultima attività di tastiera o mouse
            $table->timestamps();

            $table->unique(['lockable_type', 'lockable_id']);                               // un solo blocco per record
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('record_locks');
    }
};

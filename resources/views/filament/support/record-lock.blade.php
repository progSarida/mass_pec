{{-- Blocco del record in modifica [Ticket 333]: segnale periodico, attività di tastiera/mouse, rilascio alla chiusura --}}
<div
    x-data="{
        active: false,
        timers: [],
        events: ['mousemove', 'mousedown', 'keydown', 'wheel', 'touchstart'],
        beat() {
            const active = this.active;
            this.active = false;
            this.$wire.recordLockHeartbeat(active);
        },
        release() {
            const data = new FormData();
            data.append('_token', @js(csrf_token()));
            data.append('type', @js($type));
            data.append('id', @js((string) $id));
            navigator.sendBeacon(@js(route('record-locks.release')), data);
        },
        init() {
            this.mark = () => { this.active = true };
            this.leave = () => this.release();
            this.events.forEach((e) => window.addEventListener(e, this.mark, { passive: true }));
            window.addEventListener('pagehide', this.leave);
            this.timers.push(setTimeout(() => this.beat(), 3000));                  {{-- primo segnale subito: ripristina il blocco se il rilascio della pagina precedente (es. ricarica) è arrivato dopo l'apertura --}}
            this.timers.push(setInterval(() => this.beat(), {{ $interval }}));
        },
        destroy() {
            this.events.forEach((e) => window.removeEventListener(e, this.mark));
            window.removeEventListener('pagehide', this.leave);
            this.timers.forEach((t) => { clearTimeout(t); clearInterval(t) });
        },
    }"
    class="hidden"
></div>

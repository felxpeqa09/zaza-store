<div class="zaza-search" x-data="liveSearch">
    <button class="zaza-icon-button border-0 p-0" type="button" aria-label="Abrir búsqueda"
        aria-haspopup="dialog" aria-controls="navbar-search-dialog" :aria-expanded="isOpen"
        x-ref="trigger" @click="openSearch()">
        <i class="bi bi-search" aria-hidden="true"></i>
    </button>
    <dialog class="zaza-search-panel" id="navbar-search-dialog" aria-label="Buscar productos"
        x-ref="dialog" @click.self="$refs.dialog.close()" @keydown.escape.prevent.stop="$refs.dialog.close()"
        @close="afterClose()">
        <form role="search" method="get" action="{{ route('search') }}" data-search-url="{{ route('search') }}">
            <label class="visually-hidden" for="navbar-search">Buscar productos</label>
            <div class="zaza-search-controls">
                <input class="form-control" type="search" id="navbar-search" name="q" placeholder="Buscar productos…"
                    value="{{ request()->routeIs('search') ? request()->string('q')->trim() : '' }}"
                    maxlength="100" autocomplete="off" x-ref="input" @input="change($event.target.value)" autofocus required>
                <button class="btn btn-light zaza-button" type="submit">Buscar</button>
                <button class="zaza-icon-button zaza-search-close border-0 p-0" type="button" aria-label="Cerrar búsqueda"
                    @click="$refs.dialog.close()">
                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                </button>
            </div>
            <p class="small mt-3 mb-0" role="status" x-show="message" x-text="message" x-cloak></p>
            <ul class="list-unstyled mb-0" x-show="results.length" x-cloak>
                <template x-for="result in results" :key="result.url">
                    <li><a class="zaza-search-result" :href="result.url">
                        <img :src="result.image" alt="" width="40" height="48">
                        <span x-text="result.name"></span>
                        <small x-text="result.price"></small>
                    </a></li>
                </template>
            </ul>
        </form>
    </dialog>
</div>

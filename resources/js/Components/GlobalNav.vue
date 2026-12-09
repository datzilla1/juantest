<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const open = ref(false);
const user = computed(() => page.props.auth?.user ?? null);
const activeTournament = computed(() => page.props.activeTournament ?? null);
const isAdmin = computed(() => user.value?.role === 'admin');
const isStaff = computed(() => ['admin', 'mod'].includes(user.value?.role));
const bracketHref = computed(() => {
    if (!activeTournament.value) return '/';
    if (isAdmin.value) return route('admin.tournaments.show', activeTournament.value.id);
    if (user.value?.role === 'mod') return route('moderation.tournaments.show', activeTournament.value.id);
    return route('tournaments.show', activeTournament.value.id);
});
const bracketPrefix = computed(() => isAdmin.value ? '/admin/torneos' : user.value?.role === 'mod' ? '/moderacion' : '/torneos');

const active = (prefix, exact = false) => exact ? page.url === prefix : page.url === prefix || page.url.startsWith(prefix + '/');
const linkClass = (prefix, exact = false) => ['bracket-nav-link', active(prefix, exact) ? 'active' : ''];
</script>

<template>
    <header class="bracket-nav global-nav">
        <Link :href="user ? route('dashboard') : '/'" class="bracket-brand">
            <img src="/images/juaneirotv-avatar.png" alt="JuaneiroTV" class="brand-avatar">
            <span>JUANEIROTV</span>
        </Link>

        <nav class="hidden items-center gap-7 md:flex" aria-label="Navegación principal">
            <Link :href="user ? route('dashboard') : '/'" :class="linkClass('/inicio')">Inicio</Link>
            <Link v-if="activeTournament" :href="bracketHref" :class="linkClass(bracketPrefix)">Bracket</Link>
            <Link :href="route('tournaments.index')" :class="linkClass('/torneos', true)">Historial</Link>
            <Link :href="route('live')" :class="linkClass('/directo')">Directo</Link>
            <Link :href="route('rules')" :class="linkClass('/reglas')">Reglas</Link>
            <Link v-if="isStaff && activeTournament" :href="isAdmin ? route('admin.tournaments.show', activeTournament.id) : route('moderation.tournaments.show', activeTournament.id)" :class="linkClass(isAdmin ? '/admin/torneos' : '/moderacion')">
                {{ isAdmin ? 'Administración' : 'Moderación' }}
            </Link>
            <Link v-if="isAdmin" :href="route('admin.dashboard')" :class="linkClass('/admin', true)">Torneos</Link>
        </nav>

        <div class="relative flex items-center gap-3">
            <template v-if="user">
                <button type="button" class="user-chip" :aria-expanded="open" aria-haspopup="menu" @click="open = !open">
                    <span class="user-avatar">{{ user.name.slice(0, 2).toUpperCase() }}</span>
                    <span class="hidden sm:block"><b>{{ user.name }}</b><small>{{ user.role }}</small></span>
                    <span class="user-chevron" aria-hidden="true">⌄</span>
                </button>
                <div v-if="open" class="user-menu" role="menu">
                    <Link :href="route('profile.edit')" role="menuitem" @click="open = false">Mi perfil</Link>
                    <Link :href="route('logout')" method="post" as="button" role="menuitem" @click="open = false">Salir</Link>
                </div>
            </template>
            <template v-else>
                <Link :href="route('login')" class="bracket-nav-link">Iniciar sesión</Link>
                <Link :href="route('register')" class="bracket-download">Crear cuenta</Link>
            </template>
            <button type="button" class="mobile-menu-button md:hidden" :aria-expanded="open" aria-label="Abrir menú" @click="open = !open">☰</button>
        </div>

        <div v-if="open" class="global-mobile-menu md:hidden">
            <Link :href="user ? route('dashboard') : '/'" @click="open = false">Inicio</Link>
            <Link v-if="activeTournament" :href="bracketHref" @click="open = false">Bracket</Link>
            <Link :href="route('tournaments.index')" @click="open = false">Historial</Link>
            <Link :href="route('live')" @click="open = false">Directo</Link>
            <Link :href="route('rules')" @click="open = false">Reglas</Link>
            <Link v-if="isAdmin" :href="route('admin.dashboard')" @click="open = false">Torneos</Link>
            <Link v-if="user" :href="route('profile.edit')" @click="open = false">Mi perfil</Link>
            <Link v-if="user" :href="route('logout')" method="post" as="button" @click="open = false">Salir</Link>
        </div>
    </header>
</template>

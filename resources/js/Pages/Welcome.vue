<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { formatDateOnly } from '@/utils/date';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    tournament: Object,
});
</script>

<template>
    <Head :title="tournament?.name || 'JuaneiroTV'" />

    <div class="home-page relative min-h-screen overflow-hidden text-slate-100">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(213,168,61,.12),_transparent_38%),radial-gradient(circle_at_bottom_left,_rgba(34,211,238,.10),_transparent_35%)]"></div>
        <div class="relative z-10 mx-auto flex min-h-screen w-full max-w-7xl flex-col px-5 py-6 sm:px-8">
            <header class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                <Link href="/" class="flex items-center gap-3">
                    <img src="/images/juaneirotv-avatar.png" alt="JuaneiroTV" class="brand-avatar brand-avatar-lg">
                    <span class="font-black tracking-tight">JUANEIRO<span class="text-[#d5a83d]">TV</span></span>
                </Link>
                <nav class="grid w-full grid-cols-2 gap-2 text-sm sm:flex sm:w-auto sm:items-center">
                    <Link :href="route('live')" class="button-secondary text-center">Directo</Link>
                    <Link :href="route('rules')" class="button-secondary text-center">Reglas</Link>
                    <Link v-if="canLogin" :href="route('login')" class="button-secondary text-center">Iniciar sesión</Link>
                    <Link v-if="canRegister" :href="route('register')" class="button-primary text-center">Crear cuenta</Link>
                </nav>
            </header>

            <main v-if="tournament" class="flex-1 grid items-center gap-12 py-20 lg:grid-cols-[1fr_1.1fr] lg:py-24">
                <section>
                    <p class="eyebrow text-cyan-300">JUANEIROTV · LEAGUE OF LEGENDS · {{ tournament.region }}</p>
                    <h1 class="mt-5 max-w-2xl text-5xl font-black leading-[.98] tracking-tight sm:text-7xl">El próximo duelo empieza <span class="text-cyan-300">aquí.</span></h1>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <Link :href="route('tournaments.show', tournament.id)" class="button-primary">Ver bracket en vivo →</Link>
                        <Link v-if="!['closed', 'in_progress'].includes(tournament.status)" :href="route('register')" class="button-secondary">Quiero competir</Link>
                    </div>
                    <div class="mt-10 flex gap-8 text-sm">
                        <div><strong class="block text-2xl text-slate-100">{{ tournament.registrations.filter((registration) => ['confirmed', 'active'].includes(registration.status)).length }}/{{ tournament.player_limit }}</strong><span class="text-slate-500">jugadores</span></div>
                        <div><strong class="block text-2xl text-slate-100">{{ formatDateOnly(tournament.starts_at, 'es-SV', { month: 'short', day: 'numeric' }) }}</strong><span class="text-slate-500">fecha global</span></div>
                    </div>
                </section>

                <section class="panel relative overflow-hidden">
                    <div class="relative flex items-center justify-between">
                        <div><p class="eyebrow">PRÓXIMO TORNEO · JUANEIROTV</p><h2 class="mt-2 text-2xl font-black">{{ tournament.name }}</h2></div>
                        <span class="status-pill status-in_progress">INSCRIPCIONES</span>
                    </div>
                    <div class="mt-8 rounded-2xl border border-slate-700 bg-slate-950/70 p-5">
                        <div class="flex items-center justify-between text-xs text-slate-500"><span>HORARIO GLOBAL</span><span>{{ tournament.region }}</span></div>
                        <p class="mt-2 text-xl font-bold">{{ formatDateOnly(tournament.starts_at, 'es-SV', { dateStyle: 'full' }) }}</p>
                    </div>
                </section>
            </main>

            <div v-else class="flex-1 py-32 text-center">
                <p class="eyebrow">JUANEIROTV</p>
                <h1 class="mt-4 text-5xl font-black">Bienvenido a la comunidad de JuaneiroTV</h1>
                <Link :href="route('register')" class="button-primary mt-8 inline-block">Únete a la comunidad</Link>
            </div>

            <footer class="mt-auto border-t border-slate-800 py-6 text-sm text-slate-500">Torneos 1v1 de JuaneiroTV · Riot ID · Brackets en vivo · Moderación coordinada</footer>
        </div>
    </div>
</template>

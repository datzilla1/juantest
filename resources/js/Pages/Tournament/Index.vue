<script setup>
import { Head, Link } from '@inertiajs/vue3';
import GlobalNav from '../../Components/GlobalNav.vue';

defineProps({ tournaments: { type: Array, default: () => [] } });
</script>

<template>
    <Head title="Historial de torneos" />
    <div class="bracket-page min-h-screen">
        <GlobalNav />
        <main class="mx-auto max-w-7xl px-5 py-12 sm:px-10">
            <p class="eyebrow text-cyan-300">JUANEIROTV · TORNEOS 1V1</p>
            <h1 class="mt-3 text-4xl font-black text-slate-100 sm:text-5xl">Historial de torneos</h1>
            <p class="mt-3 max-w-2xl text-slate-400">Consulta los brackets, resultados y ganadores de todos los torneos de la comunidad.</p>
            <section v-if="tournaments.length" class="mt-10 grid gap-4">
                <article v-for="tournament in tournaments" :key="tournament.id" class="panel flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
                    <div>
                        <p class="text-xl font-black text-slate-100">{{ tournament.name }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ new Date(tournament.starts_at).toLocaleDateString('es-SV', { dateStyle: 'medium' }) }} · {{ tournament.registrations_count }} inscritos · {{ tournament.matches_count }} partidas</p>
                    </div>
                    <Link :href="route('tournaments.show', tournament.id)" class="button-secondary">Ver bracket</Link>
                </article>
            </section>
            <div v-else class="panel mt-10 empty-state">Todavía no hay torneos registrados.</div>
        </main>
    </div>
</template>

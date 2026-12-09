<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { formatDateOnly } from '@/utils/date';

const props = defineProps({ tournament: Object });
const page = usePage();
const registerForm = useForm({}); const checkInForm = useForm({}); const bracketForm = useForm({});
const registrationSubmitted = ref(false); const checkInSubmitted = ref(false);
const playerQuery = ref(''); const playerResults = ref([]); const searchError = ref('');
const registration = computed(() => props.tournament?.registrations?.find((item) => item.user_id === page.props.auth.user.id));
const roundOneMatches = computed(() => props.tournament?.matches?.filter((match) => match.round === 1) || []);
const starters = computed(() => props.tournament?.registrations?.filter((item) => ['confirmed', 'active'].includes(item.status)).length || 0);
const substitutes = computed(() => props.tournament?.registrations?.filter((item) => item.status === 'substitute').length || 0);
const register = () => {
    if (registrationSubmitted.value || registerForm.processing || registration.value) return;
    registrationSubmitted.value = true;
    registerForm.post(route('tournaments.register', props.tournament.id), { onError: () => { registrationSubmitted.value = false; } });
};
const checkIn = () => {
    if (checkInSubmitted.value || checkInForm.processing || !registration.value || registration.value.checked_in_at) return;
    checkInSubmitted.value = true;
    checkInForm.post(route('tournaments.check-in', props.tournament.id), { onError: () => { checkInSubmitted.value = false; } });
};
const regenerateBracket = () => bracketForm.post(route('tournaments.bracket', props.tournament.id));
watch(playerQuery, async (value) => { searchError.value = ''; playerResults.value = []; if (value.trim().length < 1) return; try { const response = await fetch(`${route('players.search')}?prefix=${encodeURIComponent(value.trim())}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }); if (!response.ok) throw new Error(); playerResults.value = await response.json(); } catch { searchError.value = 'No se pudo cargar la búsqueda.'; } });
const statusLabel = { pending: 'Pendiente', inviting: 'Invitando', in_progress: 'En curso', finished: 'Finalizada' };
</script>
<template>
    <Head title="Inicio" />
    <AuthenticatedLayout><div v-if="tournament" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8"><div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end"><div><p class="eyebrow">CENTRO DE OPERACIONES</p><h1 class="mt-2 text-4xl font-black tracking-tight text-slate-100">{{ tournament.name }}</h1><p class="mt-2 max-w-2xl text-slate-400">{{ tournament.description }}</p></div><Link :href="route('tournaments.show', tournament.id)" class="button-secondary">Ver bracket público →</Link></div>
        <div class="grid gap-4 md:grid-cols-4"><div class="stat-card"><span>Estado</span><strong class="text-emerald-300">{{ tournament.status === 'open' ? 'Inscripciones abiertas' : tournament.status }}</strong></div><div class="stat-card"><span>Inicio global</span><strong>{{ formatDateOnly(tournament.starts_at) }}</strong></div><div class="stat-card"><span>Titulares / cupo</span><strong>{{ starters }} / {{ tournament.player_limit }}</strong><small v-if="substitutes" class="text-amber-300">{{ substitutes }} suplentes</small></div><div class="stat-card"><span>Check-in</span><strong>{{ tournament.registrations.filter(r => r.checked_in_at && ['confirmed', 'active'].includes(r.status)).length }} listos</strong></div></div>
        <div class="mt-8 grid gap-6 lg:grid-cols-[1.3fr_.7fr]"><section class="panel"><div class="mb-5 flex items-center justify-between"><div><p class="eyebrow">RONDA 1</p><h2 class="section-title">Partidas simultáneas</h2></div><Link :href="route('tournaments.show', tournament.id)" class="live-dot">VER BRACKET →</Link></div><div class="space-y-3"><article v-for="match in roundOneMatches" :key="match.id" class="match-row"><div><p class="text-xs font-bold uppercase tracking-widest text-slate-500">Match {{ match.match_number }} · {{ statusLabel[match.status] }}</p><p class="mt-1 font-bold text-slate-100">{{ match.player_one?.name || 'BYE' }} <span class="mx-1 text-slate-600">vs</span> {{ match.player_two?.name || 'BYE' }}</p></div><span class="status-pill" :class="`status-${match.status}`">{{ statusLabel[match.status] }}</span></article><p v-if="!roundOneMatches.length" class="empty-state">Todavía no hay partidas generadas.</p></div></section>
            <aside class="panel"><p class="eyebrow">TU ACCESO</p><h2 class="section-title">Participa en la copa</h2><div v-if="$page.props.auth.user.opgg_url" class="mt-4 rounded-xl border border-slate-700 bg-slate-950/70 p-4"><p class="text-xs font-bold uppercase tracking-widest text-slate-500">PERFIL COMPETITIVO</p><p class="mt-2 font-bold text-slate-100">{{ $page.props.auth.user.riot_id }}</p><a :href="$page.props.auth.user.opgg_url" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex text-sm font-bold text-cyan-300 hover:text-cyan-200">Abrir perfil OP.GG ↗</a></div><div v-if="registration" class="mt-4 rounded-xl border border-cyan-400/20 bg-cyan-400/5 p-4 text-sm text-cyan-100">Tu registro está como <strong>{{ registration.status === 'substitute' ? 'suplente' : 'titular' }}</strong>.</div><p class="mt-3 text-sm leading-6 text-slate-400">Confirma tu inscripción y haz check-in antes del horario global. No existen horarios individuales.</p><button class="button-primary mt-6 w-full" :disabled="registerForm.processing || registrationSubmitted || !!registration" @click="register">{{ registerForm.processing ? 'Guardando…' : registration ? 'Inscripción registrada' : 'Inscribirme' }}</button><button class="button-secondary mt-3 w-full" :disabled="checkInForm.processing || checkInSubmitted || !registration || !!registration.checked_in_at" @click="checkIn">{{ checkInForm.processing ? 'Guardando…' : registration?.checked_in_at ? 'Check-in confirmado' : 'Registrar check-in' }}</button><div v-if="$page.props.auth.user.role === 'admin'" class="mt-8 border-t border-slate-800 pt-6"><p class="eyebrow">ADMINISTRACIÓN</p><Link :href="route('admin.dashboard')" class="button-secondary mt-3 block w-full text-center">Gestionar torneos</Link><button class="button-secondary mt-3 w-full" :disabled="bracketForm.processing" @click="regenerateBracket">{{ bracketForm.processing ? 'Regenerando…' : 'Regenerar bracket con BYEs' }}</button><label for="player-search" class="mt-5 block text-xs font-bold text-slate-400">Buscar jugador por prefijo</label><input id="player-search" v-model="playerQuery" class="mt-2 w-full rounded-lg border-slate-700 bg-slate-900 text-slate-100" placeholder="Ej. d" autocomplete="off"><div v-if="playerResults.length" class="mt-2 space-y-1 rounded-lg border border-slate-700 bg-slate-900 p-2"><div v-for="player in playerResults" :key="player.id" class="flex justify-between px-2 py-1 text-sm"><span>{{ player.name }}</span><span class="text-slate-500">{{ player.riot_id }}</span></div></div><p v-if="searchError" class="mt-2 text-xs text-rose-300">{{ searchError }}</p></div><p v-if="$page.props.flash?.success" class="mt-4 text-sm text-emerald-300">{{ $page.props.flash.success }}</p></aside></div></div><div v-else class="empty-state mx-auto max-w-3xl py-24">No hay un torneo activo.</div></AuthenticatedLayout>
</template>



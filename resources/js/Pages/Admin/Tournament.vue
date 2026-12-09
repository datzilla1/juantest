<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import GlobalNav from '../../Components/GlobalNav.vue';

const props = defineProps({ tournament: Object, moderators: { type: Array, default: () => [] }, substitutes: { type: Array, default: () => [] }, canRegenerate: Boolean, editableMatchIds: { type: Array, default: () => [] }, isAdmin: Boolean });
const page = usePage();
const flow = ref(null); const paths = ref([]); const viewBox = ref('0 0 1200 680'); const saving = ref(false); let observer;
const statusLabel = { pending: 'Pendiente', inviting: 'Invitando', in_progress: 'En curso', finished: 'Finalizada' };
const roundName = (matchCount) => ({ 1: 'Final', 2: 'Semifinales', 4: 'Cuartos de final', 8: 'Octavos de final' }[matchCount] || 'Ronda de ' + (matchCount * 2));
const orderedMatches = computed(() => [...props.tournament.matches].sort((a, b) => Number(a.round) - Number(b.round) || Number(a.match_number) - Number(b.match_number) || Number(a.id) - Number(b.id)));
const rounds = computed(() => { const grouped = {}; for (const match of orderedMatches.value) (grouped[match.round] ||= []).push(match); return Object.entries(grouped).sort(([a], [b]) => Number(a) - Number(b)).map(([round, matches]) => ({ round: Number(round), name: roundName(matches.length), matches })); });
const matchStatusLabel = (match) => match.status === 'finished' && (!match.player_one || !match.player_two) ? 'BYE · AVANCE AUTOMÁTICO' : statusLabel[match.status];
const player = (match, slot) => slot === 1 ? match.player_one : match.player_two;
const currentUserId = computed(() => page.props.auth?.user?.id);
const canEditMatch = (match) => {
    if (props.isAdmin || props.editableMatchIds.includes(match.id)) return true;
    if (match.status === 'finished') return false;
    if (Number(match.moderator_id) === Number(currentUserId.value)) return true;
    return props.tournament.matches.some((source) => Number(source.moderator_id) === Number(currentUserId.value)
        && source.winner_id
        && [match.player_one_id, match.player_two_id].includes(source.winner_id));
};
const canReplaceMatch = (match) => props.isAdmin || Number(match.moderator_id) === Number(currentUserId.value);
const canResetMatch = (match) => match.status === 'finished' && (props.isAdmin || Number(match.moderator_id) === Number(currentUserId.value));
const initials = (value) => value?.name?.slice(0, 2).toUpperCase() || 'BY';
const refreshLines = () => { if (!flow.value) return; const root = flow.value.getBoundingClientRect(); flow.value.querySelectorAll('.bracket-column').forEach((column) => { const heading = column.querySelector('h2'); const firstMatch = column.querySelector('.bracket-match'); if (!heading || !firstMatch) return; const columnRect = column.getBoundingClientRect(); const headingRect = heading.getBoundingClientRect(); const matchRect = firstMatch.getBoundingClientRect(); heading.style.left = `${matchRect.left - columnRect.left + (matchRect.width - headingRect.width) / 2}px`; heading.style.top = `${Math.max(12, matchRect.top - columnRect.top - headingRect.height - 20)}px`; }); const nodes = [...flow.value.querySelectorAll('[data-r][data-m]')]; const get = (r, m) => nodes.find((node) => Number(node.dataset.r) === r && Number(node.dataset.m) === m); const result = []; const width = Math.max(flow.value.scrollWidth, flow.value.clientWidth); const height = Math.max(flow.value.scrollHeight, flow.value.clientHeight); for (let r = 1; r < rounds.value.length; r += 1) for (let m = 0; m < rounds.value[r].matches.length; m += 1) { const target = get(r, m); if (!target) continue; const tr = target.getBoundingClientRect(); const targetLeft = tr.left - root.left; const targetCenter = tr.top - root.top + tr.height / 2; const sources = [get(r - 1, m * 2), get(r - 1, m * 2 + 1)].filter(Boolean).map((node) => node.getBoundingClientRect()); if (!sources.length) continue; const bridge = Math.max(...sources.map((rect) => rect.right - root.left)) + Math.max(24, (targetLeft - Math.max(...sources.map((rect) => rect.right - root.left))) / 2); sources.forEach((source) => result.push(`M ${source.right - root.left} ${source.top - root.top + source.height / 2} H ${bridge} V ${targetCenter} H ${targetLeft}`)); } viewBox.value = `0 0 ${width} ${height}`; paths.value = result; };
const connectorStyle = computed(() => { const [, , width, height] = viewBox.value.split(' '); return { width: width + 'px', height: height + 'px' }; });
const replacementSelection = ref({}); const replacementError = ref({});
const replacementFor = (matchId) => replacementSelection.value[matchId] ||= { absent_user_id: '', substitute_user_id: '' };
const refresh = () => nextTick(() => requestAnimationFrame(refreshLines));
const update = (match, winnerId, status = 'finished') => { if (!canEditMatch(match) || saving.value || !winnerId && status === 'finished') return; saving.value = true; router.patch(route('matches.update', match.id), { status, winner_id: winnerId, vod_url: match.vod_url || null }, { preserveScroll: true, onFinish: () => { saving.value = false; refresh(); } }); };
const assignModerator = (match, event) => { router.patch(route('matches.moderator', match.id), { moderator_id: event.target.value || null }, { preserveScroll: true }); };
const reset = (match) => { if (!canResetMatch(match) || saving.value || match.status !== 'finished') return; saving.value = true; router.patch(route('matches.update', match.id), { status: 'pending', winner_id: null, vod_url: match.vod_url || null }, { preserveScroll: true, onFinish: () => { saving.value = false; refresh(); } }); };
const replacePlayer = (match) => { if (!canReplaceMatch(match) || match.status === 'finished') return; const selection = replacementFor(match.id); if (!selection.absent_user_id || !selection.substitute_user_id) return; if (!window.confirm('¿Confirmar el reemplazo del jugador ausente por el suplente seleccionado?')) return; replacementError.value[match.id] = ''; router.post(route('matches.replace', match.id), selection, { preserveScroll: true, onSuccess: () => { replacementSelection.value[match.id] = { absent_user_id: '', substitute_user_id: '' }; replacementError.value[match.id] = ''; refresh(); }, onError: (errors) => { replacementError.value[match.id] = Object.values(errors)[0] || 'No se pudo completar el reemplazo.'; } }); };
const saveVod = (match) => { if (!canEditMatch(match)) return; router.patch(route('matches.update', match.id), { status: match.status, winner_id: match.winner_id, vod_url: match.vod_url || null }, { preserveScroll: true }); };
const regenerateForm = useForm({});
const regenerate = () => { if (window.confirm('Se regenerará el bracket y se reiniciarán sus resultados. ¿Continuar?')) regenerateForm.post(route('tournaments.bracket', props.tournament.id), { preserveScroll: true, onSuccess: refresh }); };
const applyMatchUpdate = ({ match }) => { const index = props.tournament.matches.findIndex((item) => item.id === match.id); if (index !== -1) { props.tournament.matches[index] = { ...props.tournament.matches[index], ...match }; refresh(); } };
onMounted(async () => { await nextTick(); refresh(); observer = new ResizeObserver(refresh); if (flow.value) observer.observe(flow.value); window.Echo?.channel(`tournament.${props.tournament.id}`).listen('.match.updated', applyMatchUpdate); });
onUnmounted(() => { observer?.disconnect(); window.Echo?.leave(`tournament.${props.tournament.id}`); });
</script>

<template>
    <Head :title="`${tournament.name} · Moderación`" />
    <div class="bracket-page min-h-screen">
        <GlobalNav />
        <main class="bracket-admin-main">

            <section class="bracket-board bracket-admin-board mt-0">
                <div class="bracket-board-top"><span>LLAVE PRINCIPAL · ACTUALIZACIÓN EN VIVO</span><div class="flex items-center gap-3"><span class="bracket-live">{{ isAdmin ? 'ADMIN ACTIVO' : 'MODERACIÓN ACTIVA' }}</span><button v-if="canRegenerate" type="button" class="bracket-admin-regenerate" :disabled="regenerateForm.processing" @click="regenerate">{{ regenerateForm.processing ? "Regenerando…" : "Regenerar bracket" }}</button></div></div>
                <div ref="flow" class="bracket-flow"><svg :style="connectorStyle" class="bracket-connectors" :viewBox="viewBox" preserveAspectRatio="none" aria-hidden="true"><path v-for="(path, index) in paths" :key="index" :d="path" /></svg><div class="bracket-columns" :style="{ gridTemplateColumns: 'repeat(' + Math.max(rounds.length, 1) + ', minmax(245px, 1fr))' }"><div v-for="(round, roundIndex) in rounds" :key="round.round" class="bracket-column"><h2>{{ round.name }}</h2><div class="bracket-match-stack"><article v-for="(match, matchIndex) in round.matches" :key="match.id" class="bracket-match" :class="{ 'is-live': match.status === 'in_progress', 'is-finished': match.status === 'finished' }" :data-r="roundIndex" :data-m="matchIndex"><div class="bracket-match-label">MATCH {{ match.match_number }} <span>{{ matchStatusLabel(match) }}</span></div><button v-for="slot in [1, 2]" :key="slot" type="button" class="admin-player bracket-player" :class="{ 'is-winner': match.winner_id === player(match, slot)?.id, 'is-disabled': !player(match, slot) || !match.player_one || !match.player_two || (!canEditMatch(match) && !canResetMatch(match)) }" :disabled="!player(match, slot) || !match.player_one || !match.player_two || (!canEditMatch(match) && !canResetMatch(match))" @click="update(match, player(match, slot).id)" @contextmenu.prevent="reset(match)"><span class="player-avatar">{{ initials(player(match, slot)) }}</span><span class="player-copy"><strong>{{ player(match, slot)?.name || 'TBD' }}</strong><small>{{ player(match, slot)?.riot_id || 'Esperando ganador' }}</small></span><strong class="player-score">{{ match.winner_id === player(match, slot)?.id ? 'W' : '—' }}</strong></button><div class="bracket-match-footer"><span v-if="canEditMatch(match) && canResetMatch(match)">Click: ganador · Click derecho: revertir</span><span v-else-if="canEditMatch(match)">Click: ganador</span><span v-else-if="canResetMatch(match)">Click derecho: revertir</span><span v-else>Solo lectura para este moderador</span></div></article></div></div></div></div>
            </section>
            <section class="panel mt-6">
                <div class="flex items-center justify-between"><div><p class="eyebrow">MODERACIÓN</p><h2 class="section-title mt-2">Asignación de partidas</h2></div><span class="text-xs text-slate-500">{{ moderators.length }} responsables disponibles</span></div>
                <div v-if="!moderators.length" class="empty-state py-8">No hay moderadores ni administradores disponibles. El administrador todavía puede registrar ganadores desde el bracket.</div>
                <div class="mt-4 grid gap-3 md:grid-cols-2">
                    <div v-for="match in orderedMatches" :key="match.id" class="rounded-lg border border-slate-800 bg-slate-950/40 p-4">
                        <div class="flex items-center justify-between text-xs uppercase tracking-wider text-slate-500"><span>Ronda {{ match.round }} · Match {{ match.match_number }}</span><span>{{ matchStatusLabel(match) }}</span></div>
                        <p class="mt-2 text-sm text-slate-200">{{ match.player_one?.name || 'TBD' }} <span class="text-slate-500">vs</span> {{ match.player_two?.name || 'TBD' }}</p><input v-if="canEditMatch(match)" v-model="match.vod_url" class="auth-input mt-3 w-full py-2 text-xs" type="url" placeholder="VOD o clip (https://...)" @change="saveVod(match)"><a v-else-if="match.vod_url" :href="match.vod_url" target="_blank" rel="noopener noreferrer" class="mt-3 block text-xs text-cyan-300 underline">Ver VOD o clip ↗</a><p v-else class="mt-3 text-xs text-slate-500">Solo lectura para este moderador.</p>
                        <label v-if="isAdmin" class="auth-label mt-3 block" :for="`moderator-${match.id}`">Moderador o administrador<select :id="`moderator-${match.id}`" class="auth-input mt-1 w-full py-2" :value="match.moderator_id || ''" @change="assignModerator(match, $event)"><option value="">Sin asignar</option><option v-for="moderator in moderators" :key="moderator.id" :value="moderator.id">{{ moderator.name }} · {{ moderator.role === 'admin' ? 'Administrador' : 'Moderador' }}</option></select></label><p v-else class="mt-3 text-xs text-slate-500">Responsable: {{ match.moderator?.name || 'Sin asignar' }}</p>
                        <div v-if="canReplaceMatch(match) && match.status !== 'finished' && (match.player_one || match.player_two)" class="mt-4 rounded border border-amber-400/20 bg-amber-400/5 p-3"><p class="text-xs font-bold uppercase tracking-wider text-amber-200">Reemplazar por incomparecencia</p><div class="mt-2 grid gap-2 sm:grid-cols-2"><select v-model="replacementFor(match.id).absent_user_id" class="auth-input py-2 text-xs"><option value="">Jugador ausente</option><option v-if="match.player_one" :value="match.player_one.id">{{ match.player_one.name }}</option><option v-if="match.player_two" :value="match.player_two.id">{{ match.player_two.name }}</option></select><select v-model="replacementFor(match.id).substitute_user_id" class="auth-input py-2 text-xs"><option value="">Elegir suplente</option><option v-for="registration in substitutes" :key="registration.id" :value="registration.user_id">{{ registration.user.name }} · {{ registration.user.riot_id }}</option></select></div><button type="button" class="button-secondary mt-2 w-full" @click="replacePlayer(match)">Confirmar reemplazo</button><p v-if="replacementError[match.id]" class="mt-2 text-xs text-rose-300">{{ replacementError[match.id] }}</p></div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</template>



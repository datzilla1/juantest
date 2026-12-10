<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { formatDateOnly } from '@/utils/date';
import { toPng } from 'html-to-image';
import GlobalNav from '../../Components/GlobalNav.vue';

const props = defineProps({ tournament: Object });
const bracket = ref(null);
const bracketFlow = ref(null);
const connectorPaths = ref([]);
const connectorViewBox = ref('0 0 1200 680');
const exporting = ref(false);
const showRules = ref(false);
let resizeObserver;
let isPanning = false;
let panStartX = 0;
let panStartScrollLeft = 0;

const statusLabel = { pending: 'Pendiente', inviting: 'Invitando', in_progress: 'En curso', finished: 'Finalizada' };
const roundName = (matchCount) => ({ 1: 'Final', 2: 'Semifinales', 4: 'Cuartos de final', 8: 'Octavos de final' }[matchCount] || 'Ronda de ' + (matchCount * 2));
const orderedMatches = computed(() => [...props.tournament.matches].sort((a, b) => Number(a.round) - Number(b.round) || Number(a.match_number) - Number(b.match_number) || Number(a.id) - Number(b.id)));
const rounds = computed(() => {
    const grouped = {};
    for (const match of orderedMatches.value) (grouped[match.round] ||= []).push(match);
    return Object.entries(grouped).sort(([first], [second]) => Number(first) - Number(second)).map(([round, matches]) => ({ round: Number(round), name: roundName(matches.length), matches }));
});
const completedCount = computed(() => props.tournament.matches.filter((match) => match.status === 'finished' && match.player_one && match.player_two).length);
const matchPlayer = (match, slot) => slot === 1 ? match.player_one : match.player_two;
const playerInitials = (player) => player?.name?.slice(0, 2).toUpperCase() || 'BY';
const matchStatusLabel = (match) => match.status === 'finished' && (!match.player_one || !match.player_two) ? 'BYE · AVANCE AUTOMÁTICO' : statusLabel[match.status];
const connectorStyle = computed(() => {
    const [, , width, height] = connectorViewBox.value.split(' ');
    return { width: width + 'px', height: height + 'px' };
});

function refreshConnectors() {
    const flow = bracketFlow.value;
    if (!flow) return;
    const flowRect = flow.getBoundingClientRect();
    const matchNodes = [...flow.querySelectorAll('[data-bracket-round][data-bracket-match]')];
    [...flow.querySelectorAll('.bracket-column')].forEach((column) => {
        const heading = column.querySelector('h2');
        const firstMatch = column.querySelector('.bracket-match');
        if (!heading || !firstMatch) return;
        const columnRect = column.getBoundingClientRect();
        const headingRect = heading.getBoundingClientRect();
        const matchRect = firstMatch.getBoundingClientRect();
        heading.style.left = `${matchRect.left - columnRect.left + (matchRect.width - headingRect.width) / 2}px`;
        heading.style.top = `${Math.max(12, matchRect.top - columnRect.top - headingRect.height - 20)}px`;
    });
    const getNode = (round, index) => matchNodes.find((node) => Number(node.dataset.bracketRound) === round && Number(node.dataset.bracketMatch) === index);
    const paths = [];
    const width = Math.max(flow.scrollWidth, flow.clientWidth);
    const height = Math.max(flow.scrollHeight, flow.clientHeight);
    for (let round = 1; round < rounds.value.length; round += 1) {
        for (let matchIndex = 0; matchIndex < rounds.value[round].matches.length; matchIndex += 1) {
            const target = getNode(round, matchIndex);
            const sources = [getNode(round - 1, matchIndex * 2), getNode(round - 1, matchIndex * 2 + 1)].filter(Boolean);
            if (!target || !sources.length) continue;
            const targetRect = target.getBoundingClientRect();
            const targetLeft = targetRect.left - flowRect.left;
            const targetCenter = targetRect.top - flowRect.top + targetRect.height / 2;
            const sourceRects = sources.map((node) => node.getBoundingClientRect());
            const sourceRight = Math.max(...sourceRects.map((rect) => rect.right - flowRect.left));
            const bridge = sourceRight + Math.max(24, (targetLeft - sourceRight) / 2);
            sourceRects.forEach((sourceRect) => {
                const sourceX = sourceRect.right - flowRect.left;
                const sourceY = sourceRect.top - flowRect.top + sourceRect.height / 2;
                paths.push('M ' + sourceX + ' ' + sourceY + ' H ' + bridge + ' V ' + targetCenter + ' H ' + targetLeft);
            });
        }
    }
    connectorViewBox.value = '0 0 ' + width + ' ' + height;
    connectorPaths.value = paths;
}

const scheduleConnectorRefresh = () => nextTick(() => requestAnimationFrame(refreshConnectors));
const startPan = (event) => {
    if (event.button !== 0 || event.target.closest('a,button,input,select,textarea')) return;
    const flow = bracketFlow.value;
    if (!flow) return;
    isPanning = true;
    panStartX = event.clientX;
    panStartScrollLeft = flow.scrollLeft;
    flow.classList.add('is-panning');
    flow.setPointerCapture?.(event.pointerId);
};
const movePan = (event) => {
    if (!isPanning || !bracketFlow.value) return;
    bracketFlow.value.scrollLeft = panStartScrollLeft - (event.clientX - panStartX);
};
const endPan = () => {
    if (!isPanning) return;
    isPanning = false;
    bracketFlow.value?.classList.remove('is-panning');
};
const downloadPng = async () => {
    exporting.value = true;
    try {
        const dataUrl = await toPng(bracket.value, { backgroundColor: '#080d13', pixelRatio: 2, cacheBust: true });
        const link = document.createElement('a');
        link.download = props.tournament.name.toLowerCase().replace(/[^a-z0-9]+/g, '-') + '-bracket.png';
        link.href = dataUrl;
        link.click();
    } finally {
        exporting.value = false;
    }
};
const applyMatchUpdate = ({ match }) => {
    const index = props.tournament.matches.findIndex((item) => item.id === match.id);
    if (index !== -1) {
        props.tournament.matches[index] = { ...props.tournament.matches[index], ...match };
        scheduleConnectorRefresh();
    }
};

onMounted(async () => {
    await nextTick();
    scheduleConnectorRefresh();
    resizeObserver = new ResizeObserver(scheduleConnectorRefresh);
    if (bracketFlow.value) {
        resizeObserver.observe(bracketFlow.value);
        bracketFlow.value.addEventListener('pointerdown', startPan);
        bracketFlow.value.addEventListener('pointermove', movePan);
        bracketFlow.value.addEventListener('pointerup', endPan);
        bracketFlow.value.addEventListener('pointercancel', endPan);
    }
    window.Echo?.channel('tournament.' + props.tournament.id).listen('.match.updated', applyMatchUpdate);
});
onUnmounted(() => {
    resizeObserver?.disconnect();
    bracketFlow.value?.removeEventListener('pointerdown', startPan);
    bracketFlow.value?.removeEventListener('pointermove', movePan);
    bracketFlow.value?.removeEventListener('pointerup', endPan);
    bracketFlow.value?.removeEventListener('pointercancel', endPan);
    window.Echo?.leave('tournament.' + props.tournament.id);
});
</script>

<template>
    <Head :title="tournament.name + ' · Bracket'" />
    <div class="bracket-page">
        <GlobalNav />
        <div class="bracket-strip"><span>{{ tournament.name.toUpperCase() }}</span><span>• {{ tournament.player_limit }} JUGADORES</span><span>• {{ tournament.alternate_limit }} SUPLENTES</span></div>
        <main class="mx-auto max-w-[1500px] px-5 py-8 sm:px-10">
            <div class="bracket-heading"><div><p class="eyebrow text-cyan-300">BRACKET PÚBLICO · {{ tournament.region }}</p><h1>{{ tournament.name }} · Bracket</h1></div><div class="bracket-heading-meta"><span>Horario global: {{ formatDateOnly(tournament.starts_at) }}</span></div></div>
            <div class="bracket-tabs"><button :class="{ selected: !showRules }" @click="showRules = false">Bracket superior</button><Link :href="route('live')">Partidas en vivo</Link><button :class="{ selected: showRules }" @click="showRules = true">Reglas del torneo</button></div>
            <section v-if="showRules" class="tournament-rules panel"><div class="bracket-board-top"><span>REGLAS DE {{ tournament.name.toUpperCase() }}</span></div><div class="tournament-rules-content"><p class="eyebrow text-cyan-300">REGLAMENTO ESPECÍFICO</p><h2>Reglas del torneo</h2><p v-if="tournament.description" class="tournament-rules-copy whitespace-pre-line">{{ tournament.description }}</p><p v-else class="empty-state">El administrador todavía no ha publicado reglas específicas para este torneo.</p></div></section>
            <section v-else ref="bracket" class="bracket-board"><div class="bracket-board-top"><span>LLAVE PRINCIPAL · ACTUALIZACIÓN EN VIVO</span></div><div ref="bracketFlow" class="bracket-flow"><svg :style="connectorStyle" class="bracket-connectors" :viewBox="connectorViewBox" preserveAspectRatio="none" aria-hidden="true"><path v-for="(path, index) in connectorPaths" :key="index" :d="path" /></svg><div class="bracket-columns" :style="{ gridTemplateColumns: 'repeat(' + Math.max(rounds.length, 1) + ', minmax(245px, 1fr))' }"><div v-for="(round, roundIndex) in rounds" :key="round.round" class="bracket-column"><h2>{{ round.name }}</h2><div class="bracket-match-stack"><article v-for="(match, matchIndex) in round.matches" :key="match.id" class="bracket-match" :class="{ 'is-live': match.status === 'in_progress', 'is-finished': match.status === 'finished' }" :data-bracket-round="roundIndex" :data-bracket-match="matchIndex"><div class="bracket-match-label">MATCH {{ match.match_number }} <span>{{ matchStatusLabel(match) }}</span></div><div v-for="slot in [1, 2]" :key="slot" class="bracket-player"><span class="player-avatar">{{ playerInitials(matchPlayer(match, slot)) }}</span><div class="player-copy"><a v-if="matchPlayer(match, slot)?.opgg_url" :href="matchPlayer(match, slot).opgg_url" target="_blank" rel="noopener noreferrer">{{ matchPlayer(match, slot).name }} <small>{{ matchPlayer(match, slot).riot_id }} ↗</small></a><template v-else><strong>{{ matchPlayer(match, slot)?.name || 'TBD' }}</strong><small>{{ matchPlayer(match, slot) ? matchPlayer(match, slot).riot_id : 'Esperando ganador' }}</small></template></div><strong class="player-score">{{ match.player_one && match.player_two && match.winner_id === matchPlayer(match, slot)?.id ? 'W' : '—' }}</strong></div><div v-if="match.vod_url || match.moderator" class="bracket-match-footer"><a v-if="match.vod_url" :href="match.vod_url" target="_blank" rel="noopener noreferrer">▶ VOD</a><span v-if="match.moderator">● MOD: {{ match.moderator.name }}</span><span v-else>{{ matchStatusLabel(match) }}</span></div></article></div></div></div></div><div class="bracket-board-bottom">OP.GG enlazado por Riot ID</div></section>
        </main>
    </div>
</template>

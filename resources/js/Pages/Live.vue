<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import GlobalNav from '../Components/GlobalNav.vue';
const channel = 'juaneirotv';
const twitchUrl = computed(() => `https://player.twitch.tv/?channel=${channel}&parent=${encodeURIComponent(window.location.hostname || 'localhost')}&autoplay=false`);
</script>
<template>
    <Head title="Partidas en vivo · JuaneiroTV" />
    <div class="bracket-page min-h-screen"><GlobalNav />
        <main class="mx-auto max-w-[1300px] px-5 py-10 sm:px-10"><div class="bracket-heading"><div><p class="eyebrow text-cyan-300">TRANSMISIÓN OFICIAL · JUANEIROTV</p><h1>Partidas en vivo</h1><p class="mt-3 max-w-2xl text-slate-400">Mira el directo de JuaneiroTV sin salir de la plataforma.</p></div><span class="bracket-live"><i></i> TWITCH · {{ channel }}</span></div><section class="mt-8 overflow-hidden rounded-xl border border-slate-700 bg-[#111] shadow-2xl"><div class="flex items-center justify-between border-b border-slate-700 px-5 py-4"><span class="text-xs font-bold uppercase tracking-[.2em] text-slate-400">JUANEIROTV</span><a href="https://www.twitch.tv/juaneirotv" target="_blank" rel="noopener noreferrer" class="text-sm font-bold text-cyan-300">Ver canal ↗</a></div><div class="aspect-video bg-black"><iframe :src="twitchUrl" title="Directo de JuaneiroTV en Twitch" class="h-full w-full" allow="autoplay; fullscreen" allowfullscreen loading="lazy"></iframe></div></section><p class="mt-4 text-center text-xs text-slate-500">Si el canal está offline, Twitch mostrará el reproductor sin señal.</p></main>
    </div>
</template>

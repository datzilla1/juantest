<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="min-h-screen bg-[#050505] text-slate-100">
        <div class="grid min-h-screen lg:grid-cols-[.9fr_1.1fr]">
            <aside class="relative hidden overflow-hidden border-r border-[#242424] bg-[#0b0b0b] p-10 lg:flex lg:flex-col lg:justify-start">
                <div class="absolute -left-32 top-10 h-96 w-96 rounded-full bg-cyan-400/10 blur-3xl"></div>
                <Link href="/" class="relative flex items-center gap-3"><img src="/images/juaneirotv-avatar.png" alt="JuaneiroTV" class="brand-avatar brand-avatar-lg"><span class="font-black tracking-tight">JUANEIROTV</span></Link>
                <div class="relative mt-[26vh] max-w-lg"><p class="eyebrow text-cyan-300">COMPITE · CONECTA · AVANZA</p><h1 class="mt-5 max-w-xl text-5xl font-black leading-[.98] tracking-tight xl:text-6xl">Tu próximo duelo merece un escenario.</h1><div class="mt-8 grid max-w-md grid-cols-2 gap-3 text-sm"><div class="rounded-xl border border-[#2d2d2d] bg-[#111] p-4"><strong class="block text-xl text-cyan-300">1v1</strong><span class="text-slate-500">Sin equipos</span></div><div class="rounded-xl border border-[#2d2d2d] bg-[#111] p-4"><strong class="block text-xl text-cyan-300">LIVE</strong><span class="text-slate-500">Bracket en vivo</span></div></div></div>
                
            </aside>
            <main class="flex items-center justify-center px-5 py-10 sm:px-8"><div class="w-full max-w-md"><Link href="/" class="mb-10 flex items-center justify-center gap-3 lg:hidden"><img src="/images/juaneirotv-avatar.png" alt="JuaneiroTV" class="brand-avatar"><span class="font-black">JUANEIROTV</span></Link><div class="mb-6 flex justify-center gap-5 text-xs font-bold uppercase tracking-wider text-slate-500"><Link href="/" class="hover:text-cyan-300">Inicio</Link><Link :href="route('live')" class="hover:text-cyan-300">Directo</Link><Link :href="route('rules')" class="hover:text-cyan-300">Reglas</Link></div><div class="auth-card"><slot /></div></div></main>
        </div>
    </div>
</template>

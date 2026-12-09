<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({ enabledRegions: { type: Array, default: () => ['LAN'] } });
const regions = ['LAN', 'LAS', 'NA', 'BR', 'EUW', 'EUNE'];
const form = useForm({ name: '', riot_id: '', region: 'LAN', email: '', password: '', password_confirmation: '' });
const submit = () => form.post(route('register'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <GuestLayout>
        <Head title="Crear perfil" />
        <div class="mb-7"><p class="eyebrow text-cyan-300">NUEVO COMPETIDOR</p><h2 class="mt-3 text-3xl font-black">Crea tu perfil de jugador</h2></div>
        
        <form class="space-y-4" @submit.prevent="submit">
            <div><label for="name" class="auth-label">Nickname visible</label><input id="name" v-model="form.name" class="auth-input mt-2" type="text" required autofocus autocomplete="name" placeholder="Ej. JuaneiroTV"><InputError class="mt-2" :message="form.errors.name" /></div>
            <div class="grid gap-4 sm:grid-cols-[1fr_auto]"><div><label for="riot_id" class="auth-label">Riot ID completo</label><input id="riot_id" v-model="form.riot_id" class="auth-input mt-2" type="text" required autocomplete="off" placeholder="Nombre#TAG"><InputError class="mt-2" :message="form.errors.riot_id" /></div><div><label for="region" class="auth-label">Región</label><select id="region" v-model="form.region" class="auth-input mt-2"><option v-for="region in regions" :key="region" :value="region" :disabled="!props.enabledRegions.includes(region)">{{ region }}{{ !props.enabledRegions.includes(region) ? ' · Próximamente' : '' }}</option></select><p class="mt-1 text-xs text-slate-500">Por ahora solo LAN está disponible.</p></div></div>
            <div><label for="email" class="auth-label">Correo electrónico</label><input id="email" v-model="form.email" class="auth-input mt-2" type="email" required autocomplete="username" placeholder="tu@correo.com"><InputError class="mt-2" :message="form.errors.email" /></div>
            <div><label for="password" class="auth-label">Contraseña</label><PasswordInput id="password" v-model="form.password" autocomplete="new-password" placeholder="Mínimo 8 caracteres" /><InputError class="mt-2" :message="form.errors.password" /></div>
            <div><label for="password_confirmation" class="auth-label">Confirmar contraseña</label><PasswordInput id="password_confirmation" v-model="form.password_confirmation" autocomplete="new-password" /><InputError class="mt-2" :message="form.errors.password_confirmation" /></div>
            <button class="button-primary w-full" :disabled="form.processing">{{ form.processing ? 'Creando perfil…' : 'Crear mi cuenta' }}</button><p v-if="form.hasErrors" class="text-center text-sm text-rose-300">Revisa los campos marcados para continuar.</p>
        </form>
        <p class="mt-7 text-center text-sm text-slate-500">¿Ya tienes cuenta? <Link :href="route('login')" class="font-bold text-cyan-300 hover:text-cyan-200">Inicia sesión</Link></p>
    </GuestLayout>
</template>

<script setup>
import InputError from '@/Components/InputError.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const currentPasswordInput = ref(null);
const passwordInput = ref(null);
const form = useForm({ current_password: '', password: '', password_confirmation: '' });
const updatePassword = () => form.put(route('password.update'), { preserveScroll: true, onSuccess: () => form.reset(), onError: () => { if (form.errors.current_password) { form.reset('current_password'); currentPasswordInput.value?.focus(); } else if (form.errors.password) { form.reset('password', 'password_confirmation'); passwordInput.value?.focus(); } } });
</script>

<template>
    <section>
        <header><p class="eyebrow text-cyan-300">SEGURIDAD</p><h2 class="mt-2 text-xl font-black text-slate-100">Cambiar contraseña</h2><p class="mt-2 text-sm text-slate-400">Usa una contraseña larga y única para proteger tu cuenta.</p></header>
        <form class="mt-6 space-y-5" @submit.prevent="updatePassword">
            <div><label for="current_password" class="auth-label">Contraseña actual</label><PasswordInput id="current_password" v-model="form.current_password" autocomplete="current-password" /><InputError :message="form.errors.current_password" class="mt-2" /></div>
            <div><label for="password" class="auth-label">Nueva contraseña</label><PasswordInput id="password" v-model="form.password" autocomplete="new-password" /><InputError :message="form.errors.password" class="mt-2" /></div>
            <div><label for="password_confirmation" class="auth-label">Confirmar nueva contraseña</label><PasswordInput id="password_confirmation" v-model="form.password_confirmation" autocomplete="new-password" /><InputError :message="form.errors.password_confirmation" class="mt-2" /></div>
            <div class="flex items-center gap-4"><button class="button-primary" :disabled="form.processing">{{ form.processing ? 'Guardando…' : 'Actualizar contraseña' }}</button><p v-if="form.recentlySuccessful" class="text-sm text-emerald-300" role="status">Contraseña actualizada correctamente.</p></div>
        </form>
    </section>
</template>

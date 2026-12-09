<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: '',
});

const statusMessage = (status) => status === 'passwords.sent'
    ? 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.'
    : status;

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <GuestLayout>
        <Head title="Recuperar contraseña" />

        <div class="mb-6">
            <p class="eyebrow text-cyan-300">RECUPERAR ACCESO</p>
            <h2 class="mt-3 text-3xl font-black">Restablece tu contraseña</h2>
            <p class="mt-2 text-sm leading-6 text-slate-400">Indica tu correo y te enviaremos un enlace para crear una nueva.</p>
        </div>

        <div
            v-if="status"
            class="mb-4 text-sm font-medium text-green-600"
        >
            {{ statusMessage(status) }}
        </div>

        <form @submit.prevent="submit">
            <div>
            <InputLabel for="email" value="Correo electrónico" class="auth-label" />

                <TextInput
                    id="email"
                    type="email"
                    class="auth-input mt-2"
                    v-model="form.email"
                    required
                    autofocus
                    autocomplete="username"
                />

                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div class="mt-4 flex items-center justify-end">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Enviar enlace de recuperación
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>

<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Mi perfil" />

    <AuthenticatedLayout>
        <div class="profile-shell mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="mb-8"><p class="eyebrow text-cyan-300">CUENTA DEL COMPETIDOR</p><h1 class="mt-2 text-4xl font-black text-slate-100">Mi perfil</h1><p class="mt-2 text-slate-400">Actualiza tus datos, seguridad y presencia competitiva.</p></div>
            <div class="space-y-6">
                <div
                    class="profile-card p-4 sm:p-8"
                >
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        class="max-w-xl"
                    />
                </div>

                <div
                    class="profile-card p-4 sm:p-8"
                >
                    <UpdatePasswordForm class="max-w-xl" />
                </div>

                <div
                    class="profile-card danger-card p-4 sm:p-8"
                >
                    <DeleteUserForm class="max-w-xl" />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

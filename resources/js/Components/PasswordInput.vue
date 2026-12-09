<script setup>
import { ref } from 'vue';

defineProps({
    modelValue: { type: String, default: '' },
    id: { type: String, required: true },
    autocomplete: { type: String, default: 'current-password' },
    placeholder: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);
const visible = ref(false);
</script>

<template>
    <div class="password-input-wrap">
        <input
            :id="id"
            :value="modelValue"
            :type="visible ? 'text' : 'password'"
            :autocomplete="autocomplete"
            :placeholder="placeholder"
            class="auth-input password-input"
            required
            @input="emit('update:modelValue', $event.target.value)"
        >
        <button
            type="button"
            class="password-toggle"
            :aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
            :title="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
            @click="visible = !visible"
        >
            <svg v-if="visible" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="password-toggle-icon">
                <path d="M2 2l20 20" />
                <path d="M6.7 6.7C4.7 8.1 3.1 10 2 12c1.8 3.2 5.3 6 10 6 1.5 0 2.9-.3 4.1-.9" />
                <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2" />
                <path d="M10.7 5.1A10.7 10.7 0 0 1 12 5c4.7 0 8.2 2.8 10 7-.5.9-1 1.7-1.7 2.5" />
            </svg>
            <svg v-else aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="password-toggle-icon">
                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                <circle cx="12" cy="12" r="3" />
            </svg>
        </button>
    </div>
</template>

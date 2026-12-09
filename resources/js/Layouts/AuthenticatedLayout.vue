<script setup>
import GlobalNav from '../Components/GlobalNav.vue';
</script>

<template>
    <div class="authenticated-shell">
        <GlobalNav />
        <main><slot /></main>
    </div>
</template>

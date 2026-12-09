<template>
    <div v-if="isPublicRoute">
        <router-view />
    </div>
    <AppShell v-else>
        <router-view />
    </AppShell>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import AppShell from '@/components/AppShell.vue';

const route = useRoute();
const isPublicRoute = computed(() => Boolean(route.meta.public));
</script>

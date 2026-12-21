<script setup lang="ts">
import { computed } from 'vue';
import { STATUS_LABELS, type TicketStatus } from '../types/ticket';

const props = defineProps<{ status: TicketStatus }>();

const label = computed(() => STATUS_LABELS[props.status]);
</script>

<template>
    <span class="pill" :class="`pill--${status}`">{{ label }}</span>
</template>

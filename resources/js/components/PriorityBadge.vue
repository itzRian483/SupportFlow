<script setup lang="ts">
import { computed } from 'vue';
import { PRIORITY_LABELS, type TicketPriority } from '../types/ticket';

const props = defineProps<{ priority: TicketPriority }>();

const label = computed(() => PRIORITY_LABELS[props.priority]);
</script>

<template>
    <span class="pill" :class="`pill--${priority}`">{{ label }}</span>
</template>

<script setup lang="ts">
type StatTone = 'blue' | 'amber' | 'green' | 'slate';

defineProps<{
    label: string;
    value: number | null;
    hint: string;
    tone: StatTone;
    iconPath: string;
}>();
</script>

<template>
    <article class="stat-card">
        <div class="stat-top">
            <span class="stat-icon" :class="`stat-icon--${tone}`" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" :d="iconPath" />
                </svg>
            </span>
            <span class="stat-tag">Live</span>
        </div>

        <p class="stat-label">{{ label }}</p>
        <p class="stat-value" :aria-busy="value === null">
            {{ value === null ? '—' : value.toLocaleString() }}
        </p>
        <p class="stat-hint">{{ hint }}</p>
    </article>
</template>

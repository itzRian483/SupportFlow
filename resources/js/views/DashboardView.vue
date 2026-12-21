<script setup lang="ts">
import { computed, onMounted } from 'vue';
import StatCard from '../components/StatCard.vue';
import { useDashboardStats } from '../composables/useDashboardStats';

type StatTone = 'blue' | 'amber' | 'green' | 'slate';

interface StatConfig {
    label: string;
    value: number | null;
    hint: string;
    tone: StatTone;
    iconPath: string;
}

const { stats, isLoading, error, refreshStats } = useDashboardStats();

const cards = computed<StatConfig[]>(() => {
    const data = stats.value;

    return [
        {
            label: 'Open Tickets',
            value: data ? data.open_tickets : null,
            hint: 'New requests waiting to be picked up',
            tone: 'blue',
            iconPath:
                'M4 7.5A1.5 1.5 0 0 1 5.5 6h13A1.5 1.5 0 0 1 20 7.5v2.25a2.25 2.25 0 0 0 0 4.5v2.25a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 16.5v-2.25a2.25 2.25 0 0 0 0-4.5V7.5Z M14.25 6v2 M14.25 11v2 M14.25 16v2',
        },
        {
            label: 'In Progress',
            value: data ? data.in_progress_tickets : null,
            hint: 'Currently being worked on by the team',
            tone: 'amber',
            iconPath: 'M12 7v5l3 2 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        },
        {
            label: 'Resolved',
            value: data ? data.resolved_tickets : null,
            hint: 'Closed and completed requests',
            tone: 'green',
            iconPath: 'M9 12.75l2.25 2.25L15 9.75 M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        },
        {
            label: 'Total Tickets',
            value: data ? data.total_tickets : null,
            hint: 'Every ticket in the workspace',
            tone: 'slate',
            iconPath: 'M4 7.5 12 3l8 4.5-8 4.5-8-4.5Z M4 12l8 4.5 8-4.5 M4 16.5 12 21l8-4.5',
        },
    ];
});

function refresh(): void {
    void refreshStats();
}

onMounted(refresh);
</script>

<template>
    <section aria-labelledby="dashboard-title">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Overview</p>
                <h1 id="dashboard-title">Support dashboard</h1>
                <p class="page-description">
                    Track incoming requests, see what your team is working on, and keep customers
                    informed from one calm workspace.
                </p>
            </div>

            <div class="page-actions">
                <button type="button" class="btn btn--secondary" :disabled="isLoading" @click="refresh">
                    <span v-if="isLoading" class="spinner" aria-hidden="true"></span>
                    {{ isLoading ? 'Refreshing…' : 'Refresh' }}
                </button>
                <a class="btn btn--primary" href="#/tickets">View tickets</a>
            </div>
        </div>

        <div v-if="isLoading && !stats" class="state-card" role="status">
            <span class="state-icon" aria-hidden="true">
                <span class="spinner"></span>
            </span>
            <h3>Loading dashboard</h3>
            <p>Fetching the latest ticket counts from SupportFlow.</p>
        </div>

        <div v-else-if="error && !stats" class="state-card" role="alert">
            <span class="state-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M12 9v4 M12 16.5h.01 M10.3 3.9 2.6 17.2A1.5 1.5 0 0 0 3.9 19.5h16.2a1.5 1.5 0 0 0 1.3-2.3L13.7 3.9a1.9 1.9 0 0 0-3.4 0Z"
                    />
                </svg>
            </span>
            <h3>Could not load statistics</h3>
            <p>{{ error }}</p>
            <button type="button" class="btn btn--secondary" @click="refresh">Try again</button>
        </div>

        <template v-else>
            <div v-if="error" class="alert alert--error" role="alert">
                <p>{{ error }}</p>
                <button type="button" class="btn btn--sm btn--secondary" @click="refresh">
                    Try again
                </button>
            </div>

            <div v-if="stats && stats.total_tickets === 0 && !isLoading" class="alert alert--info">
                <p>
                    No tickets yet. Create your first ticket on the Tickets page and these numbers
                    will update automatically.
                </p>
                <a class="btn btn--sm btn--secondary" href="#/tickets">Go to tickets</a>
            </div>

            <section aria-labelledby="stats-title">
                <div class="section-heading">
                    <h2 id="stats-title">Ticket overview</h2>
                    <span class="section-tag">Live data</span>
                </div>

                <div class="stats-grid" :aria-busy="isLoading">
                    <StatCard
                        v-for="card in cards"
                        :key="card.label"
                        :label="card.label"
                        :value="card.value"
                        :hint="card.hint"
                        :tone="card.tone"
                        :icon-path="card.iconPath"
                    />
                </div>
            </section>
        </template>
    </section>
</template>

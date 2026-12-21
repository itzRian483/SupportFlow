<script setup lang="ts">
import { watch } from 'vue';
import { useNavigation } from './navigation';
import DashboardView from './views/DashboardView.vue';
import SettingsView from './views/SettingsView.vue';
import TicketDetailView from './views/TicketDetailView.vue';
import TicketsView from './views/TicketsView.vue';

const { route, activeNav } = useNavigation();

const navItems = [
    { key: 'dashboard', label: 'Dashboard', href: '#/' },
    { key: 'tickets', label: 'Tickets', href: '#/tickets' },
    { key: 'settings', label: 'Settings', href: '#/settings' },
] as const;

watch(route, () => {
    window.scrollTo({ top: 0 });
});
</script>

<template>
    <div class="app-shell">
        <header class="topbar">
            <div class="topbar-inner">
                <a class="brand" href="#/" aria-label="SupportFlow dashboard home">
                    <span class="brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M4.5 5.25h15A1.75 1.75 0 0 1 21.25 7v8.5a1.75 1.75 0 0 1-1.75 1.75H10l-4.75 3.5v-3.5h-.75A1.75 1.75 0 0 1 2.75 15.5V7A1.75 1.75 0 0 1 4.5 5.25Z"
                            />
                        </svg>
                    </span>
                    <span class="brand-name">SupportFlow</span>
                </a>

                <nav class="main-nav" aria-label="Primary navigation">
                    <a
                        v-for="item in navItems"
                        :key="item.key"
                        class="nav-link"
                        :class="{ 'nav-link--active': item.key === activeNav }"
                        :href="item.href"
                        :aria-current="item.key === activeNav ? 'page' : undefined"
                    >
                        {{ item.label }}
                    </a>
                </nav>
            </div>
        </header>

        <main class="page">
            <DashboardView v-if="route.name === 'dashboard'" />
            <TicketsView v-else-if="route.name === 'tickets'" />
            <TicketDetailView
                v-else-if="route.name === 'ticket' && route.ticketId !== null"
                :key="route.ticketId"
                :ticket-id="route.ticketId"
            />
            <SettingsView v-else-if="route.name === 'settings'" />
        </main>

        <footer class="page-footer">
            <p>SupportFlow &middot; Local support workspace</p>
        </footer>
    </div>
</template>

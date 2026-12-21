<script setup lang="ts">
interface SettingRow {
    title: string;
    description: string;
    badge: string;
}

const plannedSettings: SettingRow[] = [
    {
        title: 'Workspace profile',
        description: 'Company name, support email address, and timezone for outgoing messages.',
        badge: 'Planned',
    },
    {
        title: 'Team members',
        description: 'Invite agents, assign roles, and control who can update or delete tickets.',
        badge: 'Planned',
    },
    {
        title: 'Notifications',
        description: 'Choose when the team is alerted about new tickets and status changes.',
        badge: 'Planned',
    },
];
</script>

<template>
    <section aria-labelledby="settings-title">
        <div class="page-heading">
            <div>
                <p class="eyebrow">Configuration</p>
                <h1 id="settings-title">Settings</h1>
                <p class="page-description">
                    Workspace preferences will live here. Settings are a placeholder in this
                    version of SupportFlow, so there is nothing to change yet.
                </p>
            </div>
        </div>

        <div class="panel settings-panel">
            <div class="panel-header">
                <h2>Workspace settings</h2>
                <span class="section-tag">Placeholder</span>
            </div>
            <div
                v-for="setting in plannedSettings"
                :key="setting.title"
                class="settings-row"
                aria-disabled="true"
            >
                <div>
                    <strong>{{ setting.title }}</strong>
                    <span>{{ setting.description }}</span>
                </div>
                <span class="pill pill--low">{{ setting.badge }}</span>
            </div>
        </div>
    </section>
</template>

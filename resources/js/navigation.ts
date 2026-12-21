import { computed, ref } from 'vue';

export type RouteName = 'dashboard' | 'tickets' | 'ticket' | 'settings';

export interface Route {
    name: RouteName;
    ticketId: number | null;
}

const DEFAULT_ROUTE: Route = { name: 'dashboard', ticketId: null };

function parseHash(hash: string): Route {
    const path = hash.replace(/^#\/?/, '').replace(/\/+$/, '');

    if (path === '') {
        return DEFAULT_ROUTE;
    }

    if (path === 'tickets') {
        return { name: 'tickets', ticketId: null };
    }

    if (path === 'settings') {
        return { name: 'settings', ticketId: null };
    }

    const ticketMatch = /^tickets\/(\d+)$/.exec(path);

    if (ticketMatch) {
        return { name: 'ticket', ticketId: Number(ticketMatch[1]) };
    }

    return DEFAULT_ROUTE;
}

const route = ref<Route>(parseHash(window.location.hash));

window.addEventListener('hashchange', () => {
    route.value = parseHash(window.location.hash);
});

export function useNavigation() {
    const activeNav = computed<'dashboard' | 'tickets' | 'settings'>(() => {
        switch (route.value.name) {
            case 'ticket':
            case 'tickets':
                return 'tickets';
            case 'settings':
                return 'settings';
            default:
                return 'dashboard';
        }
    });

    function navigate(name: 'dashboard' | 'tickets' | 'settings'): void {
        window.location.hash = name === 'dashboard' ? '#/' : `#/${name}`;
    }

    function openTicket(id: number): void {
        window.location.hash = `#/tickets/${id}`;
    }

    return { route, activeNav, navigate, openTicket };
}

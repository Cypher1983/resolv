import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

// The sidebar menu, filtered by what the signed-in user may see. Shared by the
// sidebar and the Ctrl K command palette so they never disagree.
export function useNavigation() {
    const page = usePage();
    const user = computed(() => page.props.auth?.user);
    const isStaff = computed(() => ['admin', 'agent'].includes(user.value?.role));
    const permissions = computed(() => user.value?.permissions || []);
    const can = (permission) => permissions.value.includes(permission);
    const isAdmin = computed(() => (user.value?.roles || []).includes('admin'));

    const initials = computed(() => {
        if (!user.value?.name) return '?';
        return user.value.name.split(' ').map((n) => n[0]).slice(0, 2).join('').toUpperCase();
    });

    const navigation = computed(() => {
        const items = [
            { label: 'Dashboard', href: route('dashboard'), active: route().current('dashboard'), icon: 'grid' },
            { label: 'All Tickets', href: route('tickets.index'), active: route().current('tickets.*') && !route().current('tickets.create'), icon: 'ticket', staffOnly: true },
            { label: 'My Tickets', href: route('tickets.index'), active: route().current('tickets.*') && !route().current('tickets.create'), icon: 'ticket', customerOnly: true },
            { label: 'New Ticket', href: route('tickets.create'), active: route().current('tickets.create'), icon: 'plus' },
            { label: 'Reports', href: route('reports.index'), active: route().current('reports.*'), icon: 'chart', permission: 'reports.view' },
            { label: 'Help', href: route('help'), active: route().current('help'), icon: 'help' },
        ];
        return items.filter((item) => {
            if (item.staffOnly && !isStaff.value) return false;
            if (item.customerOnly && isStaff.value) return false;
            if (item.permission && !can(item.permission)) return false;
            return true;
        });
    });

    const adminNavigation = computed(() => {
        const items = [
            { label: 'Users', href: route('admin.users.index'), active: route().current('admin.users.*'), icon: 'users', permission: 'users.view' },
            { label: 'Teams', href: route('admin.teams.index'), active: route().current('admin.teams.*'), icon: 'team', permission: 'teams.view' },
            { label: 'Categories', href: route('admin.categories.index'), active: route().current('admin.categories.*'), icon: 'tag', permission: 'categories.view' },
            { label: 'Priorities', href: route('admin.priorities.index'), active: route().current('admin.priorities.*'), icon: 'clock', permission: 'priorities.view' },
            { label: 'SLA & Reminders', href: route('admin.sla-settings.index'), active: route().current('admin.sla-settings.*'), icon: 'clock', permission: 'sla-settings.view' },
            { label: 'Customers', href: route('admin.customers.index'), active: route().current('admin.customers.*'), icon: 'briefcase', permission: 'customers.view' },
            { label: 'Systems', href: route('admin.applications.index'), active: route().current('admin.applications.*'), icon: 'stack', permission: 'applications.view' },
            { label: 'API Keys', href: route('admin.api-keys.index'), active: route().current('admin.api-keys.*'), icon: 'key', permission: 'api-keys.view' },
            { label: 'Roles & Permissions', href: route('admin.roles.index'), active: route().current('admin.roles.*'), icon: 'shield', permission: 'roles.view' },
            { label: 'Testing', href: route('admin.testing.index'), active: route().current('admin.testing.*'), icon: 'beaker', adminOnly: true },
        ];
        return items.filter((item) => (item.adminOnly ? isAdmin.value : can(item.permission)));
    });

    return { user, isStaff, isAdmin, initials, navigation, adminNavigation };
}

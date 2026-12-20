// Shared by the ticket list and the ticket page so a status looks the same everywhere.
const STATUS_TONES = {
    open: 'warn',
    pending: 'info',
    resolved: 'ok',
    closed: 'neutral',
};

// AppBadge tone for a ticket status.
export const statusTone = (status) => STATUS_TONES[status] ?? 'neutral';

// Inline style for a priority chip: the colour is set per priority in admin settings.
export const priorityStyle = (color) => (color ? { backgroundColor: `${color}20`, color } : {});

const SLA_TONES = {
    running: 'ok',
    at_risk: 'warn',
    breached: 'danger',
    paused: 'info',
    met: 'ok',
    missed: 'danger',
};

// AppBadge tone for an SLA state.
export const slaTone = (state) => SLA_TONES[state] ?? 'neutral';

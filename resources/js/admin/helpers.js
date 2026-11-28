/*
 * Small shared helpers for the dashboard: toasts, confirm dialog, formatting, API errors.
 */

// ---------- Toast notifications ----------
export function toast(message, type = 'success') {
    window.Alpine.store('toasts').push(message, type);
}

/**
 * Shows a clear message for any API error.
 * 401 (logged out) / 419 (session expired) -> back to the login page.
 */
export function toastError(error) {
    const status = error?.response?.status;

    if (status === 401 || status === 419) {
        window.location.href = '/login';
        return;
    }

    const message = error?.response?.data?.message || 'Something went wrong. Please try again.';
    toast(message, 'error');
}

// ---------- Confirm dialog (returns a Promise<boolean>) ----------
export function confirmDialog(title, message, confirmLabel = 'Delete') {
    return window.Alpine.store('confirm').ask(title, message, confirmLabel);
}

// ---------- Formatting ----------
export const fmt = {
    /** "12.5" -> "12.500 JOD" (the Jordanian Dinar has 3 decimals) */
    money(value) {
        if (value === null || value === undefined || value === '') return '—';
        return `${Number(value).toLocaleString('en-US', { minimumFractionDigits: 3, maximumFractionDigits: 3 })} JOD`;
    },
    date(value) {
        if (!value) return '—';
        return new Date(value.replace(' ', 'T')).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    datetime(value) {
        if (!value) return '—';
        return new Date(value.replace(' ', 'T')).toLocaleString('en-GB', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
    },
    /** "handed_to_delivery" -> "Handed to delivery" */
    label(value) {
        if (!value) return '—';
        const text = String(value).replaceAll('_', ' ');
        return text.charAt(0).toUpperCase() + text.slice(1);
    },
    number(value) {
        return Number(value || 0).toLocaleString('en-US');
    },
};

// ---------- Status badge colors ----------
const BADGES = {
    // stores
    pending: 'bg-amber-100 text-amber-800',
    active: 'bg-emerald-100 text-emerald-800',
    paused: 'bg-gray-200 text-gray-700',
    rejected: 'bg-red-100 text-red-800',
    // orders
    paid: 'bg-sky-100 text-sky-800',
    preparing: 'bg-amber-100 text-amber-800',
    handed_to_delivery: 'bg-violet-100 text-violet-800',
    delivered: 'bg-emerald-100 text-emerald-800',
    cancelled: 'bg-red-100 text-red-800',
    // roles
    admin: 'bg-brand text-white',
    store_owner: 'bg-brand-beige text-brand-ink',
    user: 'bg-gray-100 text-gray-700',
};

export function badgeClass(value) {
    return BADGES[value] || 'bg-gray-100 text-gray-700';
}

// Shown when a product or store has no image yet
export const PLACEHOLDER_IMAGE =
    'data:image/svg+xml;utf8,' +
    encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80"><rect width="80" height="80" rx="12" fill="#F3E6D5"/><path d="M24 34h32v22H24z" fill="#800020" opacity=".25"/><path d="M22 28h36v8H22z" fill="#800020" opacity=".4"/><path d="M38 28h4v28h-4z" fill="#D45060"/></svg>'
    );

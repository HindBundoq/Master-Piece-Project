import { badgeClass, fmt, PLACEHOLDER_IMAGE } from './helpers';
import { ordersPage, overviewPage, productsPage, storesPage, taxonomyPage, usersPage } from './pages';

/**
 * Registers everything the dashboard needs in Alpine.
 * Called once from resources/js/app.js before Alpine.start().
 */
export function registerAdmin(Alpine) {
    // Helpers available in every Blade template: fmt.money(...), badgeClass(...)
    window.fmt = fmt;
    window.badgeClass = badgeClass;
    window.PLACEHOLDER_IMAGE = PLACEHOLDER_IMAGE;

    // Global toast notifications: $store.toasts.push('Saved')
    Alpine.store('toasts', {
        items: [],
        push(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) {
            this.items = this.items.filter((t) => t.id !== id);
        },
    });

    // Global confirm dialog: await $store.confirm.ask('Delete?', '...')
    Alpine.store('confirm', {
        open: false,
        title: '',
        message: '',
        confirmLabel: 'Delete',
        resolver: null,
        ask(title, message, confirmLabel = 'Delete') {
            this.title = title;
            this.message = message;
            this.confirmLabel = confirmLabel;
            this.open = true;
            return new Promise((resolve) => (this.resolver = resolve));
        },
        answer(value) {
            this.open = false;
            this.resolver?.(value);
            this.resolver = null;
        },
    });

    // One Alpine component per page
    Alpine.data('overviewPage', overviewPage);
    Alpine.data('taxonomyPage', taxonomyPage);
    Alpine.data('storesPage', storesPage);
    Alpine.data('productsPage', productsPage);
    Alpine.data('ordersPage', ordersPage);
    Alpine.data('usersPage', usersPage);
}

import { crudPage } from './crud';
import { confirmDialog, toast, toastError } from './helpers';

/* ======================================================================
 * Overview page: GET /stats
 * ====================================================================== */
export function overviewPage() {
    return {
        loading: true,
        stats: null,

        async init() {
            try {
                const { data } = await window.axios.get('/stats');
                this.stats = data;
            } catch (error) {
                toastError(error);
            } finally {
                this.loading = false;
            }
        },

        /** Width of a bar in "Orders by status" (percent of all orders) */
        barWidth(count) {
            const total = this.stats?.counts?.orders || 0;
            return total ? Math.round((count / total) * 100) + '%' : '0%';
        },
    };
}

/* ======================================================================
 * Categories + Occasions (same fields, same page): /categories, /occasions
 * ====================================================================== */
export function taxonomyPage(endpoint) {
    return crudPage({
        endpoint,
        filters: { is_active: '' },
        emptyForm: { name_en: '', name_ar: '', icon: '', sort_order: 0, is_active: true },
        toForm: (item) => ({
            name_en: item.name_en,
            name_ar: item.name_ar,
            icon: item.icon || '',
            sort_order: item.sort_order,
            is_active: item.is_active,
        }),
        methods: {
            /** Quick switch from the table without opening the form */
            async toggleActive(item) {
                try {
                    await window.axios.put(`${this.endpoint}/${item.id}`, {
                        name_en: item.name_en,
                        name_ar: item.name_ar,
                        icon: item.icon,
                        sort_order: item.sort_order,
                        is_active: !item.is_active,
                    });
                    item.is_active = !item.is_active;
                    toast(item.is_active ? 'Activated.' : 'Deactivated.');
                } catch (error) {
                    toastError(error);
                }
            },
        },
    });
}

/* ======================================================================
 * Stores: /stores + approve / reject / pause / activate
 * ====================================================================== */
export function storesPage() {
    return crudPage({
        endpoint: '/stores',
        filters: { status: '', plan: '' },
        emptyForm: {
            name: '', email: '', phone: '', commercial_register_no: '', description: '',
            plan: 'basic', commission_rate: 10,
            owner_first_name: '', owner_last_name: '', owner_email: '', owner_password: '',
        },
        toForm: (item) => ({
            name: item.name,
            email: item.email,
            phone: item.phone,
            commercial_register_no: item.commercial_register_no || '',
            description: item.description || '',
            plan: item.plan || '',
            commission_rate: item.commission_rate ?? '',
            // read-only info shown in the modal
            _status: item.status,
            _owner: item.owner,
            _application_message: item.application_message,
            _rejection_reason: item.rejection_reason,
            _reviewer: item.reviewer,
            _reviewed_at: item.reviewed_at,
            _subscription_free_until: item.subscription_free_until,
        }),
        toPayload: (form, id) => {
            const data = Object.fromEntries(Object.entries(form).filter(([key]) => !key.startsWith('_')));
            if (id && !['active', 'paused'].includes(form._status)) {
                delete data.plan;
                delete data.commission_rate;
            }
            return data;
        },
        methods: {
            // Approve / reject modal
            actionOpen: false,
            actionType: '',
            actionStore: null,
            actionForm: { plan: 'basic', commission_rate: 10, rejection_reason: '' },
            actionErrors: {},
            actionSaving: false,

            count(status) {
                return this.extra?.status_counts?.[status] || 0;
            },

            totalCount() {
                return Object.values(this.extra?.status_counts || {}).reduce((sum, n) => sum + Number(n), 0);
            },

            openAction(type, store) {
                this.actionType = type;
                this.actionStore = store;
                this.actionForm = { plan: 'basic', commission_rate: 10, rejection_reason: '' };
                this.actionErrors = {};
                this.actionOpen = true;
            },

            async submitAction() {
                this.actionSaving = true;
                this.actionErrors = {};
                const body = this.actionType === 'approve'
                    ? { plan: this.actionForm.plan, commission_rate: this.actionForm.commission_rate }
                    : { rejection_reason: this.actionForm.rejection_reason };
                try {
                    await window.axios.post(`/stores/${this.actionStore.id}/${this.actionType}`, body);
                    toast(this.actionType === 'approve' ? `${this.actionStore.name} approved.` : `${this.actionStore.name} rejected.`);
                    this.actionOpen = false;
                    this.load();
                } catch (error) {
                    if (error?.response?.status === 422) this.actionErrors = error.response.data.errors || {};
                    else toastError(error);
                } finally {
                    this.actionSaving = false;
                }
            },

            async setStatus(store, action) {
                const label = action === 'pause' ? 'Pause' : 'Activate';
                const message = action === 'pause'
                    ? 'The store and its products will be hidden from the website.'
                    : 'The store will be visible on the website again.';
                if (!(await confirmDialog(`${label} "${store.name}"?`, message, label))) return;

                try {
                    await window.axios.post(`/stores/${store.id}/${action}`);
                    toast(action === 'pause' ? 'Store paused.' : 'Store activated.');
                    this.load();
                } catch (error) {
                    toastError(error);
                }
            },
        },
    });
}

/* ======================================================================
 * Products: /products (multipart form with image + occasions)
 * ====================================================================== */
export function productsPage() {
    return crudPage({
        endpoint: '/products',
        filters: { store_id: '', category_id: '', occasion_id: '', is_active: '', featured: '', sort: 'newest' },
        emptyForm: {
            store_id: '', category_id: '', name: '', description: '', price: '', stock_quantity: 0,
            is_active: true, occasion_ids: [], featured_until: '', image: null, _preview: null,
        },
        toForm: (item) => ({
            store_id: item.store?.id || '',
            category_id: item.category?.id || '',
            name: item.name,
            description: item.description || '',
            price: item.price,
            stock_quantity: item.stock_quantity,
            is_active: item.is_active,
            occasion_ids: item.occasion_ids || [],
            // Only a future date is kept (an expired one is cleared on save)
            featured_until: item.is_featured && item.featured_until ? item.featured_until.slice(0, 16).replace(' ', 'T') : '',
            image: null,
            _preview: item.image_url,
        }),
        /** A file needs multipart/form-data, so we build a FormData object */
        toPayload: (form) => {
            const data = new FormData();
            data.append('store_id', form.store_id);
            data.append('category_id', form.category_id);
            data.append('name', form.name);
            data.append('description', form.description || '');
            data.append('price', form.price);
            data.append('stock_quantity', form.stock_quantity || 0);
            data.append('is_active', form.is_active ? 1 : 0);
            form.occasion_ids.forEach((id) => data.append('occasion_ids[]', id));
            // Always sent: an empty value removes the featured placement (Laravel turns '' into null)
            data.append('featured_until', form.featured_until || '');
            if (form.image) data.append('image', form.image);
            return data;
        },
        onInit() {
            this.loadOptions();
        },
        methods: {
            options: { stores: [], categories: [], occasions: [] },

            /** Lists for the selects (stores that can sell, categories, occasions) */
            async loadOptions() {
                try {
                    const [stores, categories, occasions] = await Promise.all([
                        window.axios.get('/stores', { params: { per_page: 50 } }),
                        window.axios.get('/categories', { params: { per_page: 50 } }),
                        window.axios.get('/occasions', { params: { per_page: 50 } }),
                    ]);
                    this.options.stores = stores.data.data.filter((s) => ['active', 'paused'].includes(s.status));
                    this.options.categories = categories.data.data;
                    this.options.occasions = occasions.data.data;
                } catch (error) {
                    toastError(error);
                }
            },

            pickImage(event) {
                const file = event.target.files[0];
                this.form.image = file || null;
                this.form._preview = file ? URL.createObjectURL(file) : this.form._preview;
            },

            toggleOccasion(id) {
                const list = this.form.occasion_ids;
                this.form.occasion_ids = list.includes(id) ? list.filter((x) => x !== id) : [...list, id];
            },

            /** "occasion_ids.0" errors are shown under the occasions group */
            occasionsError() {
                return this.error('occasion_ids') || Object.entries(this.errors).find(([k]) => k.startsWith('occasion_ids.'))?.[1]?.[0] || '';
            },
        },
    });
}

/* ======================================================================
 * Orders: list + details + status changes
 * ====================================================================== */
const ORDER_NEXT = {
    paid: ['preparing', 'cancelled'],
    preparing: ['handed_to_delivery', 'cancelled'],
    handed_to_delivery: ['delivered'],
    delivered: [],
    cancelled: [],
};

export function ordersPage() {
    return crudPage({
        endpoint: '/orders',
        filters: { status: '', type: '', from: '', to: '' },
        methods: {
            detail: null,
            detailOpen: false,
            cancelReason: '',
            cancelError: '',
            statusSaving: false,

            count(status) {
                return this.extra?.status_counts?.[status] || 0;
            },

            totalCount() {
                return Object.values(this.extra?.status_counts || {}).reduce((sum, n) => sum + Number(n), 0);
            },

            nextStatuses(order) {
                return ORDER_NEXT[order?.status] || [];
            },

            openDetail(order) {
                this.detail = order;
                this.cancelReason = '';
                this.cancelError = '';
                this.detailOpen = true;
            },

            async changeStatus(status) {
                if (status === 'cancelled' && !this.cancelReason.trim()) {
                    this.cancelError = 'Write the reason before cancelling.';
                    return;
                }
                this.statusSaving = true;
                try {
                    const { data } = await window.axios.patch(`/orders/${this.detail.id}/status`, {
                        status,
                        cancel_reason: status === 'cancelled' ? this.cancelReason : null,
                    });
                    this.detail = data.data;
                    toast(`Order ${data.data.order_number} is now ${status.replaceAll('_', ' ')}.`);
                    this.load();
                } catch (error) {
                    toastError(error);
                } finally {
                    this.statusSaving = false;
                }
            },

            timeline(order) {
                const t = order?.timeline || {};
                return [
                    { label: 'Paid', at: t.paid_at },
                    { label: 'Preparing & wrapping', at: t.preparing_at },
                    { label: 'Handed to delivery', at: t.handed_at },
                    { label: 'Delivered', at: t.delivered_at },
                ];
            },
        },
    });
}

/* ======================================================================
 * Users (read-only)
 * ====================================================================== */
export function usersPage() {
    return crudPage({
        endpoint: '/users',
        filters: { role: '' },
    });
}

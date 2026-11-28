import { confirmDialog, toast, toastError } from './helpers';

/**
 * Reusable Alpine component for every CRUD page (list + search + filters +
 * pagination + create/edit modal + delete). Each page only passes its config.
 *
 * config = {
 *   endpoint:  '/categories',           // relative to axios baseURL (/api/admin)
 *   emptyForm: { name_en: '', ... },    // values of the "Create" form
 *   filters:   { is_active: '' },       // extra filters (search is always there)
 *   toForm(item)        -> form values when editing
 *   toPayload(form, id) -> data to send (object or FormData)
 *   methods: { ... }    -> extra page methods (approve, reject...)
 * }
 */
export function crudPage(config) {
    return {
        endpoint: config.endpoint,

        // List state
        items: [],
        meta: null,
        extra: {},
        loading: true,
        page: 1,
        filters: { search: '', ...(config.filters || {}) },

        // Modal + form state
        modalOpen: false,
        saving: false,
        editingId: null,
        form: {},
        errors: {},

        init() {
            // Filters can come from the URL, e.g. /dashboard/stores?status=pending
            const query = new URLSearchParams(window.location.search);
            for (const key of Object.keys(this.filters)) {
                if (query.has(key)) this.filters[key] = query.get(key);
            }

            config.onInit?.call(this);
            this.load();
        },

        /** Only send the filters that have a value: ?search=fash&status=active&page=2 */
        params() {
            const params = { page: this.page };
            for (const [key, value] of Object.entries(this.filters)) {
                if (value !== '' && value !== null && value !== undefined) params[key] = value;
            }
            return params;
        },

        async load(page = null) {
            if (page) this.page = page;
            this.loading = true;
            try {
                const { data } = await window.axios.get(this.endpoint, { params: this.params() });
                this.items = data.data;
                this.meta = data.meta;
                this.extra = data; // e.g. status_counts
            } catch (error) {
                toastError(error);
            } finally {
                this.loading = false;
            }
        },

        applyFilters() {
            this.page = 1;
            this.load();
        },

        setFilter(key, value) {
            this.filters[key] = value;
            this.applyFilters();
        },

        openCreate() {
            this.editingId = null;
            this.form = structuredClone(config.emptyForm || {});
            this.errors = {};
            this.modalOpen = true;
            config.onOpen?.call(this, null);
        },

        openEdit(item) {
            this.editingId = item.id;
            this.form = config.toForm ? config.toForm(item) : { ...item };
            this.errors = {};
            this.modalOpen = true;
            config.onOpen?.call(this, item);
        },

        closeModal() {
            this.modalOpen = false;
        },

        async save() {
            this.saving = true;
            this.errors = {};
            const body = config.toPayload ? config.toPayload(this.form, this.editingId) : this.form;

            try {
                if (this.editingId) {
                    // Files can only be sent with POST: Laravel reads _method=PUT (method spoofing)
                    if (body instanceof FormData) {
                        body.append('_method', 'PUT');
                        await window.axios.post(`${this.endpoint}/${this.editingId}`, body);
                    } else {
                        await window.axios.put(`${this.endpoint}/${this.editingId}`, body);
                    }
                } else {
                    await window.axios.post(this.endpoint, body);
                }

                toast(this.editingId ? 'Changes saved.' : 'Created successfully.');
                this.modalOpen = false;
                this.load();
            } catch (error) {
                if (error?.response?.status === 422) {
                    // Laravel validation errors: { field: ["message"] }
                    this.errors = error.response.data.errors || {};
                    toast('Please fix the highlighted fields.', 'error');
                } else {
                    toastError(error);
                }
            } finally {
                this.saving = false;
            }
        },

        async remove(item, label) {
            const ok = await confirmDialog(`Delete "${label}"?`, 'This action cannot be undone.');
            if (!ok) return;

            try {
                await window.axios.delete(`${this.endpoint}/${item.id}`);
                toast('Deleted successfully.');
                if (this.items.length === 1 && this.page > 1) this.page--;
                this.load();
            } catch (error) {
                toastError(error); // 409 shows our clear message, e.g. "This category has products..."
            }
        },

        /** First validation message of a field, used under each input */
        error(field) {
            return this.errors?.[field]?.[0] || '';
        },

        ...(config.methods || {}),
    };
}

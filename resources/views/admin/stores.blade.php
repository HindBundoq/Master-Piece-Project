<x-admin-layout title="Stores" subtitle="Review applications and manage partner stores">
    <div x-data="storesPage" class="space-y-4">

        {{-- Status tabs with counts --}}
        <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Filter by status">
            <template x-for="tab in [['', 'All'], ['pending', 'Pending'], ['active', 'Active'], ['paused', 'Paused'], ['rejected', 'Rejected']]" :key="tab[0]">
                <button type="button" role="tab" :aria-selected="(filters.status === tab[0]).toString()"
                        class="btn whitespace-nowrap border"
                        :class="filters.status === tab[0] ? 'border-brand bg-brand text-white' : 'border-brand-border bg-white text-brand-ink hover:bg-brand-cream'"
                        @click="setFilter('status', tab[0])">
                    <span x-text="tab[1]"></span>
                    <span class="rounded-full px-2 text-xs"
                          :class="filters.status === tab[0] ? 'bg-white/20' : 'bg-brand-beige'"
                          x-text="tab[0] ? count(tab[0]) : totalCount()"></span>
                </button>
            </template>
        </div>

        {{-- Toolbar --}}
        <div class="card flex flex-col gap-3 p-4 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="search" class="label">Search</label>
                <input id="search" type="search" class="input" placeholder="Store, email, register number or owner"
                       x-model="filters.search" @input.debounce.400ms="applyFilters()">
            </div>
            <div class="md:w-44">
                <label for="plan" class="label">Plan</label>
                <select id="plan" class="input" x-model="filters.plan" @change="applyFilters()">
                    <option value="">All plans</option>
                    <option value="basic">Basic</option>
                    <option value="premium">Premium</option>
                </select>
            </div>
            <button type="button" class="btn-primary" @click="openCreate()">
                <span class="material-symbols-outlined" aria-hidden="true">add</span> New store
            </button>
        </div>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-brand-border">
                    <thead class="bg-brand-cream">
                        <tr>
                            <th class="th">Store</th>
                            <th class="th">Owner</th>
                            <th class="th">Status</th>
                            <th class="th">Plan</th>
                            <th class="th">Commission</th>
                            <th class="th">Products</th>
                            <th class="th">Orders</th>
                            <th class="th text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border">
                        @include('admin.partials.table-state', ['colspan' => 8])
                        <template x-for="store in items" :key="store.id">
                            <tr x-show="!loading">
                                <td class="td">
                                    <p class="font-medium" x-text="store.name"></p>
                                    <p class="text-xs text-brand-muted" x-text="store.email"></p>
                                </td>
                                <td class="td">
                                    <p x-text="store.owner?.name"></p>
                                    <p class="text-xs text-brand-muted" x-text="store.phone"></p>
                                </td>
                                <td class="td"><span class="badge" :class="badgeClass(store.status)" x-text="fmt.label(store.status)"></span></td>
                                <td class="td" x-text="fmt.label(store.plan)"></td>
                                <td class="td" x-text="store.commission_rate ? store.commission_rate + '%' : '—'"></td>
                                <td class="td" x-text="store.products_count"></td>
                                <td class="td" x-text="store.orders_count"></td>
                                <td class="td">
                                    <div class="flex flex-wrap justify-end gap-1">
                                        <template x-if="store.status === 'pending'">
                                            <div class="flex gap-1">
                                                <button type="button" class="btn bg-brand-success px-3 text-white hover:opacity-90" @click="openAction('approve', store)">Approve</button>
                                                <button type="button" class="btn-secondary px-3" @click="openAction('reject', store)">Reject</button>
                                            </div>
                                        </template>
                                        <button type="button" class="btn-icon" x-show="store.status === 'active'" @click="setStatus(store, 'pause')" :aria-label="'Pause ' + store.name" title="Pause">
                                            <span class="material-symbols-outlined">pause_circle</span>
                                        </button>
                                        <button type="button" class="btn-icon" x-show="store.status === 'paused'" @click="setStatus(store, 'activate')" :aria-label="'Activate ' + store.name" title="Activate">
                                            <span class="material-symbols-outlined">play_circle</span>
                                        </button>
                                        <button type="button" class="btn-icon" @click="openEdit(store)" :aria-label="'View or edit ' + store.name" title="View / edit">
                                            <span class="material-symbols-outlined">edit</span>
                                        </button>
                                        <button type="button" class="btn-icon hover:text-brand-error" @click="remove(store, store.name)" :aria-label="'Delete ' + store.name" title="Delete">
                                            <span class="material-symbols-outlined">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination')
        </div>

        {{-- Create / view-edit modal --}}
        <x-admin-modal show="modalOpen" close="closeModal()" title="editingId ? form.name : 'New store'" max-width="max-w-2xl">
            <form @submit.prevent="save()" class="space-y-5" novalidate>

                {{-- Read-only details when editing --}}
                <template x-if="editingId">
                    <div class="rounded-lg bg-brand-cream p-4 text-sm">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="badge" :class="badgeClass(form._status)" x-text="fmt.label(form._status)"></span>
                            <span class="text-brand-muted" x-show="form._reviewer" x-text="'Reviewed by ' + (form._reviewer?.name || '') + ' on ' + fmt.date(form._reviewed_at)"></span>
                        </div>
                        <dl class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div><dt class="text-xs text-brand-muted">Owner</dt><dd x-text="(form._owner?.name || '') + ' · ' + (form._owner?.email || '')"></dd></div>
                            <div><dt class="text-xs text-brand-muted">Free subscription until</dt><dd x-text="fmt.date(form._subscription_free_until)"></dd></div>
                            <div class="sm:col-span-2" x-show="form._application_message"><dt class="text-xs text-brand-muted">Application message</dt><dd x-text="form._application_message"></dd></div>
                            <div class="sm:col-span-2" x-show="form._rejection_reason"><dt class="text-xs text-brand-muted">Rejection reason</dt><dd class="text-brand-error" x-text="form._rejection_reason"></dd></div>
                        </dl>
                    </div>
                </template>

                <fieldset class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <legend class="mb-2 text-sm font-semibold">Store</legend>
                    <div class="sm:col-span-2">
                        <label for="s-name" class="label">Store name *</label>
                        <input id="s-name" type="text" class="input" x-model="form.name" maxlength="150">
                        <p class="field-error" x-show="error('name')" x-text="error('name')"></p>
                    </div>
                    <div>
                        <label for="s-email" class="label">Store email *</label>
                        <input id="s-email" type="email" class="input" x-model="form.email">
                        <p class="field-error" x-show="error('email')" x-text="error('email')"></p>
                    </div>
                    <div>
                        <label for="s-phone" class="label">Phone *</label>
                        <input id="s-phone" type="tel" class="input" x-model="form.phone" placeholder="0791234567">
                        <p class="field-error" x-show="error('phone')" x-text="error('phone')"></p>
                    </div>
                    <div>
                        <label for="s-register" class="label">Commercial register no.</label>
                        <input id="s-register" type="text" class="input" x-model="form.commercial_register_no">
                        <p class="field-error" x-show="error('commercial_register_no')" x-text="error('commercial_register_no')"></p>
                    </div>
                    <template x-if="!editingId || ['active', 'paused'].includes(form._status)">
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label for="s-plan" class="label">Plan *</label>
                                <select id="s-plan" class="input" x-model="form.plan">
                                    <option value="basic">Basic</option>
                                    <option value="premium">Premium</option>
                                </select>
                                <p class="field-error" x-show="error('plan')" x-text="error('plan')"></p>
                            </div>
                            <div>
                                <label for="s-commission" class="label">Commission % *</label>
                                <input id="s-commission" type="number" step="0.01" min="0" max="100" class="input" x-model="form.commission_rate">
                                <p class="field-error" x-show="error('commission_rate')" x-text="error('commission_rate')"></p>
                            </div>
                        </div>
                    </template>
                    <div class="sm:col-span-2">
                        <label for="s-description" class="label">Description</label>
                        <textarea id="s-description" rows="3" class="input" x-model="form.description"></textarea>
                        <p class="field-error" x-show="error('description')" x-text="error('description')"></p>
                    </div>
                </fieldset>

                {{-- Owner account (only when creating) --}}
                <template x-if="!editingId">
                    <fieldset class="grid grid-cols-1 gap-4 border-t border-brand-border pt-4 sm:grid-cols-2">
                        <legend class="mb-2 text-sm font-semibold">Owner account</legend>
                        <div>
                            <label for="o-first" class="label">First name *</label>
                            <input id="o-first" type="text" class="input" x-model="form.owner_first_name">
                            <p class="field-error" x-show="error('owner_first_name')" x-text="error('owner_first_name')"></p>
                        </div>
                        <div>
                            <label for="o-last" class="label">Last name *</label>
                            <input id="o-last" type="text" class="input" x-model="form.owner_last_name">
                            <p class="field-error" x-show="error('owner_last_name')" x-text="error('owner_last_name')"></p>
                        </div>
                        <div>
                            <label for="o-email" class="label">Owner email *</label>
                            <input id="o-email" type="email" class="input" x-model="form.owner_email" autocomplete="off">
                            <p class="field-error" x-show="error('owner_email')" x-text="error('owner_email')"></p>
                        </div>
                        <div>
                            <label for="o-password" class="label">Temporary password *</label>
                            <input id="o-password" type="password" class="input" x-model="form.owner_password" autocomplete="new-password">
                            <p class="mt-1 text-xs text-brand-muted">At least 8 characters</p>
                            <p class="field-error" x-show="error('owner_password')" x-text="error('owner_password')"></p>
                        </div>
                    </fieldset>
                </template>

                <div class="flex justify-end gap-2 border-t border-brand-border pt-4">
                    <button type="button" class="btn-secondary" @click="closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary" :disabled="saving">
                        <span x-show="saving" class="material-symbols-outlined animate-spin" aria-hidden="true">progress_activity</span>
                        <span x-text="editingId ? 'Save changes' : 'Create store'"></span>
                    </button>
                </div>
            </form>
        </x-admin-modal>

        {{-- Approve / reject modal --}}
        <x-admin-modal show="actionOpen" close="actionOpen = false" title="(actionType === 'approve' ? 'Approve ' : 'Reject ') + (actionStore?.name || '')">
            <form @submit.prevent="submitAction()" class="space-y-4" novalidate>
                <template x-if="actionType === 'approve'">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="a-plan" class="label">Plan *</label>
                            <select id="a-plan" class="input" x-model="actionForm.plan">
                                <option value="basic">Basic</option>
                                <option value="premium">Premium</option>
                            </select>
                            <p class="field-error" x-show="actionErrors.plan" x-text="actionErrors.plan?.[0]"></p>
                        </div>
                        <div>
                            <label for="a-commission" class="label">Commission % *</label>
                            <input id="a-commission" type="number" step="0.01" min="0" max="100" class="input" x-model="actionForm.commission_rate">
                            <p class="field-error" x-show="actionErrors.commission_rate" x-text="actionErrors.commission_rate?.[0]"></p>
                        </div>
                        <p class="col-span-2 text-sm text-brand-muted">The store gets {{ config('togift.free_months_for_new_stores') }} months without subscription and pays commission only on sales.</p>
                    </div>
                </template>
                <template x-if="actionType === 'reject'">
                    <div>
                        <label for="a-reason" class="label">Reason (shown to the store) *</label>
                        <textarea id="a-reason" rows="3" class="input" x-model="actionForm.rejection_reason"></textarea>
                        <p class="field-error" x-show="actionErrors.rejection_reason" x-text="actionErrors.rejection_reason?.[0]"></p>
                    </div>
                </template>
                <div class="flex justify-end gap-2 border-t border-brand-border pt-4">
                    <button type="button" class="btn-secondary" @click="actionOpen = false">Cancel</button>
                    <button type="submit" :disabled="actionSaving"
                            :class="actionType === 'approve' ? 'btn-primary' : 'btn-danger'"
                            x-text="actionType === 'approve' ? 'Approve store' : 'Reject application'"></button>
                </div>
            </form>
        </x-admin-modal>
    </div>
</x-admin-layout>

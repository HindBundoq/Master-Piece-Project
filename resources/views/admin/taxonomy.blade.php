{{--
    One view for Categories AND Occasions (same fields).
    Variables come from routes/web.php: $title, $singular, $endpoint, $subtitle
--}}
<x-admin-layout :title="$title" :subtitle="$subtitle">
    <div x-data="taxonomyPage(@js($endpoint))" class="space-y-4">

        {{-- Toolbar --}}
        <div class="card flex flex-col gap-3 p-4 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="search" class="label">Search</label>
                <input id="search" type="search" class="input" placeholder="English or Arabic name"
                       x-model="filters.search" @input.debounce.400ms="applyFilters()">
            </div>
            <div class="md:w-48">
                <label for="is_active" class="label">Status</label>
                <select id="is_active" class="input" x-model="filters.is_active" @change="applyFilters()">
                    <option value="">All</option>
                    <option value="1">Active</option>
                    <option value="0">Hidden</option>
                </select>
            </div>
            <button type="button" class="btn-primary" @click="openCreate()">
                <span class="material-symbols-outlined" aria-hidden="true">add</span> New {{ $singular }}
            </button>
        </div>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-brand-border">
                    <thead class="bg-brand-cream">
                        <tr>
                            <th class="th">Icon</th>
                            <th class="th">English name</th>
                            <th class="th">Arabic name</th>
                            <th class="th">Products</th>
                            <th class="th">Order</th>
                            <th class="th">Visible</th>
                            <th class="th text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border">
                        @include('admin.partials.table-state', ['colspan' => 7])
                        <template x-for="item in items" :key="item.id">
                            <tr x-show="!loading">
                                <td class="td"><span class="material-symbols-outlined rounded-lg bg-brand-beige p-2 text-brand" aria-hidden="true" x-text="item.icon || 'label'"></span></td>
                                <td class="td font-medium" x-text="item.name_en"></td>
                                <td class="td" dir="rtl" lang="ar" x-text="item.name_ar"></td>
                                <td class="td" x-text="item.products_count"></td>
                                <td class="td" x-text="item.sort_order"></td>
                                <td class="td">
                                    <button type="button" role="switch" :aria-checked="item.is_active.toString()"
                                            :aria-label="'Visible: ' + item.name_en"
                                            class="relative inline-flex h-6 w-11 items-center rounded-full transition"
                                            :class="item.is_active ? 'bg-brand-success' : 'bg-gray-300'"
                                            @click="toggleActive(item)">
                                        <span class="inline-block h-5 w-5 rounded-full bg-white shadow transition" :class="item.is_active ? 'translate-x-5' : 'translate-x-0.5'"></span>
                                    </button>
                                </td>
                                <td class="td">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" class="btn-icon" @click="openEdit(item)" :aria-label="'Edit ' + item.name_en">
                                            <span class="material-symbols-outlined">edit</span>
                                        </button>
                                        <button type="button" class="btn-icon hover:text-brand-error" @click="remove(item, item.name_en)" :aria-label="'Delete ' + item.name_en">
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

        {{-- Create / edit modal --}}
        <x-admin-modal show="modalOpen" close="closeModal()" title="editingId ? 'Edit {{ $singular }}' : 'New {{ $singular }}'">
            <form @submit.prevent="save()" class="space-y-4" novalidate>
                <div>
                    <label for="f-name-en" class="label">English name *</label>
                    <input id="f-name-en" type="text" class="input" x-model="form.name_en" maxlength="100" required>
                    <p class="field-error" x-show="error('name_en')" x-text="error('name_en')"></p>
                </div>
                <div>
                    <label for="f-name-ar" class="label">Arabic name *</label>
                    <input id="f-name-ar" type="text" class="input" dir="rtl" lang="ar" x-model="form.name_ar" maxlength="100" required>
                    <p class="field-error" x-show="error('name_ar')" x-text="error('name_ar')"></p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="f-icon" class="label">Icon</label>
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined rounded-lg bg-brand-beige p-2 text-brand" aria-hidden="true" x-text="form.icon || 'label'"></span>
                            <input id="f-icon" type="text" class="input" x-model="form.icon" placeholder="e.g. cake">
                        </div>
                        <p class="mt-1 text-xs text-brand-muted">Material Symbols name</p>
                        <p class="field-error" x-show="error('icon')" x-text="error('icon')"></p>
                    </div>
                    <div>
                        <label for="f-order" class="label">Display order</label>
                        <input id="f-order" type="number" min="0" class="input" x-model.number="form.sort_order">
                        <p class="field-error" x-show="error('sort_order')" x-text="error('sort_order')"></p>
                    </div>
                </div>
                <label class="flex min-h-[44px] items-center gap-2 text-sm">
                    <input type="checkbox" class="rounded border-brand-border text-brand focus:ring-brand" x-model="form.is_active">
                    Visible on the website
                </label>
                <div class="flex justify-end gap-2 border-t border-brand-border pt-4">
                    <button type="button" class="btn-secondary" @click="closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary" :disabled="saving">
                        <span x-show="saving" class="material-symbols-outlined animate-spin" aria-hidden="true">progress_activity</span>
                        <span x-text="editingId ? 'Save changes' : 'Create'"></span>
                    </button>
                </div>
            </form>
        </x-admin-modal>
    </div>
</x-admin-layout>

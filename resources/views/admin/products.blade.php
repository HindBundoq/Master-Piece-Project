<x-admin-layout title="Products" subtitle="Partner store products, their occasions and featured placement">
    <div x-data="productsPage" class="space-y-4">

        {{-- Filters --}}
        <div class="card grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 xl:items-end">
            <div class="sm:col-span-2 xl:col-span-2">
                <label for="search" class="label">Search</label>
                <input id="search" type="search" class="input" placeholder="Product name"
                       x-model="filters.search" @input.debounce.400ms="applyFilters()">
            </div>
            <div>
                <label for="f-store" class="label">Store</label>
                <select id="f-store" class="input" x-model="filters.store_id" @change="applyFilters()">
                    <option value="">All stores</option>
                    <template x-for="s in options.stores" :key="s.id"><option :value="s.id" x-text="s.name"></option></template>
                </select>
            </div>
            <div>
                <label for="f-category" class="label">Category</label>
                <select id="f-category" class="input" x-model="filters.category_id" @change="applyFilters()">
                    <option value="">All categories</option>
                    <template x-for="c in options.categories" :key="c.id"><option :value="c.id" x-text="c.name_en"></option></template>
                </select>
            </div>
            <div>
                <label for="f-occasion" class="label">Occasion</label>
                <select id="f-occasion" class="input" x-model="filters.occasion_id" @change="applyFilters()">
                    <option value="">All occasions</option>
                    <template x-for="o in options.occasions" :key="o.id"><option :value="o.id" x-text="o.name_en"></option></template>
                </select>
            </div>
            <div>
                <label for="f-sort" class="label">Sort by</label>
                <select id="f-sort" class="input" x-model="filters.sort" @change="applyFilters()">
                    <option value="newest">Newest</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                    <option value="name">Name</option>
                </select>
            </div>
            <button type="button" class="btn-primary" @click="openCreate()">
                <span class="material-symbols-outlined" aria-hidden="true">add</span> New product
            </button>
            <div class="flex flex-wrap gap-4 sm:col-span-2 lg:col-span-4 xl:col-span-7">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" class="rounded border-brand-border text-brand focus:ring-brand"
                           :checked="filters.featured === '1'" @change="setFilter('featured', $event.target.checked ? '1' : '')">
                    Featured only
                </label>
                <label class="flex items-center gap-2 text-sm">
                    Visibility
                    <select class="input w-36 py-1" x-model="filters.is_active" @change="applyFilters()" aria-label="Visibility">
                        <option value="">All</option>
                        <option value="1">Visible</option>
                        <option value="0">Hidden</option>
                    </select>
                </label>
            </div>
        </div>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-brand-border">
                    <thead class="bg-brand-cream">
                        <tr>
                            <th class="th">Product</th>
                            <th class="th">Store</th>
                            <th class="th">Category</th>
                            <th class="th">Occasions</th>
                            <th class="th">Price</th>
                            <th class="th">Stock</th>
                            <th class="th">Status</th>
                            <th class="th text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border">
                        @include('admin.partials.table-state', ['colspan' => 8])
                        <template x-for="product in items" :key="product.id">
                            <tr x-show="!loading">
                                <td class="td">
                                    <div class="flex items-center gap-3">
                                        <img :src="product.image_url || PLACEHOLDER_IMAGE" :alt="product.name" class="h-12 w-12 flex-none rounded-lg object-cover">
                                        <div class="min-w-0">
                                            <p class="max-w-[16rem] truncate font-medium" x-text="product.name"></p>
                                            <span x-show="product.is_featured" class="badge mt-1 bg-amber-100 text-amber-800">★ Featured</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="td">
                                    <span x-text="product.store?.name"></span>
                                    <span x-show="product.store?.status === 'paused'" class="badge ms-1 bg-gray-200 text-gray-700">paused</span>
                                </td>
                                <td class="td" x-text="product.category?.name_en"></td>
                                <td class="td">
                                    <div class="flex max-w-[14rem] flex-wrap gap-1">
                                        <template x-for="o in product.occasions" :key="o.id">
                                            <span class="badge bg-brand-beige text-brand-ink" x-text="o.name_en"></span>
                                        </template>
                                    </div>
                                </td>
                                <td class="td whitespace-nowrap font-medium" x-text="fmt.money(product.price)"></td>
                                <td class="td" :class="product.stock_quantity === 0 ? 'text-brand-error font-medium' : ''" x-text="product.stock_quantity"></td>
                                <td class="td"><span class="badge" :class="product.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700'" x-text="product.is_active ? 'Visible' : 'Hidden'"></span></td>
                                <td class="td">
                                    <div class="flex justify-end gap-1">
                                        <button type="button" class="btn-icon" @click="openEdit(product)" :aria-label="'Edit ' + product.name">
                                            <span class="material-symbols-outlined">edit</span>
                                        </button>
                                        <button type="button" class="btn-icon hover:text-brand-error" @click="remove(product, product.name)" :aria-label="'Delete ' + product.name">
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
        <x-admin-modal show="modalOpen" close="closeModal()" title="editingId ? 'Edit product' : 'New product'" max-width="max-w-3xl">
            <form @submit.prevent="save()" class="space-y-5" novalidate>
                <div class="grid grid-cols-1 gap-5 md:grid-cols-3">

                    {{-- Image --}}
                    <div>
                        <span class="label">Photo <span x-show="!editingId">*</span></span>
                        <img :src="form._preview || PLACEHOLDER_IMAGE" alt="Product photo preview" class="aspect-square w-full rounded-lg border border-brand-border object-cover">
                        <label class="btn-secondary mt-2 w-full cursor-pointer">
                            <span class="material-symbols-outlined" aria-hidden="true">upload</span>
                            <span x-text="form._preview ? 'Change photo' : 'Upload photo'"></span>
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickImage($event)">
                        </label>
                        <p class="mt-1 text-xs text-brand-muted">JPG, PNG or WEBP, max 2 MB</p>
                        <p class="field-error" x-show="error('image')" x-text="error('image')"></p>
                    </div>

                    {{-- Fields --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:col-span-2">
                        <div class="sm:col-span-2">
                            <label for="p-name" class="label">Product name *</label>
                            <input id="p-name" type="text" class="input" x-model="form.name" maxlength="200">
                            <p class="field-error" x-show="error('name')" x-text="error('name')"></p>
                        </div>
                        <div>
                            <label for="p-store" class="label">Store *</label>
                            <select id="p-store" class="input" x-model="form.store_id">
                                <option value="">Choose a store</option>
                                <template x-for="s in options.stores" :key="s.id"><option :value="s.id" x-text="s.name" :selected="Number(form.store_id) === s.id"></option></template>
                            </select>
                            <p class="field-error" x-show="error('store_id')" x-text="error('store_id')"></p>
                        </div>
                        <div>
                            <label for="p-category" class="label">Category *</label>
                            <select id="p-category" class="input" x-model="form.category_id">
                                <option value="">Choose a category</option>
                                <template x-for="c in options.categories" :key="c.id"><option :value="c.id" x-text="c.name_en" :selected="Number(form.category_id) === c.id"></option></template>
                            </select>
                            <p class="field-error" x-show="error('category_id')" x-text="error('category_id')"></p>
                        </div>
                        <div>
                            <label for="p-price" class="label">Price (JOD) *</label>
                            <input id="p-price" type="number" step="0.001" min="0" class="input" x-model="form.price" placeholder="0.000">
                            <p class="field-error" x-show="error('price')" x-text="error('price')"></p>
                        </div>
                        <div>
                            <label for="p-stock" class="label">Stock</label>
                            <input id="p-stock" type="number" min="0" class="input" x-model.number="form.stock_quantity">
                            <p class="field-error" x-show="error('stock_quantity')" x-text="error('stock_quantity')"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <label for="p-description" class="label">Description</label>
                            <textarea id="p-description" rows="3" class="input" x-model="form.description"></textarea>
                            <p class="field-error" x-show="error('description')" x-text="error('description')"></p>
                        </div>
                    </div>
                </div>

                {{-- Occasions (many-to-many) --}}
                <fieldset>
                    <legend class="label">Good for these occasions</legend>
                    <div class="flex flex-wrap gap-2">
                        <template x-for="o in options.occasions" :key="o.id">
                            <button type="button" class="btn border px-3"
                                    :aria-pressed="form.occasion_ids.includes(o.id).toString()"
                                    :class="form.occasion_ids.includes(o.id) ? 'border-brand bg-brand text-white' : 'border-brand-border bg-white text-brand-ink hover:bg-brand-cream'"
                                    @click="toggleOccasion(o.id)">
                                <span class="material-symbols-outlined" aria-hidden="true" x-text="o.icon || 'label'"></span>
                                <span x-text="o.name_en"></span>
                            </button>
                        </template>
                    </div>
                    <p class="field-error" x-show="occasionsError()" x-text="occasionsError()"></p>
                </fieldset>

                <div class="grid grid-cols-1 gap-4 border-t border-brand-border pt-4 sm:grid-cols-2">
                    <label class="flex min-h-[44px] items-center gap-2 text-sm">
                        <input type="checkbox" class="rounded border-brand-border text-brand focus:ring-brand" x-model="form.is_active">
                        Visible on the website
                    </label>
                    <div>
                        <label for="p-featured" class="label">Featured until (paid placement)</label>
                        <input id="p-featured" type="datetime-local" class="input" x-model="form.featured_until">
                        <p class="mt-1 text-xs text-brand-muted">Empty = not featured. It stops automatically at this date.</p>
                        <p class="field-error" x-show="error('featured_until')" x-text="error('featured_until')"></p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-brand-border pt-4">
                    <button type="button" class="btn-secondary" @click="closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary" :disabled="saving">
                        <span x-show="saving" class="material-symbols-outlined animate-spin" aria-hidden="true">progress_activity</span>
                        <span x-text="editingId ? 'Save changes' : 'Create product'"></span>
                    </button>
                </div>
            </form>
        </x-admin-modal>
    </div>
</x-admin-layout>

<x-admin-layout title="Members" subtitle="People using ToGift (read-only)">
    <div x-data="usersPage" class="space-y-4">

        <div class="card flex flex-col gap-3 p-4 md:flex-row md:items-end">
            <div class="flex-1">
                <label for="search" class="label">Search</label>
                <input id="search" type="search" class="input" placeholder="Name, @username or email"
                       x-model="filters.search" @input.debounce.400ms="applyFilters()">
            </div>
            <div class="md:w-48">
                <label for="role" class="label">Role</label>
                <select id="role" class="input" x-model="filters.role" @change="applyFilters()">
                    <option value="">All roles</option>
                    <option value="user">Members</option>
                    <option value="store_owner">Store owners</option>
                    <option value="admin">Admins</option>
                </select>
            </div>
        </div>

        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-brand-border">
                    <thead class="bg-brand-cream">
                        <tr>
                            <th class="th">Name</th>
                            <th class="th">Email</th>
                            <th class="th">Phone</th>
                            <th class="th">Role</th>
                            <th class="th">Wishlist</th>
                            <th class="th">Orders</th>
                            <th class="th">Followers</th>
                            <th class="th">Joined</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border">
                        @include('admin.partials.table-state', ['colspan' => 8])
                        <template x-for="user in items" :key="user.id">
                            <tr x-show="!loading">
                                <td class="td">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-9 w-9 flex-none items-center justify-center rounded-full bg-brand-beige font-semibold text-brand" aria-hidden="true" x-text="user.first_name.charAt(0)"></span>
                                        <div>
                                            <p class="font-medium" x-text="user.name"></p>
                                            <p class="text-xs text-brand-muted" x-text="'@' + user.username"></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="td" x-text="user.email"></td>
                                <td class="td whitespace-nowrap" x-text="user.phone || '—'"></td>
                                <td class="td">
                                    <span class="badge" :class="badgeClass(user.role)" x-text="fmt.label(user.role)"></span>
                                    <p x-show="user.store" class="mt-1 text-xs text-brand-muted" x-text="user.store?.name"></p>
                                </td>
                                <td class="td" x-text="user.wishlist_items_count"></td>
                                <td class="td" x-text="user.orders_count"></td>
                                <td class="td" x-text="user.followers_count"></td>
                                <td class="td whitespace-nowrap" x-text="fmt.date(user.created_at)"></td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination')
        </div>
    </div>
</x-admin-layout>

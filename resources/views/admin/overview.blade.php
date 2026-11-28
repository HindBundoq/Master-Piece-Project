<x-admin-layout title="Overview" subtitle="What is happening on ToGift today">
    <div x-data="overviewPage" class="space-y-6">

        {{-- Loading --}}
        <div x-show="loading" class="card p-10 text-center text-sm text-brand-muted">
            <span class="material-symbols-outlined animate-spin align-middle" aria-hidden="true">progress_activity</span>
            Loading statistics...
        </div>

        <template x-if="stats">
            <div class="space-y-6">

                {{-- KPI cards --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="card p-5">
                        <p class="text-sm text-brand-muted">Sales through ToGift</p>
                        <p class="mt-2 text-2xl font-bold" x-text="fmt.money(stats.money.sales_total)"></p>
                        <p class="mt-1 text-xs text-brand-muted">All orders except cancelled</p>
                    </div>
                    <div class="card p-5">
                        <p class="text-sm text-brand-muted">ToGift commission</p>
                        <p class="mt-2 text-2xl font-bold text-brand" x-text="fmt.money(stats.money.commission_total)"></p>
                        <p class="mt-1 text-xs text-brand-muted">Store commission on product prices</p>
                    </div>
                    <div class="card p-5">
                        <p class="text-sm text-brand-muted">Group gifting collected</p>
                        <p class="mt-2 text-2xl font-bold" x-text="fmt.money(stats.money.group_gifting_total)"></p>
                        <p class="mt-1 text-xs text-brand-muted">Paid contributions (nuqoot)</p>
                    </div>
                    <a href="{{ route('admin.stores') }}?status=pending" class="card block p-5 transition hover:border-brand">
                        <p class="text-sm text-brand-muted">Store applications</p>
                        <p class="mt-2 text-2xl font-bold" x-text="stats.counts.pending_stores"></p>
                        <p class="mt-1 text-xs font-medium text-brand">Waiting for review →</p>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
                    <template x-for="item in [
                        ['Members', stats.counts.members, 'group'],
                        ['Active stores', stats.counts.active_stores, 'storefront'],
                        ['Products', stats.counts.products, 'redeem'],
                        ['Categories', stats.counts.categories, 'category'],
                        ['Occasions', stats.counts.occasions, 'celebration'],
                        ['Open orders', stats.counts.open_orders, 'local_shipping'],
                    ]" :key="item[0]">
                        <div class="card flex items-center gap-3 p-4">
                            <span class="material-symbols-outlined rounded-lg bg-brand-beige p-2 text-brand" aria-hidden="true" x-text="item[2]"></span>
                            <div>
                                <p class="text-xl font-bold" x-text="fmt.number(item[1])"></p>
                                <p class="text-xs text-brand-muted" x-text="item[0]"></p>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                    {{-- Orders by status --}}
                    <div class="card p-5">
                        <h2 class="font-semibold">Orders by status</h2>
                        <div class="mt-4 space-y-3">
                            <template x-for="status in ['paid', 'preparing', 'handed_to_delivery', 'delivered', 'cancelled']" :key="status">
                                <div>
                                    <div class="mb-1 flex justify-between text-sm">
                                        <span x-text="fmt.label(status)"></span>
                                        <span class="font-medium" x-text="stats.orders_by_status[status] || 0"></span>
                                    </div>
                                    <div class="h-2 rounded-full bg-brand-beige">
                                        <div class="h-2 rounded-full bg-brand" :style="{ width: barWidth(stats.orders_by_status[status] || 0) }"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Recent store applications --}}
                    <div class="card p-5 xl:col-span-2">
                        <div class="flex items-center justify-between">
                            <h2 class="font-semibold">New store applications</h2>
                            <a href="{{ route('admin.stores') }}?status=pending" class="text-sm font-medium text-brand hover:underline">Review all</a>
                        </div>
                        <ul class="mt-4 divide-y divide-brand-border">
                            <template x-for="store in stats.recent.store_applications" :key="store.id">
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium" x-text="store.name"></p>
                                        <p class="truncate text-xs text-brand-muted" x-text="(store.owner?.name || '') + ' · applied ' + fmt.date(store.created_at)"></p>
                                    </div>
                                    <span class="badge" :class="badgeClass(store.status)" x-text="fmt.label(store.status)"></span>
                                </li>
                            </template>
                            <li x-show="stats.recent.store_applications.length === 0" class="py-3 text-sm text-brand-muted">No applications waiting. 🎉</li>
                        </ul>
                    </div>
                </div>

                {{-- Recent orders --}}
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4">
                        <h2 class="font-semibold">Recent orders</h2>
                        <a href="{{ route('admin.orders') }}" class="text-sm font-medium text-brand hover:underline">All orders</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-brand-border">
                            <thead class="bg-brand-cream">
                                <tr>
                                    <th class="th">Order</th>
                                    <th class="th">Gift</th>
                                    <th class="th">Recipient</th>
                                    <th class="th">Total</th>
                                    <th class="th">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-brand-border">
                                <template x-for="order in stats.recent.orders" :key="order.id">
                                    <tr>
                                        <td class="td font-medium" x-text="order.order_number"></td>
                                        <td class="td" x-text="order.product_name"></td>
                                        <td class="td" x-text="order.recipient_name"></td>
                                        <td class="td" x-text="fmt.money(order.total)"></td>
                                        <td class="td"><span class="badge" :class="badgeClass(order.status)" x-text="fmt.label(order.status)"></span></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Recent products --}}
                <div class="card p-5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold">Latest products</h2>
                        <a href="{{ route('admin.products') }}" class="text-sm font-medium text-brand hover:underline">All products</a>
                    </div>
                    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        <template x-for="product in stats.recent.products" :key="product.id">
                            <div class="flex items-center gap-3 lg:flex-col lg:items-start">
                                <img :src="product.image_url || PLACEHOLDER_IMAGE" :alt="product.name" class="h-14 w-14 rounded-lg object-cover lg:h-24 lg:w-full">
                                <div class="min-w-0">
                                    <p class="line-clamp-2 text-sm font-medium" x-text="product.name"></p>
                                    <p class="text-xs text-brand-muted" x-text="(product.store?.name || '') + ' · ' + fmt.money(product.price)"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-admin-layout>

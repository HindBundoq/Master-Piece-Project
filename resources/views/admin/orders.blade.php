<x-admin-layout title="Orders" subtitle="Follow every gift from payment to delivery">
    <div x-data="ordersPage" class="space-y-4">

        {{-- Status tabs --}}
        <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Filter by status">
            <template x-for="tab in [['', 'All'], ['paid', 'Paid'], ['preparing', 'Preparing'], ['handed_to_delivery', 'With delivery'], ['delivered', 'Delivered'], ['cancelled', 'Cancelled']]" :key="tab[0]">
                <button type="button" role="tab" :aria-selected="(filters.status === tab[0]).toString()"
                        class="btn whitespace-nowrap border"
                        :class="filters.status === tab[0] ? 'border-brand bg-brand text-white' : 'border-brand-border bg-white text-brand-ink hover:bg-brand-cream'"
                        @click="setFilter('status', tab[0])">
                    <span x-text="tab[1]"></span>
                    <span class="rounded-full px-2 text-xs" :class="filters.status === tab[0] ? 'bg-white/20' : 'bg-brand-beige'"
                          x-text="tab[0] ? count(tab[0]) : totalCount()"></span>
                </button>
            </template>
        </div>

        {{-- Filters --}}
        <div class="card grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div>
                <label for="search" class="label">Search</label>
                <input id="search" type="search" class="input" placeholder="Order number, recipient or gift"
                       x-model="filters.search" @input.debounce.400ms="applyFilters()">
            </div>
            <div>
                <label for="type" class="label">Type</label>
                <select id="type" class="input" x-model="filters.type" @change="applyFilters()">
                    <option value="">All types</option>
                    <option value="direct">Direct gift</option>
                    <option value="wishlist_full">Wishlist (full)</option>
                    <option value="group_gift">Group gift</option>
                </select>
            </div>
            <div>
                <label for="from" class="label">From</label>
                <input id="from" type="date" class="input" x-model="filters.from" @change="applyFilters()">
            </div>
            <div>
                <label for="to" class="label">To</label>
                <input id="to" type="date" class="input" x-model="filters.to" @change="applyFilters()">
            </div>
        </div>

        {{-- Table --}}
        <div class="card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-brand-border">
                    <thead class="bg-brand-cream">
                        <tr>
                            <th class="th">Order</th>
                            <th class="th">Gift</th>
                            <th class="th">Store</th>
                            <th class="th">Type</th>
                            <th class="th">Recipient</th>
                            <th class="th">Total</th>
                            <th class="th">Status</th>
                            <th class="th">Date</th>
                            <th class="th text-end">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-brand-border">
                        @include('admin.partials.table-state', ['colspan' => 9])
                        <template x-for="order in items" :key="order.id">
                            <tr x-show="!loading">
                                <td class="td whitespace-nowrap font-medium" x-text="order.order_number"></td>
                                <td class="td" x-text="order.product_name"></td>
                                <td class="td" x-text="order.store?.name"></td>
                                <td class="td" x-text="fmt.label(order.type)"></td>
                                <td class="td" x-text="order.recipient_name"></td>
                                <td class="td whitespace-nowrap" x-text="fmt.money(order.total)"></td>
                                <td class="td"><span class="badge" :class="badgeClass(order.status)" x-text="fmt.label(order.status)"></span></td>
                                <td class="td whitespace-nowrap" x-text="fmt.date(order.created_at)"></td>
                                <td class="td text-end">
                                    <button type="button" class="btn-icon" @click="openDetail(order)" :aria-label="'Open order ' + order.order_number">
                                        <span class="material-symbols-outlined">visibility</span>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            @include('admin.partials.pagination')
        </div>

        {{-- Order details --}}
        <x-admin-modal show="detailOpen" close="detailOpen = false" title="'Order ' + (detail?.order_number || '')" max-width="max-w-2xl">
            <template x-if="detail">
                <div class="space-y-5 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge" :class="badgeClass(detail.status)" x-text="fmt.label(detail.status)"></span>
                        <span class="badge bg-brand-beige text-brand-ink" x-text="fmt.label(detail.type)"></span>
                        <span x-show="detail.is_anonymous" class="badge bg-brand-ai/10 text-brand-ai">Anonymous gift</span>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-lg bg-brand-cream p-4">
                            <h3 class="mb-2 font-semibold">Gift</h3>
                            <p x-text="detail.product_name"></p>
                            <p class="text-brand-muted" x-text="detail.store?.name"></p>
                            <p class="mt-2" x-show="detail.wrapping_name" x-text="'Wrapping: ' + detail.wrapping_name"></p>
                            <p class="mt-2 italic" x-show="detail.gift_message" x-text="'“' + detail.gift_message + '”'"></p>
                        </div>
                        <div class="rounded-lg bg-brand-cream p-4">
                            <h3 class="mb-2 font-semibold">Delivery</h3>
                            <p x-text="detail.recipient_name"></p>
                            <p class="text-brand-muted" x-text="detail.recipient_phone"></p>
                            <p x-text="fmt.label(detail.delivery_zone) + (detail.address_area ? ' · ' + detail.address_area : '')"></p>
                            <p class="text-brand-muted" x-text="detail.address_details"></p>
                            <p x-show="detail.courier_contacts_recipient" class="mt-2 font-medium text-brand">The courier will call the recipient for the address.</p>
                        </div>
                        <div class="rounded-lg bg-brand-cream p-4">
                            <h3 class="mb-2 font-semibold">Paid by</h3>
                            <p x-text="detail.buyer ? detail.buyer.name + ' · ' + detail.buyer.email : (detail.type === 'group_gift' ? 'Friends (group gift)' : (detail.guest_name || 'Guest'))"></p>
                            <p class="text-brand-muted" x-text="'Payment: ' + fmt.label(detail.payment_status || 'contributions')"></p>
                        </div>
                        <div class="rounded-lg bg-brand-cream p-4">
                            <h3 class="mb-2 font-semibold">Amount</h3>
                            <dl class="space-y-1">
                                <div class="flex justify-between"><dt>Product</dt><dd x-text="fmt.money(detail.subtotal)"></dd></div>
                                <div class="flex justify-between"><dt>Wrapping</dt><dd x-text="fmt.money(detail.wrapping_fee)"></dd></div>
                                <div class="flex justify-between"><dt>Delivery</dt><dd x-text="fmt.money(detail.delivery_fee)"></dd></div>
                                <div class="flex justify-between border-t border-brand-border pt-1 font-semibold"><dt>Total</dt><dd x-text="fmt.money(detail.total)"></dd></div>
                            </dl>
                        </div>
                    </div>

                    {{-- Timeline --}}
                    <div>
                        <h3 class="mb-3 font-semibold">Timeline</h3>
                        <ol class="space-y-3">
                            <template x-for="step in timeline(detail)" :key="step.label">
                                <li class="flex items-center gap-3">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-full"
                                          :class="step.at ? 'bg-brand-success text-white' : 'bg-brand-beige text-brand-muted'">
                                        <span class="material-symbols-outlined !text-base" aria-hidden="true" x-text="step.at ? 'check' : 'schedule'"></span>
                                    </span>
                                    <span class="flex-1" x-text="step.label"></span>
                                    <span class="text-brand-muted" x-text="fmt.datetime(step.at)"></span>
                                </li>
                            </template>
                            <li x-show="detail.timeline.cancelled_at" class="flex items-center gap-3 text-brand-error">
                                <span class="material-symbols-outlined" aria-hidden="true">cancel</span>
                                <span class="flex-1" x-text="'Cancelled: ' + (detail.cancel_reason || '')"></span>
                                <span x-text="fmt.datetime(detail.timeline.cancelled_at)"></span>
                            </li>
                        </ol>
                    </div>

                    {{-- Next status --}}
                    <div x-show="nextStatuses(detail).length" class="space-y-3 border-t border-brand-border pt-4">
                        <h3 class="font-semibold">Update status</h3>
                        <div x-show="nextStatuses(detail).includes('cancelled')">
                            <label for="cancel-reason" class="label">Cancel reason (needed only to cancel)</label>
                            <input id="cancel-reason" type="text" class="input" x-model="cancelReason" maxlength="255">
                            <p class="field-error" x-show="cancelError" x-text="cancelError"></p>
                        </div>
                        <div class="flex flex-wrap justify-end gap-2">
                            <template x-for="status in nextStatuses(detail)" :key="status">
                                <button type="button" :disabled="statusSaving"
                                        :class="status === 'cancelled' ? 'btn-danger' : 'btn-primary'"
                                        @click="changeStatus(status)"
                                        x-text="status === 'cancelled' ? 'Cancel order' : 'Mark as ' + fmt.label(status).toLowerCase()"></button>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </x-admin-modal>
    </div>
</x-admin-layout>

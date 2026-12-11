<script setup>
import AppLayout from '@/Layouts/AppLayout.vue'
import { Head, Link } from '@inertiajs/vue3'

defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentOrders: {
        type: Array,
        default: () => [],
    },
})

const money = (amount) => {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
    }).format(Number(amount || 0))
}

const date = (value) => {
    return new Date(value).toLocaleDateString('en-PH', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    })
}
</script>

<template>
    <Head title="Customer Dashboard" />

    <AppLayout title="Dashboard">
        <div class="mx-auto max-w-6xl space-y-6">
            <section class="rounded-3xl !bg-blue-800 p-6 !text-white shadow-sm sm:p-8 dark:!bg-slate-900 dark:ring-1 dark:ring-slate-700">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-100">
                    NEMChow AI
                </p>
                <h1 class="mt-2 text-2xl font-black text-white sm:text-3xl">
                    Customer Dashboard
                </h1>
                <p class="mt-2 max-w-xl text-sm text-blue-100">
                    Manage your account, follow your orders, and discover food
                    from campus stores.
                </p>

                <div class="mt-6 flex flex-wrap gap-3">
                    <Link
                        :href="route('stores.index')"
                        class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-blue-700 transition hover:bg-blue-50"
                    >
                        Browse Stores
                    </Link>
                    <Link
                        :href="route('orders.index')"
                        class="rounded-xl border border-white/50 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10"
                    >
                        My Order History
                    </Link>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Total Orders</p>
                    <p class="mt-2 text-3xl font-black text-slate-900 dark:text-white">
                        {{ stats.totalOrders }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Active Orders</p>
                    <p class="mt-2 text-3xl font-black text-blue-700 dark:text-blue-400">
                        {{ stats.activeOrders }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Completed Orders</p>
                    <p class="mt-2 text-3xl font-black text-emerald-700 dark:text-emerald-400">
                        {{ stats.completedOrders }}
                    </p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Paid Total</p>
                    <p class="mt-2 break-words text-2xl font-black text-slate-900 dark:text-white">
                        {{ money(stats.totalSpent) }}
                    </p>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-5 dark:border-slate-700">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 dark:text-white">
                            Recent Orders
                        </h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            Your five most recent orders
                        </p>
                    </div>
                    <Link
                        :href="route('orders.index')"
                        class="text-sm font-bold text-blue-700 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
                    >
                        View All
                    </Link>
                </div>

                <div v-if="recentOrders.length" class="divide-y divide-slate-100 dark:divide-slate-700">
                    <div
                        v-for="order in recentOrders"
                        :key="order.id"
                        class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0">
                            <p class="truncate font-bold text-slate-900 dark:text-white">
                                {{ order.order_number }}
                            </p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                                {{ order.store?.name || 'Store' }} | {{ date(order.created_at) }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                            <div class="text-left sm:text-right">
                                <p class="font-bold text-slate-900 dark:text-white">
                                    {{ money(order.total_amount) }}
                                </p>
                                <p class="text-xs font-bold uppercase text-slate-500 dark:text-slate-400">
                                    {{ order.status }} | {{ order.payment_status }}
                                </p>
                            </div>
                            <Link
                                :href="route('orders.show', order.id)"
                                class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700"
                            >
                                Details
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="p-8 text-center">
                    <p class="font-bold text-slate-700 dark:text-slate-200">
                        No orders yet
                    </p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Browse campus stores to place your first order.
                    </p>
                    <Link
                        :href="route('stores.index')"
                        class="mt-4 inline-flex rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white hover:bg-blue-700"
                    >
                        Browse Stores
                    </Link>
                </div>
            </section>

            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Link
                    :href="route('profile.edit')"
                    class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-blue-300 hover:shadow-sm dark:border-slate-700 dark:bg-slate-800"
                >
                    <h3 class="font-black text-slate-900 dark:text-white">Account Settings</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Update your personal information and password.
                    </p>
                </Link>

                <Link
                    :href="route('face.enroll')"
                    class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-blue-300 hover:shadow-sm dark:border-slate-700 dark:bg-slate-800"
                >
                    <h3 class="font-black text-slate-900 dark:text-white">Face Sign-in</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                        Enroll, update, or remove your face sign-in profile.
                    </p>
                </Link>
            </section>
        </div>
    </AppLayout>
</template>
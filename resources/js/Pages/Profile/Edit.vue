<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Account Settings" />

    <AppLayout title="Account Settings">
        <div class="mx-auto max-w-5xl space-y-6">

            <section class="rounded-3xl bg-[#123B73] p-6 text-white shadow-sm sm:p-8 dark:bg-[#0E2140]">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-100">
                    NEMChow AI
                </p>

                <h1 class="mt-2 text-2xl font-black sm:text-3xl">
                    Account Settings
                </h1>

                <p class="mt-2 max-w-xl text-sm text-blue-50">
                    Manage your personal information, password, and face sign-in settings.
                </p>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-8">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-2xl"
                />
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-8">
                <UpdatePasswordForm class="max-w-2xl" />
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800 sm:p-8">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 dark:text-white">
                            Face Sign-in
                        </h2>

                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            Manage your face recognition enrollment and consent.
                        </p>
                    </div>

                    <Link
                        :href="route('face.enroll')"
                        class="inline-flex items-center justify-center rounded-xl bg-blue-600 px-5 py-3 text-sm font-bold text-white transition hover:bg-blue-700"
                    >
                        Manage Face Sign-in
                    </Link>
                </div>
            </section>

            <div class="text-center">
                <Link
                    :href="route('dashboard')"
                    class="text-sm font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400"
                >
                    Back to Dashboard
                </Link>
            </div>

        </div>
    </AppLayout>
</template>
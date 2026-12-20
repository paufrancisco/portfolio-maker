<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    requests: {
        type: Array,
        default: () => [],
    },
});

const badgeClass = (status) => ({
    received: 'bg-gray-100 text-gray-700',
    quoted: 'bg-blue-100 text-blue-700',
    payment_submitted: 'bg-amber-100 text-amber-800',
    paid: 'bg-green-100 text-green-700',
    delivered: 'bg-emerald-100 text-emerald-800',
    rejected: 'bg-red-100 text-red-700',
}[status] ?? 'bg-gray-100 text-gray-700');
</script>

<template>
    <Head title="My requests" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                My requests
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-4xl space-y-3 px-4 sm:px-6 lg:px-8">
                <div
                    v-if="requests.length === 0"
                    class="rounded-lg bg-white p-6 text-sm text-gray-600 shadow-sm"
                >
                    You have no requests yet.
                    <a
                        :href="route('services.create')"
                        class="font-medium text-indigo-600 underline"
                    >
                        Start a request
                    </a>
                </div>

                <a
                    v-for="r in requests"
                    :key="r.id"
                    :href="r.url"
                    class="block rounded-lg bg-white p-4 shadow-sm transition hover:shadow-md"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="font-medium text-gray-900">{{ r.type }}</p>
                            <p class="mt-1 text-xs text-gray-500">
                                Request #{{ r.id }} &middot; {{ r.created_at }}
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium"
                            :class="badgeClass(r.status)"
                        >
                            {{ r.status_label }}
                        </span>
                    </div>

                    <div class="mt-3 flex items-center gap-4 text-sm text-gray-600">
                        <span v-if="r.quote_amount">
                            Quote: &#8369;{{ r.quote_amount }}
                        </span>
                        <span v-if="r.meeting_at">
                            Call: {{ r.meeting_at }}<template v-if="r.reschedule_pending"> (reschedule requested)</template>
                        </span>
                        <span v-if="r.threads > 0">
                            {{ r.threads }} revision
                            {{ r.threads === 1 ? 'thread' : 'threads' }}
                        </span>
                    </div>
                </a>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

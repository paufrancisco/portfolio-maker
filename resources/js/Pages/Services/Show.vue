<template>
    <Head title="Your request" />

    <div class="min-h-screen bg-gray-50 text-gray-800">
        <header class="mx-auto flex max-w-3xl items-center justify-between px-6 py-5">
            <Link href="/" class="text-lg font-bold">The Thesis Hub</Link>
        </header>

        <Modal :show="showSubmitted" max-width="md" @close="showSubmitted = false">
            <div class="p-6">
                <div class="flex h-10 w-10 items-center justify-center rounded-full bg-green-100 text-green-700">&#10003;</div>
                <h2 class="mt-4 text-lg font-semibold text-gray-900">Your consultation was sent</h2>
                <p class="mt-2 text-sm text-gray-600">
                    We will review it and email you a price at
                    <span class="font-medium">{{ serviceRequest.email }}</span>.
                    <span v-if="serviceRequest.phone">We may also call you at <span class="font-medium">{{ serviceRequest.phone }}</span>.</span>
                </p>
                <div class="mt-4 rounded-lg bg-gray-50 p-3 text-sm text-gray-700">
                    <p class="font-medium">{{ serviceRequest.type_label }}</p>
                    <p class="mt-1 line-clamp-3 whitespace-pre-line">{{ serviceRequest.details }}</p>
                </div>
                <button
                    type="button"
                    class="mt-5 w-full rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                    @click="showSubmitted = false"
                >
                    Got it
                </button>
            </div>
        </Modal>

        <main class="mx-auto max-w-3xl px-6 pb-16">
            <h1 class="text-2xl font-bold">{{ serviceRequest.type_label }}</h1>
            <p class="mt-1 text-sm text-gray-500">Sent {{ serviceRequest.created_at }}</p>

            <div class="mt-6 rounded-xl border bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium">Status</span>
                    <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium">
                        {{ serviceRequest.status_label }}
                    </span>
                </div>

                <p v-if="serviceRequest.status === 'received'" class="mt-4 text-sm text-gray-600">
                    We are reviewing your request. You will get an email with a price soon.
                </p>

                <div v-if="serviceRequest.quote_amount" class="mt-4 rounded-lg bg-blue-50 p-4 text-sm">
                    <p class="font-medium">Quote: PHP {{ Number(serviceRequest.quote_amount).toFixed(2) }}</p>
                    <p v-if="serviceRequest.quote_note" class="mt-1 text-gray-600">{{ serviceRequest.quote_note }}</p>
                </div>

                <p v-if="serviceRequest.status === 'payment_submitted'" class="mt-4 rounded-lg bg-yellow-50 p-4 text-sm text-yellow-800">
                    Payment received (ref: {{ serviceRequest.payment_reference }}). We are checking it now and will email you once it is confirmed.
                </p>

                <p v-if="serviceRequest.status === 'paid'" class="mt-4 rounded-lg bg-green-50 p-4 text-sm text-green-800">
                    Payment confirmed. We are working on your request now.
                </p>

                <a
                    v-if="serviceRequest.delivery_url"
                    :href="serviceRequest.delivery_url"
                    target="_blank"
                    rel="noopener"
                    class="mt-4 inline-block rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-500"
                >
                    Open your video
                </a>
            </div>

            <!-- Scheduled call -->
            <div v-if="serviceRequest.meeting_url" class="mt-6 space-y-3 rounded-xl border bg-white p-6 shadow-sm">
                <h2 class="text-sm font-medium">Your call</h2>
                <p class="text-sm text-gray-700">{{ serviceRequest.meeting_at_label }}</p>
                <a
                    :href="serviceRequest.meeting_url"
                    target="_blank"
                    rel="noopener"
                    class="inline-block rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-500"
                >
                    Join Google Meet
                </a>

                <p v-if="serviceRequest.reschedule_pending" class="rounded-lg bg-yellow-50 p-3 text-sm text-yellow-800">
                    Reschedule requested: {{ serviceRequest.reschedule_note }}. We will confirm a new time by email.
                </p>

                <form v-else class="space-y-2 border-t pt-3" @submit.prevent="submitReschedule">
                    <label class="block text-sm font-medium">Need another time?</label>
                    <textarea v-model="rescheduleForm.note" rows="2" required minlength="5" maxlength="500" placeholder="Tell us when you are free" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                    <p v-if="rescheduleForm.errors.note" class="text-xs text-red-600">{{ rescheduleForm.errors.note }}</p>
                    <button
                        type="submit"
                        :disabled="rescheduleForm.processing"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
                    >
                        Request reschedule
                    </button>
                </form>
            </div>

            <!-- Pay now: only while quoted -->
            <div v-if="serviceRequest.can_pay" class="mt-6 space-y-4 rounded-xl border bg-white p-6 shadow-sm">
                <h2 class="text-sm font-medium">Pay to get started</h2>

                <div v-if="serviceRequest.payment_note" class="rounded-lg bg-red-50 p-4 text-sm text-red-800">
                    <p class="font-semibold">Your last payment proof could not be verified.</p>
                    <p class="mt-1">Reason: {{ serviceRequest.payment_note }}</p>
                    <p class="mt-1">Please upload a new proof below.</p>
                </div>

                <div class="text-center">
                    <p class="text-sm text-gray-600">Scan to pay via {{ payment.wallet_label }}</p>
                    <img :src="payment.qr_url" alt="Payment QR" class="mx-auto my-4 max-h-80" />
                    <p class="text-2xl font-bold text-gray-800">PHP {{ Number(serviceRequest.quote_amount).toFixed(2) }}</p>
                </div>

                <form class="space-y-4" @submit.prevent="submitPayment">
                    <div>
                        <label class="block text-sm font-medium">Reference number</label>
                        <input v-model="payForm.reference_no" type="text" required maxlength="50" class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                        <p v-if="payForm.errors.reference_no" class="mt-1 text-xs text-red-600">{{ payForm.errors.reference_no }}</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium">Proof of payment (screenshot or PDF)</label>
                        <input
                            type="file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            class="mt-1 block w-full text-sm text-gray-700"
                            @input="payForm.proof = $event.target.files[0]"
                        />
                        <p v-if="payForm.errors.proof" class="mt-1 text-xs text-red-600">{{ payForm.errors.proof }}</p>
                    </div>

                    <button
                        type="submit"
                        :disabled="payForm.processing || !payForm.proof"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
                    >
                        {{ payForm.processing ? 'Submitting...' : 'Submit payment' }}
                    </button>
                </form>
            </div>

            <div class="mt-6 rounded-xl border bg-white p-6 shadow-sm">
                <h2 class="text-sm font-medium">Your request</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ serviceRequest.details }}</p>
            </div>

            <!-- Revisions and follow-ups -->
            <div v-if="serviceRequest.can_request_change || changes.length" class="mt-6 space-y-4 rounded-xl border bg-white p-6 shadow-sm">
                <h2 class="text-sm font-medium">Revisions and follow-ups</h2>

                <ul v-if="changes.length" class="divide-y">
                    <li v-for="c in changes" :key="c.id">
                        <Link
                            :href="route('services.changes.show', [token, c.id])"
                            class="flex items-center justify-between gap-3 py-3 text-sm hover:bg-gray-50"
                        >
                            <span class="font-medium">
                                {{ c.title }}
                                <span v-if="c.unread" class="ml-2 rounded-full bg-blue-600 px-2 py-0.5 text-xs text-white">New</span>
                            </span>
                            <span class="text-xs text-gray-500">{{ c.status_label }}</span>
                        </Link>
                    </li>
                </ul>

                <form v-if="serviceRequest.can_request_change" class="space-y-3" @submit.prevent="submitChange">
                    <div>
                        <label class="block text-sm font-medium">What needs to change?</label>
                        <input v-model="changeForm.title" type="text" required maxlength="120" class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                        <p v-if="changeForm.errors.title" class="mt-1 text-xs text-red-600">{{ changeForm.errors.title }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Details</label>
                        <textarea v-model="changeForm.body" rows="3" required minlength="10" maxlength="2000" class="mt-1 w-full rounded-lg border-gray-300 text-sm"></textarea>
                        <p v-if="changeForm.errors.body" class="mt-1 text-xs text-red-600">{{ changeForm.errors.body }}</p>
                    </div>
                    <button
                        type="submit"
                        :disabled="changeForm.processing"
                        class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
                    >
                        {{ changeForm.processing ? 'Sending...' : 'Send request' }}
                    </button>
                </form>
            </div>

            <!-- Review: only after delivery -->
            <div v-if="serviceRequest.review" class="mt-6 rounded-xl border bg-white p-6 shadow-sm">
                <h2 class="text-sm font-medium">Your review</h2>
                <p class="mt-2 text-amber-500">
                    {{ '★'.repeat(serviceRequest.review.rating) }}{{ '☆'.repeat(5 - serviceRequest.review.rating) }}
                </p>
                <p class="mt-1 whitespace-pre-line text-sm text-gray-700">{{ serviceRequest.review.comment }}</p>
                <p v-if="serviceRequest.review.status === 'pending'" class="mt-3 text-xs text-gray-500">
                    Thank you! Your review will appear on the home page once it is approved.
                </p>
            </div>

            <form
                v-else-if="serviceRequest.can_review"
                class="mt-6 space-y-4 rounded-xl border bg-white p-6 shadow-sm"
                @submit.prevent="submitReview"
            >
                <h2 class="text-sm font-medium">How was your experience?</h2>

                <div class="flex gap-1">
                    <button
                        v-for="n in 5"
                        :key="n"
                        type="button"
                        :class="[n <= reviewForm.rating ? 'text-amber-500' : 'text-gray-300', 'text-3xl leading-none']"
                        @click="reviewForm.rating = n"
                    >
                        ★
                    </button>
                </div>
                <p v-if="reviewForm.errors.rating" class="text-xs text-red-600">{{ reviewForm.errors.rating }}</p>

                <div>
                    <label class="block text-sm font-medium">Name to show</label>
                    <input v-model="reviewForm.name" type="text" required maxlength="60" class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                    <p class="mt-1 text-xs text-gray-500">Your email is never shown.</p>
                    <p v-if="reviewForm.errors.name" class="mt-1 text-xs text-red-600">{{ reviewForm.errors.name }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium">Your review</label>
                    <textarea v-model="reviewForm.comment" rows="4" required class="mt-1 w-full rounded-lg border-gray-300 text-sm"></textarea>
                    <p v-if="reviewForm.errors.comment" class="mt-1 text-xs text-red-600">{{ reviewForm.errors.comment }}</p>
                </div>

                <button
                    type="submit"
                    :disabled="reviewForm.processing"
                    class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
                >
                    Submit review
                </button>
            </form>

            <p class="mt-6 text-xs text-gray-500">Keep this page's link private. Anyone with it can view your request.</p>
        </main>
    </div>
</template>

<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    serviceRequest: Object,
    payment: Object,
    token: String,
    submitted: { type: Boolean, default: false },
    changes: { type: Array, default: () => [] },
});

const showSubmitted = ref(props.submitted);
const reviewForm = useForm({ name: '', rating: 5, comment: '' });
const payForm = useForm({ reference_no: '', proof: null });
const changeForm = useForm({ title: '', body: '' });
const rescheduleForm = useForm({ note: '' });

const submitChange = () =>
    changeForm.post(route('services.changes.store', props.token), {
        preserveScroll: true,
        onSuccess: () => changeForm.reset(),
    });
const submitReschedule = () =>
    rescheduleForm.post(route('services.reschedule', props.token), {
        preserveScroll: true,
        onSuccess: () => rescheduleForm.reset(),
    });
const submitReview = () => reviewForm.post(`${window.location.pathname}/review`);
const submitPayment = () =>
    payForm.post(`${window.location.pathname}/payment`, {
        preserveScroll: true,
        onSuccess: () => payForm.reset(),
    });
</script>

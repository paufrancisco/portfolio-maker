<template>
    <Head title="Home" />

    <div class="min-h-screen scroll-smooth bg-white text-gray-800">
        <!-- Sticky menu -->
        <header class="sticky top-0 z-30 border-b bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                <a href="#top" class="text-lg font-bold">{{ siteName }}</a>
                <nav class="hidden items-center gap-6 text-sm text-gray-600 md:flex">
                    <a href="#services" class="hover:text-blue-700">Services</a>
                    <a href="#how" class="hover:text-blue-700">How it works</a>
                    <a href="#faq" class="hover:text-blue-700">FAQ</a>
                    <a href="#reviews" class="hover:text-blue-700">Reviews</a>
                </nav>
                <div class="flex items-center gap-4 text-sm">
                    <Link v-if="canLogin" href="/login" class="text-gray-600 hover:text-blue-700">Log in</Link>
                </div>
            </div>
        </header>

        <main id="top">
            <!-- Hero -->
            <section class="relative overflow-hidden bg-gradient-to-br from-white via-blue-50 to-blue-100">
                <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-blue-200/50"></div>
                <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-6 py-16 lg:grid-cols-2 lg:py-24">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-widest text-blue-700">Made for students and graduates</p>
                        <h1 class="mt-4 text-4xl font-extrabold leading-tight text-slate-900 sm:text-5xl">
                            Thesis help and <span class="text-blue-700">math tutoring</span> for students.
                        </h1>
                        <p class="mt-5 text-lg text-gray-600">Choose what you need, enter your email, and we take it from there.</p>
                        <ul class="mt-6 space-y-3 text-slate-700">
                            <li>✅ No account needed</li>
                            <li>✅ Price is quoted before you pay</li>
                            <li>✅ Results sent to your email</li>
                        </ul>
                        <a href="#how" class="mt-8 inline-block rounded-xl border border-blue-200 bg-white px-6 py-3 font-medium text-blue-700 transition hover:-translate-y-0.5 hover:shadow-lg">
                            See how it works →
                        </a>
                    </div>
                    <svg class="hero-art mx-auto w-full max-w-md transition duration-500 hover:scale-105" viewBox="0 0 400 320" role="img" aria-label="Open book with math symbols">
                        <circle cx="200" cy="160" r="140" fill="#dbeafe" />
                        <path d="M200 120 C160 95 110 95 80 110 V240 C110 225 160 225 200 250 Z" fill="#fff" stroke="#1d4ed8" stroke-width="5" />
                        <path d="M200 120 C240 95 290 95 320 110 V240 C290 225 240 225 200 250 Z" fill="#fff" stroke="#1d4ed8" stroke-width="5" />
                        <path d="M105 140 H175 M105 165 H175 M105 190 H160 M225 140 H295 M225 165 H295 M225 190 H280" stroke="#93c5fd" stroke-width="6" stroke-linecap="round" />
                        <g fill="#1d4ed8" font-size="40" font-weight="700">
                            <text x="70" y="70">π</text>
                            <text x="190" y="65">∑</text>
                            <text x="310" y="80">√x</text>
                        </g>
                    </svg>
                </div>
            </section>

            <!-- Trust strip -->
            <section class="border-y bg-white">
                <div class="mx-auto grid max-w-6xl gap-4 px-6 py-6 text-center text-sm text-gray-600 sm:grid-cols-3">
                    <div v-if="reviewStats.count > 0">
                        <span class="text-amber-500">★</span>
                        <span class="font-semibold text-slate-900">{{ reviewStats.average }}</span>
                        from {{ reviewStats.count }} {{ reviewStats.count === 1 ? 'review' : 'reviews' }}
                    </div>
                    <div v-else>Every review is checked before it is shown</div>
                    <div>No account or password needed</div>
                    <div>Updates and results sent to your email</div>
                </div>
            </section>

            <!-- Services -->
            <section id="services" class="mx-auto max-w-6xl scroll-mt-20 px-6 py-16">
                <h2 class="text-center text-3xl font-bold">What do you need help with?</h2>
                <p class="mt-3 text-center text-gray-600">Pick a service and enter your email.</p>

                <div class="mt-10 grid gap-6 md:grid-cols-2">
                    <!-- Thesis consultation -->
                    <div class="flex flex-col rounded-2xl border bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-xl">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-2xl">📘</div>
                        <h3 class="text-xl font-semibold">Thesis Consultation</h3>
                        <p class="mt-2 flex-1 text-sm text-gray-600">
                            Get guidance on planning your system, or help debugging your existing project. Price is quoted after review.
                        </p>
                        <p class="mt-4 text-sm font-semibold text-slate-900">Quoted after review</p>
                        <form class="mt-5 space-y-3" @submit.prevent="submitThesis">
                            <select v-model="thesisForm.type" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="thesis_build">Guidance on my system</option>
                                <option value="thesis_debug">Debug my project</option>
                            </select>
                            <input
                                v-model="thesisForm.email"
                                type="email"
                                required
                                placeholder="you@example.com"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            />
                            <button
                                type="submit"
                                :disabled="thesisForm.processing"
                                class="w-full rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-600 disabled:opacity-50"
                            >
                                Request consultation
                            </button>
                        </form>
                    </div>

                    <!-- Tutoring -->
                    <div class="flex flex-col rounded-2xl border bg-white p-6 shadow-sm transition duration-300 hover:-translate-y-2 hover:border-blue-300 hover:shadow-xl">
                        <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-blue-50 text-2xl">📐</div>
                        <h3 class="text-xl font-semibold">Tutoring</h3>
                        <p class="mt-2 flex-1 text-sm text-gray-600">
                            Send your Math or Programming problem and get a screen-recorded walkthrough with voice-over. Price is quoted after review.
                        </p>
                        <p class="mt-4 text-sm font-semibold text-slate-900">Quoted after review</p>
                        <form class="mt-5 space-y-3" @submit.prevent="submitTutor">
                            <select v-model="tutorForm.type" class="w-full rounded-lg border-gray-300 text-sm">
                                <option value="math_tutor">Math</option>
                                <option value="programming_tutor">Programming</option>
                            </select>
                            <input
                                v-model="tutorForm.email"
                                type="email"
                                required
                                placeholder="you@example.com"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            />
                            <button
                                type="submit"
                                :disabled="tutorForm.processing"
                                class="w-full rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-600 disabled:opacity-50"
                            >
                                Send my problem
                            </button>
                        </form>
                    </div>

                </div>

            </section>

            <!-- How it works -->
            <section id="how" class="scroll-mt-20 bg-blue-50">
                <div class="mx-auto max-w-6xl px-6 py-16">
                    <p class="text-sm font-semibold uppercase tracking-widest text-blue-700">How it works</p>
                    <h2 class="mt-3 max-w-2xl text-3xl font-extrabold text-slate-900 sm:text-4xl">
                        From request to result in <span class="text-blue-700">four clear steps</span>
                    </h2>
                    <div class="mt-12 grid gap-8 sm:grid-cols-4">
                        <div v-for="s in steps" :key="s.n" class="group">
                            <div class="flex items-center">
                                <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-blue-300 bg-white text-lg font-bold text-blue-700 transition duration-300 group-hover:scale-110 group-hover:border-blue-700 group-hover:bg-blue-700 group-hover:text-white">
                                    {{ s.n }}
                                </div>
                                <div v-if="s.n < steps.length" class="how-line ml-2 hidden flex-1 border-t-2 border-dashed border-blue-300 sm:block"></div>
                            </div>
                            <h3 class="mt-4 font-semibold text-slate-900">{{ s.title }}</h3>
                            <p class="mt-2 text-sm text-gray-600">{{ s.text }}</p>
                        </div>
                    </div>
                    <div class="mt-12 flex flex-col gap-5 rounded-2xl border border-blue-200 bg-white p-6 transition hover:shadow-lg md:flex-row md:items-center md:justify-between">
                        <div>
                            <h3 class="font-semibold text-slate-900">What to send for a quick quote</h3>
                            <div class="mt-3 flex flex-wrap gap-2 text-sm">
                                <span v-for="item in ['Service', 'Topic or problem', 'Deadline', 'Files (if any)']" :key="item" class="rounded-full border border-blue-200 bg-blue-50 px-4 py-1.5 transition hover:border-blue-400">
                                    {{ item }}
                                </span>
                            </div>
                        </div>
                        <a href="#services" class="rounded-xl bg-blue-700 px-6 py-3 text-center font-medium text-white transition hover:-translate-y-0.5 hover:bg-blue-600 hover:shadow-lg">
                            Choose a service
                        </a>
                    </div>
                </div>
            </section>

            <!-- Reviews -->
            <section id="reviews" class="scroll-mt-20 bg-gray-50">
                <div class="mx-auto max-w-6xl px-6 py-16">
                    <h2 class="text-center text-3xl font-bold">Customer reviews</h2>
                    <p v-if="reviewStats.count > 0" class="mt-2 text-center text-sm text-gray-600">
                        <span class="text-amber-500">★</span> {{ reviewStats.average }} from {{ reviewStats.count }}
                        {{ reviewStats.count === 1 ? 'review' : 'reviews' }}
                    </p>
                    <p v-else class="mt-2 text-center text-sm text-gray-600">No reviews yet. Be the first to share your experience.</p>

                    <div class="mt-6 text-center">
                        <button
                            type="button"
                            class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-medium text-white hover:bg-blue-600"
                            @click="showReviewForm = true; reviewSent = false"
                        >
                            Add review
                        </button>
                        <p v-if="reviewSent" class="mt-3 text-sm text-emerald-700">
                            Thank you! Your review will appear here once it is approved.
                        </p>
                    </div>

                    <div v-if="reviews.length" class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="(r, i) in reviews" :key="i" class="rounded-2xl border bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                            <p class="text-amber-500">{{ stars(r.rating) }}</p>
                            <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ r.comment }}</p>
                            <a v-if="r.photo_url" :href="r.photo_url" target="_blank" rel="noopener" class="mt-3 block">
                                <img :src="r.photo_url" alt="Photo from the reviewer" loading="lazy" class="h-40 w-full rounded-lg border object-cover" />
                            </a>
                            <div class="mt-4 flex items-center justify-between text-xs">
                                <span class="font-medium">{{ r.name }}</span>
                                <span v-if="r.verified" class="rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700">Verified client</span>
                            </div>
                            <p v-if="r.service" class="mt-1 text-xs text-gray-400">{{ r.service }}</p>
                        </div>
                    </div>
                </div>

                <div
                    v-if="showReviewForm"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    @click.self="showReviewForm = false"
                >
                    <form
                        class="max-h-[90vh] w-full max-w-md space-y-4 overflow-y-auto rounded-2xl bg-white p-6 shadow-xl"
                        @submit.prevent="submitReview"
                    >
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold">Add your review</h3>
                            <button type="button" class="text-2xl leading-none text-gray-400 hover:text-gray-600" @click="showReviewForm = false">&times;</button>
                        </div>

                        <div>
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
                            <p v-if="reviewForm.errors.rating" class="mt-1 text-xs text-red-600">{{ reviewForm.errors.rating }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Name to show</label>
                            <input v-model="reviewForm.name" type="text" required maxlength="60" class="mt-1 w-full rounded-lg border-gray-300 text-sm" />
                            <p v-if="reviewForm.errors.name" class="mt-1 text-xs text-red-600">{{ reviewForm.errors.name }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Your review</label>
                            <textarea v-model="reviewForm.comment" rows="4" required minlength="10" maxlength="1000" class="mt-1 w-full rounded-lg border-gray-300 text-sm"></textarea>
                            <p v-if="reviewForm.errors.comment" class="mt-1 text-xs text-red-600">{{ reviewForm.errors.comment }}</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium">Photo proof</label>
                            <input type="file" accept="image/png,image/jpeg,image/webp" required class="mt-1 block w-full text-sm" @change="pickPhoto" />
                            <p class="mt-1 text-xs text-gray-500">A screenshot of our chat or of the finished work. Shown with your review so others can see it is real. Hide any private details first.</p>
                            <img v-if="photoPreview" :src="photoPreview" alt="Selected photo" class="mt-2 h-24 rounded-lg border object-cover" />
                            <p v-if="reviewForm.errors.photo" class="mt-1 text-xs text-red-600">{{ reviewForm.errors.photo }}</p>
                        </div>

                        <button
                            type="submit"
                            :disabled="reviewForm.processing"
                            class="w-full rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white hover:bg-blue-600 disabled:opacity-50"
                        >
                            Submit review
                        </button>
                    </form>
                </div>
            </section>

            <!-- FAQ -->
            <section id="faq" class="mx-auto max-w-3xl scroll-mt-20 px-6 py-16">
                <h2 class="text-center text-3xl font-bold">Frequently asked questions</h2>
                <div class="mt-8 space-y-3">
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">How does payment work?</summary>
                        <p class="mt-2 text-sm text-gray-600">Pay by QR, then upload a screenshot of your payment with the reference number. We check it and confirm by email. If the proof is rejected, you will see a note explaining why and can upload a new one.</p>
                    </details>
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">How much do thesis help and tutoring cost?</summary>
                        <p class="mt-2 text-sm text-gray-600">Each request is quoted after we review it, because the work differs a lot. You receive the quote on your request page and pay before we start.</p>
                    </details>
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">Is tutoring live?</summary>
                        <p class="mt-2 text-sm text-gray-600">No. Tutoring is a recorded walkthrough, so you can watch it at your own pace. We send it as an unlisted YouTube link or a Google Drive link.</p>
                    </details>
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">Do I need an account?</summary>
                        <p class="mt-2 text-sm text-gray-600">Not for thesis help or tutoring. You get a private link by email to follow your request.</p>
                    </details>
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">Can I get a refund?</summary>
                        <p class="mt-2 text-sm text-gray-600">Refunds are handled case by case. Email us at {{ contactEmail }} and we will sort it out.</p>
                    </details>
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">What happens to my data?</summary>
                        <p class="mt-2 text-sm text-gray-600">We keep it until you ask us to delete it. See the <Link href="/privacy" class="underline">Privacy page</Link> for details.</p>
                    </details>
                </div>
            </section>

            <!-- Final call to action -->
            <section class="bg-blue-700">
                <div class="mx-auto max-w-3xl px-6 py-16 text-center text-white">
                    <h2 class="text-3xl font-bold">Ready to get started?</h2>
                    <p class="mt-3 text-blue-100">Pick a service, enter your email, and we will take it from there.</p>
                    <a href="#services" class="mt-6 inline-block rounded-lg bg-white px-6 py-3 font-medium text-blue-700 hover:bg-blue-50">
                        Choose a service
                    </a>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t bg-white">
            <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-6 py-8 text-sm text-gray-500 sm:flex-row">
                <span>© {{ new Date().getFullYear() }} {{ siteName }}</span>
                <span class="space-x-4">
                    <Link href="/terms" class="hover:text-blue-700">Terms</Link>
                    <Link href="/privacy" class="hover:text-blue-700">Privacy</Link>
                </span>
                <a :href="`mailto:${contactEmail}`" class="hover:text-blue-700">Contact: {{ contactEmail }}</a>
            </div>
        </footer>
    </div>
</template>

<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    reviews: { type: Array, default: () => [] },
    reviewStats: { type: Object, default: () => ({ count: 0, average: 0 }) },
    portfolioPrice: { type: Number, default: null },
});

const showReviewForm = ref(false);
const reviewSent = ref(false);
const photoPreview = ref(null);

const reviewForm = useForm({
    name: '',
    rating: 0,
    comment: '',
    photo: null,
});

function pickPhoto(event) {
    const file = event.target.files[0] ?? null;
    reviewForm.photo = file;
    photoPreview.value = file ? URL.createObjectURL(file) : null;
}

function submitReview() {
    reviewForm.post(route('reviews.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            reviewForm.reset();
            photoPreview.value = null;
            showReviewForm.value = false;
            reviewSent.value = true;
        },
    });
}

function stars(n) {
    return '★'.repeat(n) + '☆'.repeat(5 - n);
}

const siteName = 'The Thesis Hub';
const contactEmail = 'francisco.pfa.pf@gmail.com';

const thesisForm = useForm({ email: '', type: 'thesis_build' });
const tutorForm = useForm({ email: '', type: 'math_tutor' });

const steps = [
    { n: 1, title: 'Send your request', text: 'Pick a service and enter your email. No account needed.' },
    { n: 2, title: 'Get a quote', text: 'We review your request and send you a price.' },
    { n: 3, title: 'Pay by QR', text: 'Upload your proof of payment and we confirm it.' },
    { n: 4, title: 'Get your result', text: 'Your video and files arrive by email.' },
];



const submitThesis = () => thesisForm.get('/services/request');
const submitTutor = () => tutorForm.get('/services/request');
</script>

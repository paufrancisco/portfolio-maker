<script setup>
import { ref } from 'vue';
import SamplePreview from '@/Components/SamplePreview.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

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
const portfolioForm = useForm({ email: '', mode: 'upload' });
const resumeForm = useForm({ email: '' });

const steps = [
    { n: 1, title: 'Tell us what you need', text: 'Pick a service and enter your email. Thesis help and tutoring need no account.' },
    { n: 2, title: 'Review and pay', text: 'For thesis help and tutoring we send a price first. You pay by QR and upload your proof.' },
    { n: 3, title: 'Get your result', text: 'Your portfolio goes live, or your video and files arrive by email.' },
];

const portfolioTemplates = [
    { key: 'professional', name: 'Professional', desc: 'Clean and corporate.', swatch: 'bg-gray-800' },
    { key: 'pink', name: 'Pink Elegance', desc: 'Soft and stylish.', swatch: 'bg-pink-500' },
    { key: 'blue', name: 'Blue Developer', desc: 'Built for developers.', swatch: 'bg-blue-600' },
    { key: 'showcase', name: 'Showcase', desc: 'Big photo, bold projects.', swatch: 'bg-orange-500' },
    { key: 'minimal', name: 'Minimal', desc: 'One quiet column.', swatch: 'bg-emerald-600' },
    { key: 'editorial', name: 'Editorial', desc: 'Serif, magazine style.', swatch: 'bg-amber-800' },
];

const resumeTemplates = [
    { key: 'classic', name: 'Classic', desc: 'One column, traditional.', swatch: 'bg-gray-700' },
    { key: 'modern', name: 'Modern', desc: 'Two columns with a sidebar.', swatch: 'bg-indigo-600' },
    { key: 'minimal', name: 'Minimal', desc: 'Simple and ATS-friendly.', swatch: 'bg-emerald-600' },
];

const submitThesis = () => thesisForm.get('/services/request');
const submitTutor = () => tutorForm.get('/services/request');
const submitPortfolio = () => router.get('/register', { email: portfolioForm.email });
</script>

<template>
    <Head title="Home" />

    <div class="min-h-screen scroll-smooth bg-white text-gray-800">
        <!-- Sticky menu -->
        <header class="sticky top-0 z-30 border-b bg-white/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
                <a href="#top" class="text-lg font-bold">{{ siteName }}</a>
                <nav class="hidden items-center gap-6 text-sm text-gray-600 md:flex">
                    <a href="#services" class="hover:text-gray-900">Services</a>
                    <a href="#templates" class="hover:text-gray-900">Templates</a>
                    <a href="#how" class="hover:text-gray-900">How it works</a>
                    <a href="#faq" class="hover:text-gray-900">FAQ</a>
                    <a href="#reviews" class="hover:text-gray-900">Reviews</a>
                </nav>
                <div class="flex items-center gap-4 text-sm">
                    <Link v-if="canLogin" href="/login" class="text-gray-600 hover:text-gray-900">Log in</Link>
                    <a href="#services" class="rounded-lg bg-gray-900 px-4 py-2 font-medium text-white hover:bg-gray-700">
                        Get started
                    </a>
                </div>
            </div>
        </header>

        <main id="top">
            <!-- Hero -->
            <section class="bg-gradient-to-b from-gray-50 to-white">
                <div class="mx-auto max-w-4xl px-6 py-16 text-center sm:py-24">
                    <p class="text-sm font-medium uppercase tracking-wide text-blue-600">Made for students and graduates</p>
                    <h1 class="mt-4 text-4xl font-bold leading-tight sm:text-5xl">
                        Thesis help and tutoring for students. Plus tools for your portfolio and resume.
                    </h1>
                    <p class="mx-auto mt-5 max-w-2xl text-lg text-gray-600">
                        Choose what you need, enter your email, and we take it from there. No account needed.
                    </p>
                    <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                        <a href="#services" class="rounded-lg bg-blue-600 px-6 py-3 font-medium text-white hover:bg-blue-500">
                            Get started
                        </a>
                        <a href="#how" class="rounded-lg border px-6 py-3 font-medium text-gray-700 hover:bg-gray-50">
                            See how it works
                        </a>
                    </div>
                </div>
            </section>

            <!-- Trust strip -->
            <section class="border-y bg-white">
                <div class="mx-auto grid max-w-6xl gap-4 px-6 py-6 text-center text-sm text-gray-600 sm:grid-cols-3">
                    <div v-if="reviewStats.count > 0">
                        <span class="text-amber-500">★</span>
                        <span class="font-semibold text-gray-900">{{ reviewStats.average }}</span>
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
                    <div class="flex flex-col rounded-2xl border bg-white p-6 shadow-sm">
                        <h3 class="text-xl font-semibold">Thesis Consultation</h3>
                        <p class="mt-2 flex-1 text-sm text-gray-600">
                            Get guidance on planning your system, or help debugging your existing project. Price is quoted after review.
                        </p>
                        <p class="mt-4 text-sm font-semibold text-gray-900">Quoted after review</p>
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
                                class="w-full rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
                            >
                                Request consultation
                            </button>
                        </form>
                    </div>

                    <!-- Tutoring -->
                    <div class="flex flex-col rounded-2xl border bg-white p-6 shadow-sm">
                        <h3 class="text-xl font-semibold">Tutoring</h3>
                        <p class="mt-2 flex-1 text-sm text-gray-600">
                            Send your Math or Programming problem and get a screen-recorded walkthrough with voice-over. Price is quoted after review.
                        </p>
                        <p class="mt-4 text-sm font-semibold text-gray-900">Quoted after review</p>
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
                                class="w-full rounded-lg bg-violet-600 px-4 py-2 text-sm font-medium text-white hover:bg-violet-500 disabled:opacity-50"
                            >
                                Send my problem
                            </button>
                        </form>
                    </div>

                </div>

                <h3 class="mt-14 text-center text-lg font-semibold text-gray-700">More tools</h3>
                <div class="mt-5 grid gap-6 md:grid-cols-2">
                    <!-- Online portfolio -->
                    <div class="flex flex-col rounded-2xl border bg-white p-6 shadow-sm">
                        <h3 class="text-xl font-semibold">Online Portfolio</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Pick a template, add your details, and publish your own portfolio page.
                        </p>
                        <p class="mt-4 text-sm font-semibold text-gray-900">{{ portfolioPrice ? 'PHP ' + Number(portfolioPrice).toLocaleString() + ' to publish' : 'Contact for price' }}</p>
                        <form class="mt-4 flex flex-1 flex-col space-y-3" @submit.prevent="submitPortfolio">
                            <input
                                v-model="portfolioForm.email"
                                type="email"
                                required
                                placeholder="you@example.com"
                                class="w-full rounded-lg border-gray-300 text-sm"
                            />
                            <p v-if="portfolioForm.errors.email" class="text-xs text-red-600">{{ portfolioForm.errors.email }}</p>
                            <p class="text-xs text-gray-500">You will create a free account next.</p>
                            <button
                                type="submit"
                                :disabled="portfolioForm.processing"
                                class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-500 disabled:opacity-50"
                            >
                                Build my portfolio
                            </button>
                        </form>
                    </div>

                    <!-- Resume maker -->
                    <div class="flex flex-col rounded-2xl border bg-white p-6 shadow-sm">
                        <h3 class="text-xl font-semibold">Resume Maker</h3>
                        <p class="mt-2 flex-1 text-sm text-gray-600">
                            Choose a resume template, fill up your details, and get a ready-to-send resume.
                        </p>
                        <p class="mt-4 text-sm font-semibold text-gray-900">Free</p>
                        <Link
                            href="/register"
                            class="mt-5 block w-full rounded-lg bg-emerald-600 px-4 py-2 text-center text-sm font-medium text-white hover:bg-emerald-500"
                        >
                            Make my resume
                        </Link>
                    </div>
                </div>
            </section>

            <!-- How it works -->
            <section id="how" class="scroll-mt-20 bg-gray-50">
                <div class="mx-auto max-w-5xl px-6 py-16">
                    <h2 class="text-center text-3xl font-bold">How it works</h2>
                    <div class="mt-10 grid gap-8 sm:grid-cols-3">
                        <div v-for="s in steps" :key="s.n" class="text-center">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-600 text-lg font-bold text-white">
                                {{ s.n }}
                            </div>
                            <h3 class="mt-4 font-semibold">{{ s.title }}</h3>
                            <p class="mt-2 text-sm text-gray-600">{{ s.text }}</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Templates -->
            <section id="templates" class="mx-auto max-w-6xl scroll-mt-20 px-6 py-16">
                <h2 class="text-center text-3xl font-bold">Templates</h2>

                <h3 class="mt-10 text-center text-lg font-semibold">Portfolio templates</h3>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div
                        v-for="t in portfolioTemplates"
                        :key="t.key"
                        class="overflow-hidden rounded-2xl border bg-white shadow-sm"
                    >
                        <SamplePreview :src="`/samples/portfolio/${t.key}`" :label="t.name" :design-width="1200" height-class="h-48" />
                        <div class="p-4">
                            <h4 class="font-medium">{{ t.name }}</h4>
                            <p class="mt-1 text-xs text-gray-500">{{ t.desc }}</p>
                        </div>
                    </div>
                </div>

                <h3 class="mt-12 text-center text-lg font-semibold">Resume templates</h3>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div
                        v-for="t in resumeTemplates"
                        :key="t.key"
                        class="overflow-hidden rounded-2xl border bg-white shadow-sm"
                    >
                        <SamplePreview :src="`/samples/resume/${t.key}`" :label="t.name" :design-width="820" height-class="h-64" />
                        <div class="p-4">
                            <h4 class="font-medium">{{ t.name }}</h4>
                            <p class="mt-1 text-xs text-gray-500">{{ t.desc }}</p>
                        </div>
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
                            class="rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-gray-700"
                            @click="showReviewForm = true; reviewSent = false"
                        >
                            Add review
                        </button>
                        <p v-if="reviewSent" class="mt-3 text-sm text-emerald-700">
                            Thank you! Your review will appear here once it is approved.
                        </p>
                    </div>

                    <div v-if="reviews.length" class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="(r, i) in reviews" :key="i" class="rounded-2xl border bg-white p-5 shadow-sm">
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
                            class="w-full rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 disabled:opacity-50"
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
                        <p class="mt-2 text-sm text-gray-600">Not for thesis help or tutoring. You get a private link by email to follow your request. For the online portfolio and the resume maker you register with your email and password.</p>
                    </details>
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">Can I change my portfolio after it is published?</summary>
                        <p class="mt-2 text-sm text-gray-600">Yes. Your edits stay as a draft until you request an update, so visitors keep seeing the published version. The template is locked after you publish.</p>
                    </details>
                    <details class="rounded-xl border bg-white p-4 shadow-sm">
                        <summary class="cursor-pointer font-medium">Is the resume maker really free?</summary>
                        <p class="mt-2 text-sm text-gray-600">Yes, for now. Choose a template, fill in the form and download a PDF. Word export and a cover letter may come later.</p>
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
            <section class="bg-gray-900">
                <div class="mx-auto max-w-3xl px-6 py-16 text-center text-white">
                    <h2 class="text-3xl font-bold">Ready to get started?</h2>
                    <p class="mt-3 text-gray-300">Pick a service, enter your email, and we will take it from there.</p>
                    <a href="#services" class="mt-6 inline-block rounded-lg bg-white px-6 py-3 font-medium text-gray-900 hover:bg-gray-100">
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
                    <Link href="/terms" class="hover:text-gray-900">Terms</Link>
                    <Link href="/privacy" class="hover:text-gray-900">Privacy</Link>
                </span>
                <a :href="`mailto:${contactEmail}`" class="hover:text-gray-900">Contact: {{ contactEmail }}</a>
            </div>
        </footer>
    </div>
</template>

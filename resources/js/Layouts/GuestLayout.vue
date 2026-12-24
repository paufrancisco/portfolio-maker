<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col items-center bg-gradient-to-br from-white via-blue-50 to-blue-100 px-4 pt-6 sm:justify-center sm:pt-0"
    >
        <div>
            <Link href="/">
                <span class="text-2xl font-extrabold text-blue-700">The Thesis Hub</span>
            </Link>
        </div>

        <div
            class="mt-6 w-full overflow-hidden bg-white px-6 py-4 rounded-2xl border border-blue-100 shadow-lg sm:max-w-md"
        >
            <slot />
        </div>
    </div>
</template>

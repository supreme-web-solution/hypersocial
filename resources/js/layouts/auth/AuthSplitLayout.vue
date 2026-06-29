<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar, Megaphone, Share2, Sparkles } from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const features = [
    {
        icon: Sparkles,
        title: 'AI-powered content',
        description: 'Generate on-brand posts tailored to your audience.',
    },
    {
        icon: Calendar,
        title: 'Smart scheduling',
        description: 'Plan your calendar and publish at the right time.',
    },
    {
        icon: Share2,
        title: 'Multi-platform publishing',
        description: 'Connect accounts and publish everywhere at once.',
    },
    {
        icon: Megaphone,
        title: 'One workspace',
        description: 'Draft, review, and track all your content in one place.',
    },
];
</script>

<template>
    <div class="grid min-h-svh lg:grid-cols-2">
        <!-- Brand panel -->
        <div
            class="relative hidden flex-col justify-between overflow-hidden bg-zinc-950 p-10 text-white lg:flex xl:p-14"
        >
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute -left-20 -top-20 size-72 rounded-full bg-chart-1/30 blur-3xl" />
                <div class="absolute bottom-0 right-0 size-96 rounded-full bg-chart-2/20 blur-3xl" />
                <div class="absolute right-1/3 top-1/2 size-64 rounded-full bg-chart-3/20 blur-3xl" />
                <div
                    class="absolute inset-0 bg-[linear-gradient(to_bottom_right,rgba(255,255,255,0.04)_0%,transparent_50%)]"
                />
            </div>

            <Link
                :href="home()"
                class="relative z-10 flex items-center gap-3 transition-opacity hover:opacity-80"
            >
                <div
                    class="flex size-10 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20 backdrop-blur-sm"
                >
                    <AppLogoIcon class="size-5 fill-current text-white" />
                </div>
                <div>
                    <span class="block text-lg font-semibold tracking-tight">HyperSocial</span>
                    <span class="block text-xs text-white/60">Marketing workspace</span>
                </div>
            </Link>

            <div class="relative z-10 space-y-8 py-10">
                <div class="space-y-3">
                    <h2 class="text-3xl font-bold leading-tight tracking-tight xl:text-4xl">
                        Grow your brand with smarter social content
                    </h2>
                    <p class="max-w-md text-base leading-relaxed text-white/70">
                        Create, schedule, and publish AI-generated posts across your connected platforms — all from one place.
                    </p>
                </div>

                <ul class="space-y-5">
                    <li v-for="feature in features" :key="feature.title" class="flex gap-4">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/10"
                        >
                            <component :is="feature.icon" class="size-4 text-white/90" />
                        </div>
                        <div>
                            <p class="font-medium text-white/95">{{ feature.title }}</p>
                            <p class="text-sm leading-relaxed text-white/55">{{ feature.description }}</p>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="relative z-10 text-xs text-white/40">
                © {{ new Date().getFullYear() }} HyperSocial. All rights reserved.
            </p>
        </div>

        <!-- Form panel -->
        <div class="flex flex-col bg-background">
            <div class="flex items-center justify-between p-6 lg:hidden">
                <Link :href="home()" class="flex items-center gap-2.5">
                    <div
                        class="bg-primary text-primary-foreground flex size-9 items-center justify-center rounded-lg"
                    >
                        <AppLogoIcon class="size-4 fill-current" />
                    </div>
                    <span class="font-semibold tracking-tight">HyperSocial</span>
                </Link>
            </div>

            <div class="flex flex-1 flex-col items-center justify-center px-6 py-8 sm:px-10 lg:px-16">
                <div class="w-full max-w-[400px] space-y-8">
                    <div class="space-y-2 text-center lg:text-left">
                        <h1 v-if="title" class="text-2xl font-bold tracking-tight">
                            {{ title }}
                        </h1>
                        <p v-if="description" class="text-muted-foreground text-sm leading-relaxed">
                            {{ description }}
                        </p>
                    </div>

                    <div class="rounded-2xl border bg-card p-6 shadow-sm sm:p-8">
                        <slot />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

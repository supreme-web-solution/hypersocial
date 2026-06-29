<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    Calendar,
    CalendarClock,
    CheckCircle2,
    FileText,
    Megaphone,
    Plus,
    Share2,
    Sparkles,
    TrendingUp,
    Zap,
} from '@lucide/vue';
import { computed } from 'vue';
import DashboardActivityChart from '@/components/dashboard/DashboardActivityChart.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { dashboard } from '@/routes';

type PostRow = {
    id: number;
    topic: string | null;
    title: string | null;
    status: string;
    content_type: string;
    scheduled_for: string | null;
    updated_at: string;
};

const props = defineProps<{
    workspace: { name: string; hasContext: boolean };
    stats: {
        total: number;
        draft: number;
        scheduled: number;
        published: number;
        failed: number;
        ready: number;
    };
    activity: Array<{ label: string; date: string; created: number; published: number }>;
    recentPosts: PostRow[];
    connectedAccountsCount: number;
}>();

const page = usePage();
const userName = computed(() => page.props.auth.user?.name ?? 'there');

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const statCards = computed(() => [
    { label: 'Total', value: props.stats.total, icon: FileText, iconBg: 'bg-muted', iconColor: 'text-muted-foreground', valueColor: '' },
    { label: 'Published', value: props.stats.published, icon: CheckCircle2, iconBg: 'bg-emerald-500/10', iconColor: 'text-emerald-600', valueColor: 'text-emerald-600' },
    { label: 'Scheduled', value: props.stats.scheduled, icon: CalendarClock, iconBg: 'bg-blue-500/10', iconColor: 'text-blue-600', valueColor: 'text-blue-600' },
    { label: 'Ready', value: props.stats.ready, icon: Zap, iconBg: 'bg-amber-500/10', iconColor: 'text-amber-600', valueColor: 'text-amber-600' },
]);

const quickActions = computed(() => [
    { title: 'New post', href: '/promotion/posts', icon: Plus, primary: true },
    { title: 'Calendar', href: '/promotion/calendar', icon: Calendar },
    { title: 'Brand context', href: '/settings/post-context', icon: Sparkles, hint: !props.workspace.hasContext },
    { title: 'Connect accounts', href: '/settings/social-traffic', icon: Share2, hint: props.connectedAccountsCount === 0 },
]);

const weekTotal = computed(() =>
    props.activity.reduce((sum, day) => sum + day.created + day.published, 0),
);

function postLabel(post: PostRow): string {
    return post.topic || post.title || `Post #${post.id}`;
}

function statusVariant(status: string): 'default' | 'secondary' | 'destructive' | 'outline' {
    if (status === 'published') return 'default';
    if (status === 'failed') return 'destructive';
    if (status === 'scheduled') return 'secondary';
    return 'outline';
}

function fmtDate(value: string | null): string {
    if (!value) return '—';
    return new Date(value).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-5 p-4 md:p-6">
        <!-- Header -->
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-muted-foreground text-sm">Welcome back, {{ userName }}</p>
                <h1 class="text-2xl font-bold tracking-tight">{{ workspace.name }}</h1>
            </div>
            <Badge variant="secondary" class="hidden sm:inline-flex">
                {{ stats.total }} post{{ stats.total === 1 ? '' : 's' }}
            </Badge>
        </div>

        <!-- Main: 3/4 chart + stats | 1/4 quick actions -->
        <div class="grid gap-4 lg:grid-cols-4 lg:items-stretch">
            <!-- Left 3/4 -->
            <Card class="border shadow-sm lg:col-span-3">
                <CardHeader class="space-y-4 pb-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <TrendingUp class="text-muted-foreground size-4" />
                            <CardTitle class="text-base">Activity — last 7 days</CardTitle>
                        </div>
                        <span class="text-muted-foreground text-xs">
                            {{ weekTotal }} action{{ weekTotal === 1 ? '' : 's' }} this week
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div
                            v-for="stat in statCards"
                            :key="stat.label"
                            class="flex items-center gap-2.5 rounded-lg border bg-muted/30 px-3 py-2.5"
                        >
                            <div
                                :class="['flex size-8 shrink-0 items-center justify-center rounded-md', stat.iconBg]"
                            >
                                <component :is="stat.icon" :class="['size-3.5', stat.iconColor]" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-muted-foreground truncate text-[0.65rem] uppercase tracking-wide">{{ stat.label }}</p>
                                <p class="text-lg font-bold tabular-nums leading-none" :class="stat.valueColor">
                                    {{ stat.value }}
                                </p>
                            </div>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="pt-4">
                    <DashboardActivityChart :data="activity" />
                    <p v-if="weekTotal === 0" class="text-muted-foreground -mt-2 text-center text-xs">
                        No activity yet — create a post to see your chart come alive.
                    </p>
                </CardContent>
            </Card>

            <!-- Right 1/4 -->
            <Card class="border bg-gradient-to-b from-muted/40 to-background shadow-sm lg:col-span-1">
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Quick actions</CardTitle>
                    <CardDescription>Jump back in</CardDescription>
                </CardHeader>
                <CardContent class="grid gap-2">
                    <Button
                        v-for="action in quickActions"
                        :key="action.title"
                        as-child
                        :variant="action.primary ? 'default' : 'outline'"
                        class="h-10 w-full justify-start"
                    >
                        <Link :href="action.href" class="flex w-full items-center gap-2.5">
                            <component :is="action.icon" class="size-4 shrink-0" />
                            <span class="truncate">{{ action.title }}</span>
                            <span
                                v-if="action.hint"
                                class="ml-auto size-1.5 shrink-0 rounded-full bg-amber-500"
                            />
                        </Link>
                    </Button>

                    <div
                        v-if="!workspace.hasContext || connectedAccountsCount === 0"
                        class="mt-2 space-y-1.5 rounded-lg border border-dashed bg-background/60 p-3"
                    >
                        <p v-if="!workspace.hasContext" class="text-muted-foreground text-xs leading-relaxed">
                            <Sparkles class="mb-0.5 inline size-3" />
                            Add brand context for better AI posts.
                        </p>
                        <p v-if="connectedAccountsCount === 0" class="text-muted-foreground text-xs leading-relaxed">
                            <Share2 class="mb-0.5 inline size-3" />
                            Connect a social account to publish.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Recent posts -->
        <Card class="border shadow-sm">
            <CardHeader class="flex-row items-center justify-between space-y-0 pb-3">
                <div>
                    <CardTitle class="text-base">Recent posts</CardTitle>
                    <CardDescription class="mt-0.5">Latest updates</CardDescription>
                </div>
                <Button as-child variant="ghost" size="sm">
                    <Link href="/promotion/posts">
                        View all
                        <ArrowRight class="ml-1 size-3.5" />
                    </Link>
                </Button>
            </CardHeader>
            <CardContent>
                <ul v-if="recentPosts.length" class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <li
                        v-for="post in recentPosts"
                        :key="post.id"
                        class="flex items-center justify-between gap-2 rounded-lg border bg-muted/20 px-3 py-2.5"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">{{ postLabel(post) }}</p>
                            <p class="text-muted-foreground text-xs">{{ fmtDate(post.updated_at) }}</p>
                        </div>
                        <Badge :variant="statusVariant(post.status)" class="shrink-0 capitalize">
                            {{ post.status }}
                        </Badge>
                    </li>
                </ul>
                <div
                    v-else
                    class="flex flex-col items-center justify-center gap-2 rounded-lg border border-dashed py-8 text-center"
                >
                    <Megaphone class="text-muted-foreground size-8 opacity-40" />
                    <p class="text-muted-foreground text-sm">Nothing here yet</p>
                    <Button as-child size="sm">
                        <Link href="/promotion/posts">
                            <Plus class="mr-1.5 size-3.5" />
                            Create your first post
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>
</template>

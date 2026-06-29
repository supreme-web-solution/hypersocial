<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calendar, LayoutGrid, Megaphone, Plus, Share2, Sparkles } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const contentNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Posts',
        href: '/promotion/posts',
        icon: Megaphone,
    },
    {
        title: 'Calendar',
        href: '/promotion/calendar',
        icon: Calendar,
    },
];

const settingsNavItems: NavItem[] = [
    {
        title: 'Post context',
        href: '/settings/post-context',
        icon: Sparkles,
    },
    {
        title: 'Social accounts',
        href: '/settings/social-traffic',
        icon: Share2,
    },
];

const footerNavItems: NavItem[] = [];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" class="overflow-x-hidden border-none">
        <SidebarHeader class="gap-2 overflow-x-hidden p-2">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="min-w-0 hover:bg-sidebar-accent/80">
                        <Link :href="dashboard()" class="min-w-0">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>

            <SidebarGroup class="p-0 group-data-[collapsible=icon]:hidden">
                <SidebarGroupContent class="min-w-0 px-0">
                    <SidebarMenu>
                        <SidebarMenuItem>
                            <SidebarMenuButton as-child class="bg-primary text-primary-foreground hover:bg-primary/90 hover:text-primary-foreground">
                                <Link href="/promotion/posts">
                                    <Plus class="size-4" />
                                    <span>New post</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </SidebarGroupContent>
            </SidebarGroup>
        </SidebarHeader>

        <SidebarContent class="gap-0 overflow-x-hidden overflow-y-auto">
            <NavMain label="Content" :items="contentNavItems" />
            <NavMain label="Settings" :items="settingsNavItems" />
        </SidebarContent>

        <SidebarFooter class="overflow-x-hidden border-t border-sidebar-border/60 pt-2">
            <NavFooter v-if="footerNavItems.length" :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

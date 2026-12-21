<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Home, Users, MessageCircle, Newspaper, Search, CircleUser, PanelLeftClose, PanelLeftOpen, ShieldCheck } from '@lucide/vue';
import type { Component } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';

const page = usePage();
const authUserId = computed(() => (page.props.auth as any)?.user?.id as number | undefined);
const isAdmin = computed(() => !!(page.props.auth as any)?.user?.is_admin);
const { state, toggleSidebar } = useSidebar();

const navItems = computed<{ title: string; href: string; icon: Component }[]>(() => [
    { title: 'Лента', href: '/feed', icon: Home },
    isAdmin.value
        ? { title: 'Пользователи', href: '/admin/users', icon: Users }
        : { title: 'Друзья', href: '/friends', icon: Users },
    { title: 'Сообщения', href: '/chats', icon: MessageCircle },
    { title: 'Сообщества', href: '/pages', icon: Newspaper },
    { title: 'Поиск', href: '/search', icon: Search },
]);
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/feed">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <nav class="lynqon-sidebar-nav">
                <Link
                    v-for="item in navItems"
                    :key="item.href"
                    :href="item.href"
                    class="lynqon-sidebar-nav__item"
                    :class="{ 'lynqon-sidebar-nav__item--active': $page.url.startsWith(item.href) }"
                >
                    <component :is="item.icon" class="lynqon-sidebar-nav__icon" :size="20" />
                    <span class="lynqon-sidebar-nav__label">{{ item.title }}</span>
                </Link>

                <div class="lynqon-sidebar-nav__divider"></div>

                <Link
                    v-if="authUserId"
                    :href="`/users/${authUserId}`"
                    class="lynqon-sidebar-nav__item"
                    :class="{ 'lynqon-sidebar-nav__item--active': $page.url.startsWith(`/users/${authUserId}`) }"
                >
                    <CircleUser class="lynqon-sidebar-nav__icon" :size="20" />
                    <span class="lynqon-sidebar-nav__label">Мой профиль</span>
                </Link>

                <template v-if="isAdmin">
                    <div class="lynqon-sidebar-nav__divider"></div>
                    <Link
                        href="/admin"
                        class="lynqon-sidebar-nav__item lynqon-sidebar-nav__item--admin"
                        :class="{ 'lynqon-sidebar-nav__item--active': $page.url === '/admin' }"
                    >
                        <ShieldCheck class="lynqon-sidebar-nav__icon" :size="20" />
                        <span class="lynqon-sidebar-nav__label">Администрирование</span>
                    </Link>
                </template>

                <div class="lynqon-sidebar-nav__divider"></div>

                <button
                    class="lynqon-sidebar-nav__item lynqon-sidebar-nav__item--trigger"
                    type="button"
                    @click="toggleSidebar"
                >
                    <PanelLeftClose v-if="state === 'expanded'" class="lynqon-sidebar-nav__icon" :size="20" />
                    <PanelLeftOpen v-else class="lynqon-sidebar-nav__icon" :size="20" />
                    <span class="lynqon-sidebar-nav__label">Свернуть</span>
                </button>
            </nav>
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

<style scoped>
.lynqon-sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px 4px;
}

.lynqon-sidebar-nav__item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    color: var(--lynqon-text-muted);
    text-decoration: none;
    transition: background 0.2s ease, color 0.2s ease;
    background: none;
    border: none;
    cursor: pointer;
    width: 100%;
    text-align: left;
    font-family: inherit;
}

.lynqon-sidebar-nav__item:hover {
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text);
}

.lynqon-sidebar-nav__item--active {
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-accent);
    font-weight: 600;
}

.lynqon-sidebar-nav__icon {
    flex-shrink: 0;
    width: 20px;
    height: 20px;
}

.lynqon-sidebar-nav__label {
    white-space: nowrap;
    overflow: hidden;
}

.lynqon-sidebar-nav__divider {
    height: 1px;
    background: var(--lynqon-border);
    margin: 6px 8px;
}

/* Collapsed (icon-only) mode */
:global([data-state="collapsed"] .lynqon-sidebar-nav__label) {
    display: none;
}

:global([data-state="collapsed"] .lynqon-sidebar-nav__item) {
    justify-content: center;
    padding-left: 0;
    padding-right: 0;
}

:global([data-state="collapsed"] .lynqon-sidebar-nav__divider) {
    margin-left: 4px;
    margin-right: 4px;
}
</style>

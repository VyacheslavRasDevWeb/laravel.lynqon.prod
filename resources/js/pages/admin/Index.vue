<template>
    <Head title="Панель администратора" />
    <div class="admin-page">
            <h1 class="admin-page__title">Панель администратора</h1>

            <!-- Tabs -->
            <div class="admin-tabs">
                <button
                    class="admin-tabs__btn"
                    :class="{ 'admin-tabs__btn--active': activeTab === 'users' }"
                    @click="activeTab = 'users'"
                >
                    Пользователи
                    <span class="admin-tabs__count">{{ users.total }}</span>
                </button>
                <button
                    class="admin-tabs__btn"
                    :class="{ 'admin-tabs__btn--active': activeTab === 'pages' }"
                    @click="activeTab = 'pages'"
                >
                    Сообщества
                    <span class="admin-tabs__count">{{ pages.total }}</span>
                </button>
            </div>

            <!-- Users tab -->
            <div v-if="activeTab === 'users'">
                <div class="admin-list">
                    <div
                        v-for="user in users.data"
                        :key="user.id"
                        class="admin-list__item"
                    >
                        <div class="admin-list__info">
                            <img
                                v-if="user.avatar"
                                :src="'/storage/' + user.avatar"
                                :alt="user.name"
                                class="admin-list__avatar"
                            />
                            <div v-else class="admin-list__avatar admin-list__avatar--placeholder">
                                {{ user.name[0]?.toUpperCase() }}
                            </div>
                            <div class="admin-list__meta">
                                <div class="admin-list__name">
                                    {{ user.name }}
                                    <span v-if="user.is_admin" class="admin-list__badge admin-list__badge--admin">Администратор</span>
                                </div>
                                <div class="admin-list__sub">{{ user.email }}</div>
                                <div class="admin-list__sub">
                                    Постов: {{ user.posts_count }} ·
                                    Зарегистрирован: {{ formatDate(user.created_at) }}
                                    <span v-if="!user.email_verified_at" class="admin-list__badge admin-list__badge--warn">Не подтверждён</span>
                                </div>
                            </div>
                        </div>
                        <div class="admin-list__actions">
                            <Link :href="`/users/${user.id}`" class="admin-list__btn admin-list__btn--view">
                                Профиль
                            </Link>
                            <button
                                v-if="!user.is_admin"
                                class="admin-list__btn admin-list__btn--danger"
                                @click="confirmDeleteUser(user)"
                            >
                                Удалить
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pagination users -->
                <div v-if="users.last_page > 1" class="admin-pagination">
                    <Link
                        v-for="p in users.last_page"
                        :key="p"
                        :href="users.links.find(l => l.label == p)?.url ?? '#'"
                        class="admin-pagination__btn"
                        :class="{ 'admin-pagination__btn--active': p === users.current_page }"
                        preserve-scroll
                    >{{ p }}</Link>
                </div>
            </div>

            <!-- Pages tab -->
            <div v-if="activeTab === 'pages'">
                <div class="admin-list">
                    <div
                        v-for="page in pages.data"
                        :key="page.id"
                        class="admin-list__item"
                    >
                        <div class="admin-list__info">
                            <img
                                v-if="page.avatar"
                                :src="'/storage/' + page.avatar"
                                :alt="page.name"
                                class="admin-list__avatar"
                            />
                            <div v-else class="admin-list__avatar admin-list__avatar--placeholder">
                                {{ page.name[0]?.toUpperCase() }}
                            </div>
                            <div class="admin-list__meta">
                                <div class="admin-list__name">{{ page.name }}</div>
                                <div class="admin-list__sub">
                                    Администратор: {{ page.admin?.name ?? '—' }}
                                </div>
                                <div class="admin-list__sub">
                                    Подписчиков: {{ page.subscribers_count }} ·
                                    Постов: {{ page.posts_count }} ·
                                    Создано: {{ formatDate(page.created_at) }}
                                </div>
                            </div>
                        </div>
                        <div class="admin-list__actions">
                            <Link :href="`/pages/${page.slug}`" class="admin-list__btn admin-list__btn--view">
                                Открыть
                            </Link>
                            <button
                                class="admin-list__btn admin-list__btn--danger"
                                @click="confirmDeletePage(page)"
                            >
                                Удалить
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pagination pages -->
                <div v-if="pages.last_page > 1" class="admin-pagination">
                    <Link
                        v-for="p in pages.last_page"
                        :key="p"
                        :href="pages.links.find(l => l.label == p)?.url ?? '#'"
                        class="admin-pagination__btn"
                        :class="{ 'admin-pagination__btn--active': p === pages.current_page }"
                        preserve-scroll
                    >{{ p }}</Link>
                </div>
            </div>
        </div>

        <!-- Confirm modal -->
        <Teleport to="body">
            <div v-if="confirmModal.show" class="admin-modal-overlay" @click.self="cancelConfirm">
                <div class="admin-modal">
                    <p class="admin-modal__text">{{ confirmModal.message }}</p>
                    <div class="admin-modal__actions">
                        <button class="admin-list__btn admin-list__btn--view" @click="cancelConfirm">Отмена</button>
                        <button class="admin-list__btn admin-list__btn--danger" @click="executeConfirm">Удалить</button>
                    </div>
                </div>
            </div>
        </Teleport>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'

const props = defineProps<{
    users: {
        data: Array<{
            id: number
            name: string
            email: string
            avatar: string | null
            is_admin: boolean
            email_verified_at: string | null
            posts_count: number
            created_at: string
        }>
        current_page: number
        last_page: number
        total: number
        links: Array<{ label: string; url: string | null }>
    }
    pages: {
        data: Array<{
            id: number
            name: string
            slug: string
            avatar: string | null
            admin: { id: number; name: string } | null
            subscribers_count: number
            posts_count: number
            created_at: string
        }>
        current_page: number
        last_page: number
        total: number
        links: Array<{ label: string; url: string | null }>
    }
}>()

const activeTab = ref<'users' | 'pages'>('users')

const confirmModal = ref({
    show: false,
    message: '',
    action: null as (() => void) | null,
})

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

function confirmDeleteUser(user: { id: number; name: string }) {
    confirmModal.value = {
        show: true,
        message: `Удалить пользователя «${user.name}»? Все его данные и посты будут удалены безвозвратно.`,
        action: () => router.delete(`/admin/users/${user.id}`, { preserveScroll: true }),
    }
}

function confirmDeletePage(page: { id: number; name: string; slug: string }) {
    confirmModal.value = {
        show: true,
        message: `Удалить сообщество «${page.name}»? Все посты сообщества будут удалены безвозвратно.`,
        action: () => router.delete(`/admin/pages/${page.id}`, { preserveScroll: true }),
    }
}

function cancelConfirm() {
    confirmModal.value.show = false
    confirmModal.value.action = null
}

function executeConfirm() {
    confirmModal.value.action?.()
    cancelConfirm()
}
</script>

<style scoped>
.admin-page {
    max-width: 900px;
    margin: 0 auto;
    padding: 28px 16px;
}

.admin-page__title {
    font-size: 22px;
    font-weight: 700;
    color: var(--lynqon-text);
    margin-bottom: 24px;
}

/* Tabs */
.admin-tabs {
    display: flex;
    gap: 4px;
    margin-bottom: 20px;
    border-bottom: 2px solid var(--lynqon-border);
}

.admin-tabs__btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 10px 20px;
    font-size: 14px;
    font-weight: 600;
    color: var(--lynqon-text-muted);
    background: none;
    border: none;
    border-bottom: 2px solid transparent;
    margin-bottom: -2px;
    cursor: pointer;
    transition: color 0.15s, border-color 0.15s;
}

.admin-tabs__btn:hover {
    color: var(--lynqon-text);
}

.admin-tabs__btn--active {
    color: var(--lynqon-accent);
    border-bottom-color: var(--lynqon-accent);
}

.admin-tabs__count {
    font-size: 12px;
    font-weight: 600;
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text-muted);
    border-radius: 10px;
    padding: 1px 7px;
}

/* List */
.admin-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.admin-list__item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    background: var(--lynqon-bg-surface);
    border: 1px solid var(--lynqon-border-subtle);
    border-radius: 10px;
    padding: 14px 16px;
}

.admin-list__info {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
}

.admin-list__avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    flex-shrink: 0;
}

.admin-list__avatar--placeholder {
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text-muted);
    font-size: 18px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}

.admin-list__meta {
    min-width: 0;
}

.admin-list__name {
    font-size: 14px;
    font-weight: 600;
    color: var(--lynqon-text);
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.admin-list__sub {
    font-size: 13px;
    color: var(--lynqon-text-muted);
    margin-top: 2px;
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.admin-list__badge {
    font-size: 11px;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 8px;
}

.admin-list__badge--admin {
    background: oklch(48% 0.194 149.214 / 0.12);
    color: var(--lynqon-accent);
}

.admin-list__badge--warn {
    background: oklch(70% 0.15 60 / 0.15);
    color: oklch(55% 0.15 60);
}

.admin-list__actions {
    display: flex;
    gap: 8px;
    flex-shrink: 0;
}

.admin-list__btn {
    padding: 6px 14px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: opacity 0.15s;
}

.admin-list__btn:hover {
    opacity: 0.82;
}

.admin-list__btn--view {
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text);
}

.admin-list__btn--danger {
    background: oklch(55% 0.2 25);
    color: #fff;
}

/* Pagination */
.admin-pagination {
    display: flex;
    gap: 4px;
    margin-top: 16px;
    flex-wrap: wrap;
}

.admin-pagination__btn {
    padding: 5px 11px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text-muted);
    text-decoration: none;
    transition: background 0.12s;
}

.admin-pagination__btn--active {
    background: var(--lynqon-accent);
    color: #fff;
}

/* Modal */
.admin-modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}

.admin-modal {
    background: var(--lynqon-bg-surface);
    border-radius: 14px;
    padding: 28px 32px;
    max-width: 420px;
    width: 100%;
    box-shadow: var(--lynqon-shadow);
}

.admin-modal__text {
    font-size: 15px;
    color: var(--lynqon-text);
    margin-bottom: 20px;
    line-height: 1.5;
}

.admin-modal__actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
}
</style>

<template>
    <Head title="Пользователи" />
    <div class="admin-users-page">
            <div class="admin-users-page__header">
                <h1 class="admin-users-page__title">Пользователи</h1>
                <span class="admin-users-page__total">Всего: {{ users.total }}</span>
            </div>

            <!-- Search -->
            <form class="admin-users-search" @submit.prevent="search">
                <div class="admin-users-search__wrap">
                    <Search class="admin-users-search__icon" :size="16" />
                    <input
                        v-model="query"
                        type="text"
                        placeholder="Поиск по имени, email или username..."
                        class="admin-users-search__input"
                        autocomplete="off"
                    />
                    <button v-if="query" type="button" class="admin-users-search__clear" @click="clearSearch">
                        <X :size="14" />
                    </button>
                </div>
                <button type="submit" class="admin-users-search__btn">Найти</button>
            </form>

            <!-- Results info -->
            <p v-if="searchQuery" class="admin-users-page__results-info">
                Результаты поиска по «{{ searchQuery }}» — найдено {{ users.total }}
            </p>

            <!-- List -->
            <div class="admin-users-list">
                <div
                    v-for="user in users.data"
                    :key="user.id"
                    class="admin-users-card"
                >
                    <Link :href="`/users/${user.id}`" class="admin-users-card__link">
                        <div class="admin-users-card__avatar-wrap">
                            <img
                                v-if="user.avatar"
                                :src="'/storage/' + user.avatar"
                                :alt="user.name"
                                class="admin-users-card__avatar"
                            />
                            <div v-else class="admin-users-card__avatar admin-users-card__avatar--placeholder">
                                {{ user.name[0]?.toUpperCase() }}
                            </div>
                        </div>
                        <div class="admin-users-card__info">
                            <div class="admin-users-card__name">
                                {{ user.name }}
                                <span v-if="user.is_admin" class="admin-users-card__badge admin-users-card__badge--admin">
                                    Администратор
                                </span>
                                <span v-if="!user.email_verified_at" class="admin-users-card__badge admin-users-card__badge--warn">
                                    Не подтверждён
                                </span>
                            </div>
                            <div class="admin-users-card__sub">
                                {{ user.email }}
                                <template v-if="user.username"> · @{{ user.username }}</template>
                            </div>
                            <div class="admin-users-card__sub">
                                Постов: {{ user.posts_count }} ·
                                Зарегистрирован {{ formatDate(user.created_at) }}
                            </div>
                        </div>
                    </Link>

                    <div class="admin-users-card__actions">
                        <button
                            v-if="!user.is_admin"
                            class="admin-users-card__del-btn"
                            :disabled="deleting === user.id"
                            @click="confirmDelete(user)"
                            title="Удалить пользователя"
                        >
                            <Trash2 :size="15" />
                        </button>
                    </div>
                </div>

                <div v-if="users.data.length === 0" class="admin-users-page__empty">
                    <UserX :size="40" style="opacity:0.25; margin-bottom: 10px;" />
                    <p>{{ searchQuery ? 'Пользователей не найдено.' : 'Нет пользователей.' }}</p>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="users.last_page > 1" class="admin-users-pagination">
                <Link
                    v-for="link in paginationLinks"
                    :key="link.label"
                    :href="link.url ?? '#'"
                    class="admin-users-pagination__btn"
                    :class="{
                        'admin-users-pagination__btn--active': link.active,
                        'admin-users-pagination__btn--disabled': !link.url,
                    }"
                    preserve-scroll
                    v-html="link.label"
                />
            </div>
        </div>

        <!-- Confirm modal -->
        <Teleport to="body">
            <div v-if="modal.show" class="admin-modal-overlay" @click.self="cancelModal">
                <div class="admin-modal">
                    <p class="admin-modal__text">{{ modal.message }}</p>
                    <div class="admin-modal__actions">
                        <button class="admin-users-card__btn admin-users-card__btn--secondary" @click="cancelModal">
                            Отмена
                        </button>
                        <button class="admin-users-card__btn admin-users-card__btn--danger" @click="executeModal">
                            Удалить
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import { Search, X, Trash2, UserX } from '@lucide/vue'

interface AdminUser {
    id: number
    name: string
    username?: string
    email: string
    avatar: string | null
    is_admin: boolean
    email_verified_at: string | null
    posts_count: number
    created_at: string
}

interface PaginationLink {
    url: string | null
    label: string
    active: boolean
}

const props = defineProps<{
    users: {
        data: AdminUser[]
        current_page: number
        last_page: number
        total: number
        links: PaginationLink[]
    }
    searchQuery: string
}>()

const query = ref(props.searchQuery)
const deleting = ref<number | null>(null)

const modal = ref({
    show: false,
    message: '',
    action: null as (() => void) | null,
})

const paginationLinks = props.users.links.filter(
    l => !['&laquo; Previous', 'Next &raquo;', '&laquo; Предыдущая', 'Следующая &raquo;'].includes(l.label)
)

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' })
}

function search(): void {
    router.get('/admin/users', { q: query.value || undefined }, { preserveState: true, replace: true })
}

function clearSearch(): void {
    query.value = ''
    router.get('/admin/users', {}, { preserveState: true, replace: true })
}

function confirmDelete(user: AdminUser): void {
    modal.value = {
        show: true,
        message: `Удалить пользователя «${user.name}»? Все его посты и данные будут удалены безвозвратно.`,
        action: () => {
            deleting.value = user.id
            router.delete(`/admin/users/${user.id}`, {
                onFinish: () => { deleting.value = null },
            })
        },
    }
}

function cancelModal(): void {
    modal.value.show = false
    modal.value.action = null
}

function executeModal(): void {
    modal.value.action?.()
    cancelModal()
}
</script>

<style scoped>
.admin-users-page {
    max-width: 820px;
    margin: 0 auto;
    padding: 28px 16px 48px;
}

.admin-users-page__header {
    display: flex;
    align-items: baseline;
    gap: 12px;
    margin-bottom: 20px;
}

.admin-users-page__title {
    font-size: 22px;
    font-weight: 700;
    color: var(--lynqon-text);
}

.admin-users-page__total {
    font-size: 14px;
    color: var(--lynqon-text-muted);
}

.admin-users-page__results-info {
    font-size: 13px;
    color: var(--lynqon-text-muted);
    margin-bottom: 12px;
}

.admin-users-page__empty {
    text-align: center;
    padding: 48px 0;
    color: var(--lynqon-text-muted);
    font-size: 14px;
    display: flex;
    flex-direction: column;
    align-items: center;
}

/* Search */
.admin-users-search {
    display: flex;
    gap: 8px;
    margin-bottom: 16px;
}

.admin-users-search__wrap {
    flex: 1;
    display: flex;
    align-items: center;
    background: var(--lynqon-bg-surface);
    border: 1px solid var(--lynqon-border);
    border-radius: 9px;
    padding: 0 12px;
    gap: 8px;
    transition: border-color 0.15s;
}

.admin-users-search__wrap:focus-within {
    border-color: var(--lynqon-accent);
}

.admin-users-search__icon {
    color: var(--lynqon-text-subtle);
    flex-shrink: 0;
}

.admin-users-search__input {
    flex: 1;
    border: none;
    background: transparent;
    font-size: 14px;
    color: var(--lynqon-text);
    padding: 10px 0;
    outline: none;
    font-family: inherit;
}

.admin-users-search__input::placeholder {
    color: var(--lynqon-text-subtle);
}

.admin-users-search__clear {
    background: none;
    border: none;
    cursor: pointer;
    color: var(--lynqon-text-subtle);
    padding: 2px;
    display: flex;
    align-items: center;
}

.admin-users-search__btn {
    padding: 10px 18px;
    background: var(--lynqon-accent);
    color: #fff;
    border: none;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    font-family: inherit;
    transition: opacity 0.15s;
}

.admin-users-search__btn:hover {
    opacity: 0.88;
}

/* List */
.admin-users-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.admin-users-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background: var(--lynqon-bg-surface);
    border: 1px solid var(--lynqon-border-subtle);
    border-radius: 11px;
    padding: 12px 14px;
    transition: box-shadow 0.15s;
}

.admin-users-card:hover {
    box-shadow: var(--lynqon-shadow-sm);
}

.admin-users-card__link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    flex: 1;
    min-width: 0;
}

.admin-users-card__avatar-wrap {
    flex-shrink: 0;
}

.admin-users-card__avatar {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    object-fit: cover;
}

.admin-users-card__avatar--placeholder {
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text-muted);
    font-size: 18px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
}

.admin-users-card__info {
    min-width: 0;
}

.admin-users-card__name {
    font-size: 14px;
    font-weight: 600;
    color: var(--lynqon-text);
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.admin-users-card__sub {
    font-size: 13px;
    color: var(--lynqon-text-muted);
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.admin-users-card__badge {
    font-size: 11px;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 8px;
}

.admin-users-card__badge--admin {
    background: oklch(48% 0.194 149.214 / 0.12);
    color: var(--lynqon-accent);
}

.admin-users-card__badge--warn {
    background: oklch(70% 0.15 60 / 0.15);
    color: oklch(55% 0.15 60);
}

.admin-users-card__actions {
    flex-shrink: 0;
}

.admin-users-card__del-btn {
    width: 34px;
    height: 34px;
    border-radius: 8px;
    border: none;
    background: oklch(55% 0.2 25 / 0.1);
    color: oklch(55% 0.2 25);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.15s;
}

.admin-users-card__del-btn:hover {
    background: oklch(55% 0.2 25 / 0.2);
}

.admin-users-card__del-btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.admin-users-card__btn {
    padding: 8px 16px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    font-family: inherit;
}

.admin-users-card__btn--secondary {
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text);
}

.admin-users-card__btn--danger {
    background: oklch(55% 0.2 25);
    color: #fff;
}

/* Pagination */
.admin-users-pagination {
    display: flex;
    gap: 4px;
    margin-top: 20px;
    flex-wrap: wrap;
    justify-content: center;
}

.admin-users-pagination__btn {
    padding: 6px 12px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: 600;
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text-muted);
    text-decoration: none;
    transition: background 0.12s;
}

.admin-users-pagination__btn--active {
    background: var(--lynqon-accent);
    color: #fff;
}

.admin-users-pagination__btn--disabled {
    opacity: 0.4;
    pointer-events: none;
}

/* Modal (shared with admin/Index) */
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

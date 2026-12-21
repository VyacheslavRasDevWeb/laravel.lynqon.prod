<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Newspaper, Search } from '@lucide/vue';
import PageCard from '@/components/social/PageCard.vue';

interface PublicPage {
    id: number;
    name: string;
    slug: string;
    description?: string;
    avatar?: string;
    avatar_url?: string | null;
    cover?: string;
    cover_url?: string | null;
    subscribers_count: number;
    admin: { name: string };
}

interface Paginator {
    data: PublicPage[];
    current_page: number;
    last_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

const props = defineProps<{
    subscribedPages: PublicPage[];
    otherPages: Paginator;
    subscribedIds: number[];
    searchQuery: string;
}>();

const searchValue = ref(props.searchQuery);

function search(): void {
    router.get('/pages', { q: searchValue.value }, { preserveState: true });
}
</script>

<template>
    <Head title="Сообщества" />

    <div class="pages-page">
        <!-- Header -->
        <div class="section-header" style="margin-bottom: 16px;">
            <h1 class="section-header__title">Сообщества</h1>
            <Link href="/pages/create" class="btn btn--primary btn--sm">+ Создать</Link>
        </div>

        <!-- Search bar -->
        <div class="pages-search">
            <form @submit.prevent="search" style="display: flex; gap: 8px;">
                <div class="pages-search__input-wrap">
                    <Search :size="16" class="pages-search__icon" />
                    <input
                        v-model="searchValue"
                        class="input pages-search__input"
                        placeholder="Поиск по названию сообщества..."
                    />
                </div>
                <button type="submit" class="btn btn--primary">Найти</button>
            </form>
        </div>

        <!-- Subscribed communities -->
        <template v-if="subscribedPages.length > 0">
            <div class="pages-section-title">Мои подписки</div>
            <div class="pages-grid" style="margin-bottom: 24px;">
                <PageCard
                    v-for="page in subscribedPages"
                    :key="page.id"
                    :page="page"
                    :subscribed="true"
                />
            </div>
        </template>

        <!-- All other communities -->
        <div class="pages-section-title">
            {{ searchQuery ? `Результаты поиска: «${searchQuery}»` : 'Все сообщества' }}
        </div>

        <div v-if="otherPages.data.length === 0 && subscribedPages.length === 0" class="feed__empty">
            <Newspaper :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
            <p class="feed__empty-text">
                {{ searchQuery ? 'По вашему запросу ничего не найдено.' : 'Сообществ пока нет. Создайте первое!' }}
            </p>
            <Link v-if="!searchQuery" href="/pages/create" class="btn btn--primary">Создать сообщество</Link>
        </div>

        <div v-else-if="otherPages.data.length === 0 && subscribedPages.length > 0 && searchQuery === ''" class="feed__empty" style="background: none; border: none; padding: 20px;">
            <p style="font-size: 14px; color: var(--lynqon-text-muted);">Вы подписаны на все доступные сообщества.</p>
        </div>

        <div v-else class="pages-grid">
            <PageCard
                v-for="page in otherPages.data"
                :key="page.id"
                :page="page"
                :subscribed="subscribedIds.includes(page.id)"
            />
        </div>

        <div v-if="otherPages.last_page > 1" class="pagination">
            <a v-if="otherPages.prev_page_url" :href="otherPages.prev_page_url" class="pagination__btn">← Назад</a>
            <span class="pagination__btn pagination__btn--active">{{ otherPages.current_page }} / {{ otherPages.last_page }}</span>
            <a v-if="otherPages.next_page_url" :href="otherPages.next_page_url" class="pagination__btn">Вперёд →</a>
        </div>
    </div>
</template>

<style scoped>
.pages-page {
    width: 100%;
    padding: 20px;
    box-sizing: border-box;
}

/* Search */
.pages-search {
    margin-bottom: 20px;
}

.pages-search__input-wrap {
    position: relative;
    flex: 1;
}

.pages-search__icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--lynqon-text-subtle);
    pointer-events: none;
}

.pages-search__input {
    padding-left: 38px;
}

/* Section title */
.pages-section-title {
    font-size: 13px;
    font-weight: 600;
    color: var(--lynqon-text-muted);
    text-transform: uppercase;
    letter-spacing: 0.07em;
    margin-bottom: 12px;
}

/* Grid */
.pages-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 16px;
}

@media (max-width: 640px) {
    .pages-grid {
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 12px;
    }
}

@media (max-width: 400px) {
    .pages-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }
}
</style>

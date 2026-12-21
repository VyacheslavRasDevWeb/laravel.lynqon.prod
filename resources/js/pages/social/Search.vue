<script setup lang="ts">
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Search as SearchIcon } from '@lucide/vue';
import FriendCard from '@/components/social/FriendCard.vue';
import PageCard from '@/components/social/PageCard.vue';

interface SearchUser {
    id: number;
    name: string;
    username?: string;
    avatar?: string;
    bio?: string;
    friendship_status: 'none' | 'friends' | 'pending_sent';
}

interface SearchPage {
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

const props = defineProps<{
    query: string;
    users: SearchUser[];
    pages: SearchPage[];
}>();

const searchValue = ref(props.query);

function search(): void {
    router.get('/search', { q: searchValue.value }, { preserveState: true });
}
</script>

<template>
    <Head title="Поиск" />

    <div class="search-page">
        <div class="section-header" style="margin-bottom: 16px;">
            <h1 class="section-header__title">Поиск</h1>
        </div>

        <div class="search-bar">
            <form @submit.prevent="search" style="display: flex; gap: 8px;">
                <input
                    v-model="searchValue"
                    class="input input--search"
                    placeholder="Поиск людей и сообществ..."
                    autofocus
                />
                <button type="submit" class="btn btn--primary">Найти</button>
            </form>
        </div>

        <template v-if="query">
            <div v-if="users.length === 0 && pages.length === 0" class="search-results__empty">
                <SearchIcon :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
                <p>По запросу «{{ query }}» ничего не найдено.</p>
            </div>

            <template v-else>
                <div v-if="users.length > 0">
                    <div class="search-results__section-title">Люди</div>
                    <div class="search-results">
                        <FriendCard
                            v-for="user in users"
                            :key="user.id"
                            :user="user"
                            mode="suggestion"
                            :friendship-status="user.friendship_status"
                        />
                    </div>
                </div>

                <div v-if="pages.length > 0" style="margin-top: 8px;">
                    <div class="search-results__section-title">Сообщества</div>
                    <div class="pages-grid">
                        <PageCard
                            v-for="page in pages"
                            :key="page.id"
                            :page="page"
                            :subscribed="false"
                        />
                    </div>
                </div>
            </template>
        </template>

        <div v-else class="search-results__empty">
            <SearchIcon :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
            <p>Введите имя или название сообщества для поиска.</p>
        </div>
    </div>
</template>

<style scoped>
.search-page {
    width: 100%;
    padding: 20px;
    box-sizing: border-box;
}

.pages-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 14px;
    margin-top: 8px;
}

@media (max-width: 640px) {
    .pages-grid {
        grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
        gap: 10px;
    }
}
</style>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Globe } from '@lucide/vue';
import PostCard from '@/components/social/PostCard.vue';
import PostForm from '@/components/social/PostForm.vue';

interface Post {
    id: number;
    content: string;
    created_at: string;
    user: { id: number; name: string; username?: string; avatar?: string };
    public_page?: { id: number; name: string; slug: string } | null;
    media: { id: number; file_path: string; type: 'image' | 'video' }[];
}

interface Paginator {
    data: Post[];
    current_page: number;
    last_page: number;
    prev_page_url?: string;
    next_page_url?: string;
}

defineProps<{
    posts: Paginator;
}>();
</script>

<template>
    <Head title="Лента" />

    <div class="feed-page">
        <PostForm />

        <div class="feed">
            <PostCard
                v-for="post in posts.data"
                :key="post.id"
                :post="post"
            />

            <div v-if="posts.data.length === 0" class="feed__empty">
                <Globe :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
                <p class="feed__empty-text">
                    Здесь пока нет записей. Добавьте друзей или подпишитесь на сообщества.
                </p>
            </div>
        </div>

        <div v-if="posts.last_page > 1" class="pagination">
            <a
                v-if="posts.prev_page_url"
                :href="posts.prev_page_url"
                class="pagination__btn"
            >
                ← Назад
            </a>
            <span class="pagination__btn pagination__btn--active">
                {{ posts.current_page }} / {{ posts.last_page }}
            </span>
            <a
                v-if="posts.next_page_url"
                :href="posts.next_page_url"
                class="pagination__btn"
            >
                Вперёд →
            </a>
        </div>
    </div>
</template>

<style scoped>
.feed-page {
    max-width: 760px;
    margin: 0 auto;
    padding: 20px 20px 40px;
    width: 100%;
    box-sizing: border-box;
}
</style>

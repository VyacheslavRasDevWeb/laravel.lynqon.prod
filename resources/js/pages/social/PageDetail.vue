<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Globe, FileText, Users } from '@lucide/vue';
import PostCard from '@/components/social/PostCard.vue';
import PostForm from '@/components/social/PostForm.vue';
import UserAvatar from '@/components/social/UserAvatar.vue';

interface PublicPage {
    id: number;
    name: string;
    slug: string;
    description?: string;
    avatar?: string;
    avatar_url?: string | null;
    cover?: string;
    cover_url?: string | null;
    website?: string;
    subscribers_count: number;
    admin: { id: number; name: string; username?: string; avatar?: string };
}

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

const props = defineProps<{
    page: PublicPage;
    posts: Paginator;
    isSubscribed: boolean;
    isAdmin: boolean;
    isSiteAdmin: boolean;
}>();

function deletePage(): void {
    if (!confirm(`Удалить сообщество «${props.page.name}»? Все посты будут удалены безвозвратно.`)) return;
    router.delete(`/admin/pages/${props.page.id}`);
}

const subscribeForm = useForm({});
const unsubscribeForm = useForm({});

function subscribe(): void {
    subscribeForm.post(`/pages/${props.page.id}/subscribe`);
}

function unsubscribe(): void {
    unsubscribeForm.delete(`/pages/${props.page.id}/subscribe`);
}

const pageUser = {
    name: props.page.name,
    avatar_url: props.page.avatar_url ?? null,
    avatar: props.page.avatar,
};
</script>

<template>
    <Head :title="page.name" />

    <div class="page-detail-page">
        <div class="page-detail">
            <div class="page-detail__cover-wrap">
                <img v-if="page.cover_url" :src="page.cover_url" alt="" class="page-detail__cover" />
                <div v-else class="page-detail__cover page-detail__cover--placeholder"></div>
            </div>

            <div class="page-detail__body">
                <div class="page-detail__avatar-wrap">
                    <UserAvatar :user="pageUser" size="xl" />
                </div>

                <div class="page-detail__head">
                    <div>
                        <h1 class="page-detail__name">{{ page.name }}</h1>
                        <p v-if="page.description" class="page-detail__desc">{{ page.description }}</p>
                    </div>

                    <div style="display: flex; gap: 8px; align-items: flex-start; flex-wrap: wrap;">
                        <template v-if="isAdmin">
                            <Link :href="`/pages/${page.id}/edit`" class="btn btn--secondary btn--sm" style="display: inline-flex; align-items: center; gap: 6px;">
                                <Pencil :size="14" /> Редактировать
                            </Link>
                        </template>
                        <button
                            v-if="isSiteAdmin"
                            class="btn btn--danger btn--sm"
                            @click="deletePage"
                            type="button"
                        >
                            Удалить сообщество
                        </button>
                        <template v-else-if="isSubscribed">
                            <button
                                class="btn btn--secondary btn--sm"
                                @click="unsubscribe"
                                :disabled="unsubscribeForm.processing"
                                type="button"
                            >
                                Отписаться
                            </button>
                        </template>
                        <template v-else>
                            <button
                                class="btn btn--primary btn--sm"
                                @click="subscribe"
                                :disabled="subscribeForm.processing"
                                type="button"
                            >
                                + Подписаться
                            </button>
                        </template>
                    </div>
                </div>

                <div class="page-detail__stats">
                    <div class="page-detail__stat">
                        <Users :size="16" class="page-detail__stat-icon" />
                        <span class="page-detail__stat-value">{{ page.subscribers_count }}</span>
                    </div>
                    <div class="page-detail__stat">
                        <FileText :size="16" class="page-detail__stat-icon" />
                        <span class="page-detail__stat-value">{{ posts.data.length }}</span>
                    </div>
                </div>

                <div v-if="page.website" style="margin-top: 12px;">
                    <a :href="page.website" target="_blank" rel="noopener" style="color: oklch(62.7% 0.194 149.214); font-size: 14px; display: inline-flex; align-items: center; gap: 5px;">
                        <Globe :size="14" /> {{ page.website }}
                    </a>
                </div>

                <div style="margin-top: 10px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 13px; color: var(--lynqon-text-subtle);">Администратор:</span>
                    <Link :href="`/users/${page.admin.id}`" style="font-size: 13px; color: var(--lynqon-text-muted); text-decoration: none; font-weight: 500;">
                        {{ page.admin.name }}
                    </Link>
                </div>
            </div>
        </div>

        <div class="feed-wrap">
            <PostForm v-if="isAdmin" :page-id="page.id" />

            <div class="feed">
                <PostCard v-for="post in posts.data" :key="post.id" :post="post" />

                <div v-if="posts.data.length === 0" class="feed__empty">
                    <FileText :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
                    <p class="feed__empty-text">
                        {{ isAdmin ? 'Добавьте первую публикацию в сообщество.' : 'Публикаций пока нет.' }}
                    </p>
                </div>
            </div>

            <div v-if="posts.last_page > 1" class="pagination">
                <a v-if="posts.prev_page_url" :href="posts.prev_page_url" class="pagination__btn">← Назад</a>
                <span class="pagination__btn pagination__btn--active">{{ posts.current_page }} / {{ posts.last_page }}</span>
                <a v-if="posts.next_page_url" :href="posts.next_page_url" class="pagination__btn">Вперёд →</a>
            </div>
        </div>
    </div>
</template>

<style scoped>
.page-detail-page {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
    box-sizing: border-box;
    padding: 0 0 40px;
}

.page-detail__cover-wrap {
    height: 220px;
    overflow: hidden;
}

.page-detail__cover {
    width: 100%;
    height: 220px;
    object-fit: cover;
}

.page-detail__cover--placeholder {
    background: linear-gradient(135deg, oklch(20% 0.03 200), oklch(28% 0.06 250));
}

.feed-wrap {
    max-width: 760px;
    margin: 0 auto;
    width: 100%;
    padding: 0 20px;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
</style>

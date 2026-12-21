<script setup lang="ts">
import { ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { onClickOutside } from '@vueuse/core';
import { MoreHorizontal, Pencil, Trash2, X } from '@lucide/vue';
import UserAvatar from './UserAvatar.vue';

interface PostMedia {
    id: number;
    file_path: string;
    type: 'image' | 'video';
}

interface PostUser {
    id: number;
    name: string;
    username?: string;
    avatar?: string;
    avatar_url?: string;
}

interface PublicPage {
    id: number;
    name: string;
    slug: string;
}

interface Post {
    id: number;
    content: string;
    created_at: string;
    user: PostUser;
    public_page?: PublicPage | null;
    media: PostMedia[];
}

const props = defineProps<{ post: Post }>();
const page = usePage();
const authUser = page.props.auth?.user as { id: number } | null;

const showMenu = ref(false);
const editMode = ref(false);
const editForm = useForm({ content: props.post.content });
const deleteForm = useForm({});
const menuRef = ref<HTMLDivElement | null>(null);

onClickOutside(menuRef, () => { showMenu.value = false; });

function toggleMenu(): void {
    showMenu.value = !showMenu.value;
}

function submitEdit(): void {
    editForm.patch(`/posts/${props.post.id}`, {
        onSuccess: () => { editMode.value = false; },
    });
}

function deletePost(): void {
    if (!confirm('Удалить этот пост?')) return;
    deleteForm.delete(`/posts/${props.post.id}`);
}

function formatDate(dateStr: string): string {
    const date = new Date(dateStr);
    return date.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });
}

const lightboxSrc = ref<string | null>(null);

function openLightbox(src: string): void {
    lightboxSrc.value = src;
}

function closeLightbox(): void {
    lightboxSrc.value = null;
}

const isOwner = authUser && authUser.id === props.post.user.id;
const isSiteAdmin = !!(authUser && (authUser as any).is_admin);
const mediaClass = props.post.media.length === 1
    ? 'post__media--single'
    : props.post.media.length === 2
        ? 'post__media--double'
        : 'post__media--multi';
</script>

<template>
    <article class="post">
        <header class="post__header">
            <Link :href="`/users/${post.user.id}`">
                <UserAvatar :user="post.user" size="sm" />
            </Link>
            <div class="post__author-info">
                <Link :href="`/users/${post.user.id}`" class="post__author-name">
                    {{ post.user.name }}
                </Link>
                <div class="post__meta">
                    <span class="post__date">{{ formatDate(post.created_at) }}</span>
                    <template v-if="post.public_page">
                        <span class="post__date">·</span>
                        <Link :href="`/pages/${post.public_page.id}`" class="post__page-tag">
                            {{ post.public_page.name }}
                        </Link>
                    </template>
                </div>
            </div>
            <div v-if="isOwner || isSiteAdmin" ref="menuRef" class="post__menu">
                <button class="btn btn--ghost btn--icon" @click="toggleMenu" type="button">
                    <MoreHorizontal :size="18" />
                </button>
                <div v-if="showMenu" class="dropdown__menu">
                    <button v-if="isOwner" class="dropdown__item" @click="editMode = true; showMenu = false" type="button">
                        <Pencil :size="14" style="margin-right: 6px;" />
                        Редактировать
                    </button>
                    <button class="dropdown__item dropdown__item--danger" @click="deletePost" type="button">
                        <Trash2 :size="14" style="margin-right: 6px;" />
                        Удалить
                    </button>
                </div>
            </div>
        </header>

        <template v-if="editMode">
            <form @submit.prevent="submitEdit">
                <textarea
                    v-model="editForm.content"
                    class="post-form__textarea"
                    style="margin-bottom: 10px;"
                    rows="3"
                ></textarea>
                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn--primary btn--sm" :disabled="editForm.processing">
                        Сохранить
                    </button>
                    <button type="button" class="btn btn--ghost btn--sm" @click="editMode = false">
                        Отмена
                    </button>
                </div>
            </form>
        </template>

        <template v-else>
            <p v-if="post.content" class="post__content">{{ post.content }}</p>

            <div v-if="post.media.length > 0" class="post__media" :class="mediaClass">
                <template v-for="m in post.media" :key="m.id">
                    <img
                        v-if="m.type === 'image'"
                        :src="`/storage/${m.file_path}`"
                        alt=""
                        class="post__media-item"
                        @click="openLightbox(`/storage/${m.file_path}`)"
                    />
                    <video
                        v-else
                        :src="`/storage/${m.file_path}`"
                        class="post__media-item"
                        controls
                    ></video>
                </template>
            </div>
        </template>
    </article>

    <Teleport to="body">
        <div
            v-if="lightboxSrc"
            class="chat-lightbox"
            @click="closeLightbox"
            @keydown.esc="closeLightbox"
            tabindex="-1"
        >
            <img :src="lightboxSrc" alt="" class="chat-lightbox__img" @click.stop />
            <button class="chat-lightbox__close" @click.stop="closeLightbox">
                <X :size="20" />
            </button>
        </div>
    </Teleport>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, MapPin, Globe, CalendarDays, FileText, Users, User2, Briefcase, Building2, Heart } from '@lucide/vue';
import PostCard from '@/components/social/PostCard.vue';
import UserAvatar from '@/components/social/UserAvatar.vue';
import PostForm from '@/components/social/PostForm.vue';

interface ProfileUser {
    id: number;
    name: string;
    username?: string;
    bio?: string;
    avatar?: string;
    avatar_url?: string;
    cover_photo?: string;
    cover_photo_url?: string;
    location?: string;
    website?: string;
    birth_date?: string | null;
    first_name?: string;
    last_name?: string;
    middle_name?: string;
    profession?: string;
    workplace?: string;
    marital_status?: string;
    friends_count: number;
    created_at: string;
}

const MARITAL_LABELS: Record<string, string> = {
    single: 'Не в отношениях',
    in_relationship: 'В отношениях',
    engaged: 'Помолвлен / Помолвлена',
    married: 'Женат / Замужем',
    divorced: 'Разведён / Разведена',
    widowed: 'Вдовец / Вдова',
    complicated: 'Всё сложно',
};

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
    profileUser: ProfileUser;
    posts: Paginator;
    friendshipStatus: 'none' | 'friends' | 'pending_sent' | 'pending_received' | 'self';
    friendshipId?: number | null;
}>();

const page = usePage();
const authUser = page.props.auth?.user as { id: number; is_admin?: boolean } | null;
const isViewerAdmin = !!(authUser as any)?.is_admin;

const addForm = useForm({ user_id: props.profileUser.id });
const removeForm = useForm({});
const acceptForm = useForm({});
const rejectForm = useForm({});
const requestSent = ref(false);

function sendRequest(): void {
    if (requestSent.value || addForm.processing) return;
    addForm.post('/friends', {
        onSuccess: () => { requestSent.value = true; },
        onError: () => { requestSent.value = true; },
    });
}

function removeFriend(): void {
    if (!confirm('Удалить из друзей?')) return;
    removeForm.delete(`/friends/${props.profileUser.id}`);
}

function acceptRequest(): void {
    acceptForm.patch(`/friends/${props.friendshipId}/accept`);
}

function rejectRequest(): void {
    rejectForm.delete(`/friends/${props.friendshipId}/reject`);
}

function formatDate(dateStr: string): string {
    return new Date(dateStr).toLocaleDateString('ru-RU', { month: 'long', year: 'numeric' });
}

function formatBirthDate(dateStr: string): string {
    const [y, m, d] = dateStr.substring(0, 10).split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', year: 'numeric' });
}

const fullName = computed(() => {
    const parts = [props.profileUser.last_name, props.profileUser.first_name, props.profileUser.middle_name]
        .filter(Boolean);
    return parts.join(' ');
});

const maritalLabel = computed(() =>
    props.profileUser.marital_status ? (MARITAL_LABELS[props.profileUser.marital_status] ?? '') : ''
);

const hasContactInfo = computed(() =>
    !!(fullName.value || props.profileUser.birth_date || maritalLabel.value ||
       props.profileUser.profession || props.profileUser.workplace)
);
</script>

<template>
    <Head :title="profileUser.name" />

    <div class="profile-page">
        <div class="profile">
            <div class="profile__cover-wrap">
                <img
                    v-if="profileUser.cover_photo_url"
                    :src="profileUser.cover_photo_url"
                    alt=""
                    class="profile__cover"
                />
                <div v-else class="profile__cover profile__cover--placeholder"></div>
            </div>

            <div class="profile__body">
                <div class="profile__avatar-wrap">
                    <UserAvatar
                        :user="{ name: profileUser.name, avatar_url: profileUser.avatar_url }"
                        size="xl"
                        class="profile__avatar"
                    />
                </div>

                <div class="profile__head">
                    <div class="profile__info">
                        <h1 class="profile__name">{{ profileUser.name }}</h1>
                        <span v-if="profileUser.username" class="profile__username">@{{ profileUser.username }}</span>
                    </div>

                    <div style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                        <template v-if="friendshipStatus === 'self'">
                            <a href="/settings/profile" class="btn btn--secondary btn--sm" style="display: inline-flex; align-items: center; gap: 6px;">
                                <Pencil :size="14" /> Редактировать профиль
                            </a>
                        </template>
                        <template v-else-if="!isViewerAdmin">
                            <template v-if="friendshipStatus === 'friends'">
                                <span class="badge badge--green">✓ Друзья</span>
                                <button class="btn btn--ghost btn--sm" @click="removeFriend" :disabled="removeForm.processing" type="button">
                                    Удалить из друзей
                                </button>
                            </template>
                            <template v-else-if="friendshipStatus === 'pending_sent'">
                                <span class="badge badge--yellow">Запрос отправлен</span>
                            </template>
                            <template v-else-if="friendshipStatus === 'pending_received'">
                                <button class="btn btn--primary btn--sm" @click="acceptRequest" :disabled="acceptForm.processing" type="button">
                                    Принять запрос
                                </button>
                                <button class="btn btn--ghost btn--sm" @click="rejectRequest" :disabled="rejectForm.processing" type="button">
                                    Отклонить
                                </button>
                            </template>
                            <template v-else-if="friendshipStatus === 'none'">
                                <button
                                    v-if="!requestSent"
                                    class="btn btn--primary btn--sm"
                                    @click="sendRequest"
                                    :disabled="addForm.processing"
                                    type="button"
                                >
                                    {{ addForm.processing ? 'Отправка...' : '+ Добавить в друзья' }}
                                </button>
                                <span v-else class="badge badge--green">Заявка отправлена</span>
                            </template>
                        </template>
                    </div>
                </div>

                <p v-if="profileUser.bio" class="profile__bio">{{ profileUser.bio }}</p>

                <div class="profile__stats">
                    <div class="profile__stat">
                        <Users :size="16" class="profile__stat-icon" />
                        <span class="profile__stat-value">{{ profileUser.friends_count }}</span>
                    </div>
                    <div class="profile__stat">
                        <FileText :size="16" class="profile__stat-icon" />
                        <span class="profile__stat-value">{{ posts.data.length }}</span>
                    </div>
                </div>

                <div class="profile__meta">
                    <span v-if="profileUser.location" class="profile__meta-item">
                        <MapPin :size="14" /> {{ profileUser.location }}
                    </span>
                    <span v-if="profileUser.website" class="profile__meta-item">
                        <Globe :size="14" /> <a :href="profileUser.website" target="_blank" rel="noopener">{{ profileUser.website }}</a>
                    </span>
                    <span class="profile__meta-item">
                        <CalendarDays :size="14" /> Зарегистрирован {{ formatDate(profileUser.created_at) }}
                    </span>
                </div>

                <div v-if="hasContactInfo" class="profile__contact">
                    <div v-if="fullName" class="profile__contact-item">
                        <User2 :size="14" class="profile__contact-icon" />
                        <span>{{ fullName }}</span>
                    </div>
                    <div v-if="profileUser.birth_date" class="profile__contact-item">
                        <CalendarDays :size="14" class="profile__contact-icon" />
                        <span>{{ formatBirthDate(profileUser.birth_date) }}</span>
                    </div>
                    <div v-if="maritalLabel" class="profile__contact-item">
                        <Heart :size="14" class="profile__contact-icon" />
                        <span>{{ maritalLabel }}</span>
                    </div>
                    <div v-if="profileUser.profession || profileUser.workplace" class="profile__contact-item">
                        <Briefcase :size="14" class="profile__contact-icon" />
                        <span>
                            <template v-if="profileUser.profession && profileUser.workplace">
                                {{ profileUser.profession }} · {{ profileUser.workplace }}
                            </template>
                            <template v-else>
                                {{ profileUser.profession || profileUser.workplace }}
                            </template>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="feed-wrap">
            <PostForm v-if="friendshipStatus === 'self'" />

            <div class="feed">
                <PostCard v-for="post in posts.data" :key="post.id" :post="post" />

                <div v-if="posts.data.length === 0" class="feed__empty">
                    <FileText :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
                    <p class="feed__empty-text">Публикаций пока нет.</p>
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
.profile__meta {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 12px;
}

.profile__meta-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 13px;
    color: var(--lynqon-text-muted);
}

.profile-page {
    display: flex;
    flex-direction: column;
    gap: 12px;
    width: 100%;
    box-sizing: border-box;
    padding: 0 0 40px;
}

/* Profile card stretches full width */
.profile {
    width: 100%;
}

/* Posts/feed section gets standard padding and centering */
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

.profile__cover-wrap {
    height: 200px;
    overflow: hidden;
}

.profile__cover {
    width: 100%;
    height: 200px;
    object-fit: cover;
}

.profile__cover--placeholder {
    background: var(--lynqon-cover-gradient);
}
</style>

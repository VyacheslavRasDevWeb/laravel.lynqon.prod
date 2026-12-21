<script setup lang="ts">
import { ref } from 'vue';
import { Link, useForm } from '@inertiajs/vue3';
import UserAvatar from './UserAvatar.vue';

interface FriendUser {
    id: number;
    name: string;
    username?: string;
    avatar?: string;
    bio?: string;
}

const props = defineProps<{
    user: FriendUser;
    mode?: 'friend' | 'incoming' | 'outgoing' | 'suggestion';
    friendshipId?: number;
    friendshipStatus?: 'none' | 'friends' | 'pending_sent';
}>();

const acceptForm = useForm({});
const rejectForm = useForm({});
const removeForm = useForm({});
const addForm = useForm({ user_id: props.user?.id ?? 0 });

// Track whether request was successfully sent (stays "Заявка отправлена")
const requestSent = ref(false);

function accept(): void {
    acceptForm.patch(`/friends/${props.friendshipId}/accept`);
}

function reject(): void {
    rejectForm.delete(`/friends/${props.friendshipId}/reject`);
}

function remove(): void {
    if (!confirm('Удалить из друзей?')) return;
    removeForm.delete(`/friends/${props.user.id}`);
}

function sendRequest(): void {
    if (requestSent.value || addForm.processing) return;

    addForm.post('/friends', {
        onSuccess: () => {
            requestSent.value = true;
        },
        onError: () => {
            // 422 means duplicate request already exists — treat as sent
            requestSent.value = true;
        },
    });
}
</script>

<template>
    <div class="friend-card" v-if="user">
        <Link :href="`/users/${user.id}`">
            <UserAvatar :user="user" size="sm" />
        </Link>
        <div class="friend-card__info">
            <Link :href="`/users/${user.id}`" class="friend-card__name">
                {{ user.name }}
            </Link>
            <span v-if="user.bio" class="friend-card__bio">{{ user.bio }}</span>
            <span v-else-if="user.username" class="friend-card__bio">@{{ user.username }}</span>
        </div>
        <div class="friend-card__actions">
            <template v-if="mode === 'friend'">
                <Link :href="`/users/${user.id}`" class="btn btn--secondary btn--sm">Профиль</Link>
                <button class="btn btn--ghost btn--sm" @click="remove" :disabled="removeForm.processing" type="button">
                    Удалить
                </button>
            </template>
            <template v-else-if="mode === 'incoming'">
                <button class="btn btn--primary btn--sm" @click="accept" :disabled="acceptForm.processing" type="button">
                    Принять
                </button>
                <button class="btn btn--ghost btn--sm" @click="reject" :disabled="rejectForm.processing" type="button">
                    Отклонить
                </button>
            </template>
            <template v-else-if="mode === 'outgoing'">
                <span class="badge badge--yellow">Ожидает ответа</span>
            </template>
            <template v-else-if="mode === 'suggestion'">
                <button
                    v-if="friendshipStatus === 'friends'"
                    class="btn btn--ghost btn--sm"
                    disabled
                    type="button"
                >
                    В друзьях
                </button>
                <span v-else-if="friendshipStatus === 'pending_sent' || requestSent" class="badge badge--yellow">
                    Заявка отправлена
                </span>
                <button
                    v-else
                    class="btn btn--primary btn--sm"
                    @click="sendRequest"
                    :disabled="addForm.processing"
                    type="button"
                >
                    {{ addForm.processing ? 'Отправка...' : 'Добавить' }}
                </button>
            </template>
        </div>
    </div>
</template>

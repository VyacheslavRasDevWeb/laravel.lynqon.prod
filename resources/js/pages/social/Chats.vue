<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { MessageCircle, X, Search } from '@lucide/vue';
import UserAvatar from '@/components/social/UserAvatar.vue';

interface ChatPreview {
    id: number;
    type: 'private' | 'group';
    name: string;
    avatar?: string;
    participants_count: number;
    has_unread: boolean;
    last_message?: {
        body: string;
        created_at: string;
        sender: { name: string };
    } | null;
}

interface Friend {
    id: number;
    name: string;
    username?: string;
    avatar?: string;
    avatar_url?: string | null;
}

const props = defineProps<{
    chats: ChatPreview[];
    friends: Friend[];
}>();

const showNewChatModal = ref(false);
const friendSearch = ref('');

const newChatForm = useForm({
    type: 'private' as 'private' | 'group',
    name: '',
    user_ids: [] as number[],
});

// Filter friends by search
const filteredFriends = computed(() => {
    const q = friendSearch.value.toLowerCase().trim();
    if (!q) return props.friends;
    return props.friends.filter(
        (f) =>
            f.name.toLowerCase().includes(q) ||
            (f.username && f.username.toLowerCase().includes(q))
    );
});

function toggleFriend(id: number): void {
    const idx = newChatForm.user_ids.indexOf(id);
    if (idx === -1) {
        if (newChatForm.type === 'private') {
            // Private chat — only one person
            newChatForm.user_ids = [id];
        } else {
            newChatForm.user_ids.push(id);
        }
    } else {
        newChatForm.user_ids.splice(idx, 1);
    }
}

function openModal(): void {
    newChatForm.reset();
    friendSearch.value = '';
    showNewChatModal.value = true;
}

function closeModal(): void {
    showNewChatModal.value = false;
}

function switchType(t: 'private' | 'group'): void {
    newChatForm.type = t;
    newChatForm.user_ids = []; // reset selection on type change
}

function createChat(): void {
    newChatForm.post('/chats', {
        onSuccess: () => { closeModal(); },
    });
}

function formatTime(dateStr: string): string {
    const d = new Date(dateStr);
    const now = new Date();
    const isToday = d.toDateString() === now.toDateString();
    return isToday
        ? d.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })
        : d.toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' });
}
</script>

<template>
    <Head title="Сообщения" />

    <div class="chats-page">
        <div class="section-header" style="margin-bottom: 16px;">
            <h1 class="section-header__title">Сообщения</h1>
            <button class="btn btn--primary btn--sm" @click="openModal" type="button">
                + Новый чат
            </button>
        </div>

        <div v-if="chats.length === 0" class="feed__empty">
            <MessageCircle :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
            <p class="feed__empty-text">Диалогов пока нет.</p>
            <button class="btn btn--primary" @click="openModal" type="button">Начать переписку</button>
        </div>

        <div v-else class="chat-list">
            <Link
                v-for="chat in chats"
                :key="chat.id"
                :href="`/chats/${chat.id}`"
                class="chat-list__item"
                :class="{ 'chat-list__item--unread': chat.has_unread }"
            >
                <UserAvatar :user="{ name: chat.name, avatar: chat.avatar }" size="sm" />
                <div class="chat-list__item-info">
                    <div class="chat-list__item-name">{{ chat.name }}</div>
                    <div class="chat-list__item-preview">
                        <template v-if="chat.last_message">
                            {{ chat.last_message.sender.name }}: {{ chat.last_message.body || '📎 Файл' }}
                        </template>
                        <template v-else>Нет сообщений</template>
                    </div>
                </div>
                <span v-if="chat.last_message" class="chat-list__item-time">
                    {{ formatTime(chat.last_message.created_at) }}
                </span>
            </Link>
        </div>
    </div>

    <!-- New chat modal -->
    <div v-if="showNewChatModal" class="modal-overlay" @click.self="closeModal">
        <div class="modal">
            <div class="modal__header">
                <h2 class="modal__title">Новый чат</h2>
                <button class="btn btn--ghost btn--icon" @click="closeModal" type="button">
                    <X :size="16" />
                </button>
            </div>

            <form @submit.prevent="createChat" class="modal__body">
                <!-- Chat type -->
                <div class="form-group">
                    <label class="form-label">Тип чата</label>
                    <div style="display: flex; gap: 8px;">
                        <button
                            type="button"
                            class="btn btn--sm"
                            :class="newChatForm.type === 'private' ? 'btn--primary' : 'btn--secondary'"
                            @click="switchType('private')"
                        >
                            Личный
                        </button>
                        <button
                            type="button"
                            class="btn btn--sm"
                            :class="newChatForm.type === 'group' ? 'btn--primary' : 'btn--secondary'"
                            @click="switchType('group')"
                        >
                            Групповой
                        </button>
                    </div>
                </div>

                <!-- Group name -->
                <div v-if="newChatForm.type === 'group'" class="form-group">
                    <label class="form-label">Название группы</label>
                    <input v-model="newChatForm.name" class="input" placeholder="Введите название..." />
                    <span v-if="newChatForm.errors.name" class="form-error">{{ newChatForm.errors.name }}</span>
                </div>

                <!-- Friends list -->
                <div class="form-group">
                    <label class="form-label">
                        {{ newChatForm.type === 'private' ? 'Выберите собеседника' : 'Участники' }}
                    </label>

                    <!-- No friends state -->
                    <div v-if="friends.length === 0" class="friends-empty">
                        Нет друзей для создания чата. Сначала добавьте друзей.
                    </div>

                    <template v-else>
                        <!-- Friend search -->
                        <div class="friend-search-wrap">
                            <Search :size="14" class="friend-search-icon" />
                            <input
                                v-model="friendSearch"
                                class="input friend-search-input"
                                placeholder="Поиск по имени..."
                            />
                        </div>

                        <!-- Friends list -->
                        <div class="friends-select-list">
                            <button
                                v-for="friend in filteredFriends"
                                :key="friend.id"
                                type="button"
                                class="friend-select-item"
                                :class="{ 'friend-select-item--selected': newChatForm.user_ids.includes(friend.id) }"
                                @click="toggleFriend(friend.id)"
                            >
                                <UserAvatar :user="friend" size="xs" />
                                <div class="friend-select-info">
                                    <span class="friend-select-name">{{ friend.name }}</span>
                                    <span v-if="friend.username" class="friend-select-username">@{{ friend.username }}</span>
                                </div>
                                <span v-if="newChatForm.user_ids.includes(friend.id)" class="friend-select-check">✓</span>
                            </button>

                            <div v-if="filteredFriends.length === 0" style="text-align:center; padding: 12px; color: var(--lynqon-text-subtle); font-size: 13px;">
                                Ничего не найдено
                            </div>
                        </div>
                    </template>
                </div>

                <button
                    type="submit"
                    class="btn btn--primary"
                    style="width: 100%;"
                    :disabled="newChatForm.processing || newChatForm.user_ids.length === 0"
                >
                    {{ newChatForm.processing ? 'Создание...' : 'Создать' }}
                </button>
            </form>
        </div>
    </div>
</template>

<style scoped>
.chats-page {
    width: 100%;
    padding: 20px;
    box-sizing: border-box;
}
</style>

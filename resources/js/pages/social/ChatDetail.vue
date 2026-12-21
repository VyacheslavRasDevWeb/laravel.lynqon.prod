<script setup lang="ts">
import { ref, nextTick, onMounted, computed } from 'vue';
import { Head, Link, useForm, router, usePage } from '@inertiajs/vue3';
import { onClickOutside } from '@vueuse/core';
import { ArrowLeft, Paperclip, SendHorizontal, X, FileText, UserPlus, Search } from '@lucide/vue';
import MessageBubble from '@/components/social/MessageBubble.vue';
import UserAvatar from '@/components/social/UserAvatar.vue';

interface Participant {
    id: number;
    name: string;
    username?: string;
    avatar?: string;
}

interface ChatInfo {
    id: number;
    type: 'private' | 'group';
    name: string;
    avatar?: string;
    participants: Participant[];
    created_by?: number;
}

interface Message {
    id: number;
    body: string;
    created_at: string;
    file_path?: string;
    file_type?: string;
    sender: { id: number; name: string; avatar?: string };
}

interface Paginator {
    data: Message[];
    current_page: number;
    last_page: number;
    prev_page_url?: string;
}

interface AttachItem {
    file: File;
    url: string | null;
}

interface Friend {
    id: number;
    name: string;
    username?: string;
    avatar?: string;
    avatar_url?: string | null;
}

const props = defineProps<{
    chat: ChatInfo;
    messages: Paginator;
    availableFriends: Friend[];
}>();

const page = usePage();
const authUserId = computed(() => (page.props.auth as any)?.user?.id as number | undefined);

const bottomEl = ref<HTMLDivElement | null>(null);
const messageForm = useForm({ body: '', files: [] as File[] });
const attachPreviews = ref<AttachItem[]>([]);
const lightboxSrc = ref<string | null>(null);

// Participants dropdown
const showParticipants = ref(false);
const participantsWrapEl = ref<HTMLDivElement | null>(null);
onClickOutside(participantsWrapEl, () => { showParticipants.value = false; });

// Add participants modal
const showAddModal = ref(false);
const addSearch = ref('');
const addForm = useForm({ user_ids: [] as number[] });

const filteredAvailableFriends = computed(() => {
    const q = addSearch.value.toLowerCase().trim();
    if (!q) return props.availableFriends;
    return props.availableFriends.filter(
        (f: Friend) => f.name.toLowerCase().includes(q) ||
                       (f.username && f.username.toLowerCase().includes(q))
    );
});

function scrollBottom(): void {
    nextTick(() => {
        bottomEl.value?.scrollIntoView({ behavior: 'instant' });
    });
}

onMounted(scrollBottom);

function sendMessage(): void {
    if (!messageForm.body.trim() && messageForm.files.length === 0) return;
    messageForm.post(`/chats/${props.chat.id}/messages`, {
        forceFormData: true,
        onSuccess: () => {
            attachPreviews.value.forEach((p: AttachItem) => { if (p.url) URL.revokeObjectURL(p.url); });
            attachPreviews.value = [];
            messageForm.reset();
            scrollBottom();
        },
    });
}

function handleKeydown(e: KeyboardEvent): void {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

function handleFileChange(e: Event): void {
    const input = e.target as HTMLInputElement;
    if (!input.files?.length) return;
    for (const file of Array.from(input.files)) {
        messageForm.files.push(file);
        attachPreviews.value.push({
            file,
            url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null,
        });
    }
    input.value = '';
}

function removeFile(index: number): void {
    const item = attachPreviews.value[index];
    if (item.url) URL.revokeObjectURL(item.url);
    attachPreviews.value.splice(index, 1);
    messageForm.files.splice(index, 1);
}

function openLightbox(src: string): void {
    lightboxSrc.value = src;
}

function closeLightbox(): void {
    lightboxSrc.value = null;
}

function handleLightboxKey(e: KeyboardEvent): void {
    if (e.key === 'Escape') closeLightbox();
}

function openAddModal(): void {
    addForm.reset();
    addSearch.value = '';
    showAddModal.value = true;
}

function closeAddModal(): void {
    showAddModal.value = false;
}

function toggleAddFriend(id: number): void {
    const idx = addForm.user_ids.indexOf(id);
    if (idx === -1) {
        addForm.user_ids.push(id);
    } else {
        addForm.user_ids.splice(idx, 1);
    }
}

function removeParticipant(userId: number): void {
    router.delete(`/chats/${props.chat.id}/participants/${userId}`, {
        preserveScroll: true,
    });
}

function submitAddParticipants(): void {
    addForm.post(`/chats/${props.chat.id}/participants`, {
        onSuccess: () => closeAddModal(),
    });
}

const reversedMessages = computed(() => [...props.messages.data].reverse());
</script>

<template>
    <Head :title="chat.name" />

    <div class="chat-detail-page">
    <div class="chat-detail">
        <header class="chat-detail__header">
            <Link href="/chats" class="btn btn--ghost btn--icon" style="margin-right: 4px;"><ArrowLeft :size="18" /></Link>
            <UserAvatar :user="{ name: chat.name, avatar: chat.avatar }" size="sm" />
            <div class="chat-detail__header-info">
                <div class="chat-detail__header-name">{{ chat.name }}</div>
                <div v-if="chat.type === 'group'" ref="participantsWrapEl" class="chat-detail__participants-wrap">
                    <button
                        class="chat-detail__participants-btn"
                        type="button"
                        @click="showParticipants = !showParticipants"
                    >
                        {{ chat.participants.length }} участников
                    </button>
                    <div v-if="showParticipants" class="chat-participants-dropdown">
                        <div class="chat-participants-list">
                            <div
                                v-for="p in chat.participants"
                                :key="p.id"
                                class="chat-participants-item"
                            >
                                <UserAvatar :user="p" size="xs" />
                                <div style="min-width: 0; flex: 1;">
                                    <div class="chat-participants-item__name">{{ p.name }}</div>
                                    <div v-if="p.username" class="chat-participants-item__username">@{{ p.username }}</div>
                                </div>
                                <button
                                    v-if="authUserId === chat.created_by && p.id !== authUserId"
                                    class="chat-participants-item__remove"
                                    type="button"
                                    title="Удалить из чата"
                                    @click.stop="removeParticipant(p.id)"
                                >
                                    <X :size="12" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div v-else class="chat-detail__header-sub">Личный диалог</div>
            </div>
            <button
                v-if="chat.type === 'group'"
                class="btn btn--ghost btn--icon"
                style="margin-left: auto; flex-shrink: 0;"
                title="Добавить участника"
                type="button"
                @click="openAddModal"
            >
                <UserPlus :size="18" />
            </button>
        </header>

        <div class="chat-detail__messages">
            <div v-if="messages.prev_page_url" style="text-align: center; padding: 8px;">
                <a :href="messages.prev_page_url" class="btn btn--ghost btn--sm">Загрузить раньше</a>
            </div>

            <MessageBubble
                v-for="msg in reversedMessages"
                :key="msg.id"
                :message="msg"
                :chat-type="chat.type"
                @image-click="openLightbox"
            />

            <div v-if="messages.data.length === 0" class="feed__empty" style="padding: 32px; border: none; background: none;">
                <p class="feed__empty-text">Сообщений пока нет. Начните общение!</p>
            </div>

            <div ref="bottomEl" class="chat-detail__bottom-anchor"></div>
        </div>

        <!-- Attach previews -->
        <div v-if="attachPreviews.length" class="chat-attach-preview">
            <div
                v-for="(item, i) in attachPreviews"
                :key="i"
                class="chat-attach-preview__item"
            >
                <img v-if="item.url" :src="item.url" alt="" class="chat-attach-preview__thumb" />
                <span v-else class="chat-attach-preview__icon"><FileText :size="18" /></span>
                <span class="chat-attach-preview__name">{{ item.file.name }}</span>
                <button type="button" class="chat-attach-preview__remove" @click="removeFile(i)">
                    <X :size="14" />
                </button>
            </div>
        </div>

        <div class="chat-detail__form">
            <label class="btn btn--ghost btn--icon" style="cursor: pointer; flex-shrink: 0;">
                <Paperclip :size="18" />
                <input type="file" multiple accept="image/*,.pdf,.doc,.docx,.txt,.mp4,.mov" style="display: none;" @change="handleFileChange" />
            </label>

            <textarea
                v-model="messageForm.body"
                class="input chat-detail__form-input"
                placeholder="Напишите сообщение..."
                rows="1"
                @keydown="handleKeydown"
            ></textarea>

            <button
                class="btn btn--primary btn--icon"
                @click="sendMessage"
                :disabled="messageForm.processing"
                type="button"
            >
                <SendHorizontal :size="18" />
            </button>
        </div>
    </div>
    </div>

    <!-- Lightbox -->
    <Teleport to="body">
        <div
            v-if="lightboxSrc"
            class="chat-lightbox"
            @click="closeLightbox"
            @keydown="handleLightboxKey"
            tabindex="-1"
        >
            <img :src="lightboxSrc" alt="" class="chat-lightbox__img" @click.stop />
            <button class="chat-lightbox__close" @click.stop="closeLightbox">
                <X :size="20" />
            </button>
        </div>
    </Teleport>

    <!-- Add participants modal -->
    <Teleport to="body">
        <div v-if="showAddModal" class="modal-overlay" @click.self="closeAddModal">
            <div class="modal">
                <div class="modal__header">
                    <h2 class="modal__title">Добавить участников</h2>
                    <button class="btn btn--ghost btn--icon" @click="closeAddModal" type="button">
                        <X :size="16" />
                    </button>
                </div>

                <form @submit.prevent="submitAddParticipants" class="modal__body">
                    <div v-if="availableFriends.length === 0" class="friends-empty">
                        Все ваши друзья уже в этом чате.
                    </div>

                    <template v-else>
                        <div class="friend-search-wrap">
                            <Search :size="14" class="friend-search-icon" />
                            <input
                                v-model="addSearch"
                                class="input friend-search-input"
                                placeholder="Поиск по имени..."
                            />
                        </div>

                        <div class="friends-select-list">
                            <button
                                v-for="friend in filteredAvailableFriends"
                                :key="friend.id"
                                type="button"
                                class="friend-select-item"
                                :class="{ 'friend-select-item--selected': addForm.user_ids.includes(friend.id) }"
                                @click="toggleAddFriend(friend.id)"
                            >
                                <UserAvatar :user="friend" size="xs" />
                                <div class="friend-select-info">
                                    <span class="friend-select-name">{{ friend.name }}</span>
                                    <span v-if="friend.username" class="friend-select-username">@{{ friend.username }}</span>
                                </div>
                                <span v-if="addForm.user_ids.includes(friend.id)" class="friend-select-check">✓</span>
                            </button>

                            <div v-if="filteredAvailableFriends.length === 0" style="text-align:center; padding: 12px; color: var(--lynqon-text-subtle); font-size: 13px;">
                                Ничего не найдено
                            </div>
                        </div>
                    </template>

                    <button
                        type="submit"
                        class="btn btn--primary"
                        style="width: 100%; margin-top: 16px;"
                        :disabled="addForm.processing || addForm.user_ids.length === 0"
                    >
                        {{ addForm.processing ? 'Добавление...' : (addForm.user_ids.length > 0 ? `Добавить (${addForm.user_ids.length})` : 'Выберите участников') }}
                    </button>
                </form>
            </div>
        </div>
    </Teleport>
</template>

<style scoped>
.chat-detail-page {
    width: 100%;
    height: calc(100svh - 16px);
    padding: 20px;
    box-sizing: border-box;
    overflow: hidden;
}

@media (max-width: 767px) {
    .chat-detail-page {
        height: 100svh;
        padding: 0;
    }
}
</style>

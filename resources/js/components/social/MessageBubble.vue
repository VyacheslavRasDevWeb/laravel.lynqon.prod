<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { Paperclip } from '@lucide/vue';
import UserAvatar from './UserAvatar.vue';

interface Sender {
    id: number;
    name: string;
    avatar?: string;
}

interface Message {
    id: number;
    body: string;
    created_at: string;
    sender: Sender;
    file_path?: string;
    file_type?: string;
}

const props = defineProps<{ message: Message; chatType?: string }>();
const emit = defineEmits<{ 'image-click': [src: string] }>();
const page = usePage();
const authUser = page.props.auth?.user as { id: number } | null;

const isOwn = authUser && authUser.id === props.message.sender.id;
const deleteForm = useForm({});

function deleteMessage(): void {
    if (!confirm('Удалить сообщение?')) return;
    deleteForm.delete(`/messages/${props.message.id}`);
}

function formatTime(dateStr: string): string {
    const d = new Date(dateStr);
    return d.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' });
}
</script>

<template>
    <div class="message" :class="{ 'message--own': isOwn }">
        <UserAvatar v-if="!isOwn" :user="message.sender" size="xs" />
        <div class="message__content">
            <span v-if="chatType === 'group' && !isOwn" class="message__sender-name">
                {{ message.sender.name }}
            </span>
            <div class="message__bubble" @dblclick="isOwn && deleteMessage()">
                <img
                    v-if="message.file_path && message.file_type?.startsWith('image')"
                    :src="`/storage/${message.file_path}`"
                    alt=""
                    class="message__image"
                    @click="emit('image-click', `/storage/${message.file_path}`)"
                />
                <a
                    v-else-if="message.file_path"
                    :href="`/storage/${message.file_path}`"
                    target="_blank"
                    style="color: rgba(255,255,255,0.8); font-size: 13px; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 4px;"
                >
                    <Paperclip :size="13" /> Прикрепленный файл
                </a>
                <p v-if="message.body" class="message__text">{{ message.body }}</p>
                <span class="message__time">{{ formatTime(message.created_at) }}</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.message__content {
    max-width: 100%;
}
</style>

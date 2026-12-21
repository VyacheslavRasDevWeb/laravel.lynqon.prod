<script setup lang="ts">
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Users, Mail, Send } from '@lucide/vue';
import FriendCard from '@/components/social/FriendCard.vue';

interface FriendUser {
    id: number;
    name: string;
    username?: string;
    avatar?: string;
    bio?: string;
}

interface FriendRequest {
    id: number;
    sender?: FriendUser;
    receiver?: FriendUser;
}

defineProps<{
    friends: FriendUser[];
    incomingRequests: FriendRequest[];
    outgoingRequests: FriendRequest[];
}>();

type Tab = 'friends' | 'incoming' | 'outgoing';
const activeTab = ref<Tab>('friends');
</script>

<template>
    <Head title="Друзья" />

    <div class="friends-page">
        <div class="section-header">
            <h1 class="section-header__title">Друзья</h1>
        </div>

        <div class="tabs">
            <button
                class="tabs__item"
                :class="{ 'tabs__item--active': activeTab === 'friends' }"
                @click="activeTab = 'friends'"
                type="button"
            >
                Все ({{ friends.length }})
            </button>
            <button
                class="tabs__item"
                :class="{ 'tabs__item--active': activeTab === 'incoming' }"
                @click="activeTab = 'incoming'"
                type="button"
            >
                Входящие
                <span v-if="incomingRequests.length > 0" class="social-nav__item-badge">
                    {{ incomingRequests.length }}
                </span>
            </button>
            <button
                class="tabs__item"
                :class="{ 'tabs__item--active': activeTab === 'outgoing' }"
                @click="activeTab = 'outgoing'"
                type="button"
            >
                Исходящие ({{ outgoingRequests.length }})
            </button>
        </div>

        <template v-if="activeTab === 'friends'">
            <div v-if="friends.length === 0" class="feed__empty">
                <Users :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
                <p class="feed__empty-text">У вас пока нет друзей. Найдите людей через поиск!</p>
                <a href="/search" class="btn btn--primary">Найти людей</a>
            </div>
            <div v-else class="friends-list">
                <FriendCard
                    v-for="friend in friends"
                    :key="friend.id"
                    :user="friend"
                    mode="friend"
                />
            </div>
        </template>

        <template v-else-if="activeTab === 'incoming'">
            <div v-if="incomingRequests.length === 0" class="feed__empty">
                <Mail :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
                <p class="feed__empty-text">Нет входящих заявок.</p>
            </div>
            <div v-else class="friends-list">
                <FriendCard
                    v-for="req in incomingRequests"
                    :key="req.id"
                    :user="req.sender"
                    mode="incoming"
                    :friendship-id="req.id"
                />
            </div>
        </template>

        <template v-else>
            <div v-if="outgoingRequests.length === 0" class="feed__empty">
                <Send :size="40" style="opacity: 0.3; margin-bottom: 12px;" />
                <p class="feed__empty-text">Нет исходящих заявок.</p>
            </div>
            <div v-else class="friends-list">
                <FriendCard
                    v-for="req in outgoingRequests"
                    :key="req.id"
                    :user="req.receiver"
                    mode="outgoing"
                    :friendship-id="req.id"
                />
            </div>
        </template>
    </div>
</template>

<style scoped>
.friends-page {
    display: flex;
    flex-direction: column;
    gap: 0;
    width: 100%;
    padding: 20px;
    box-sizing: border-box;
}

.friends-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.tabs__item {
    position: relative;
}

.social-nav__item-badge {
    background: oklch(62.7% 0.194 149.214);
    color: #fff;
    font-size: 10px;
    font-weight: 700;
    padding: 1px 5px;
    border-radius: 9999px;
    line-height: 1.5;
    position: absolute;
    top: 3px;
    right: 4px;
    min-width: 16px;
    text-align: center;
}
</style>

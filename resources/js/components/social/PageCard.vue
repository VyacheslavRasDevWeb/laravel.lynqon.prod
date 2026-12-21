<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3';
import { Users } from '@lucide/vue';
import UserAvatar from './UserAvatar.vue';

interface PublicPage {
    id: number;
    name: string;
    slug: string;
    description?: string;
    avatar?: string;
    avatar_url?: string | null;
    cover?: string;
    cover_url?: string | null;
    subscribers_count: number;
    admin?: { name: string };
}

const props = defineProps<{
    page: PublicPage;
    subscribed?: boolean;
}>();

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
    <div class="page-card">
        <img
            v-if="page.cover_url"
            :src="page.cover_url"
            alt=""
            class="page-card__cover"
        />
        <div v-else class="page-card__cover"></div>

        <div class="page-card__body">
            <div class="page-card__avatar-wrap">
                <UserAvatar :user="pageUser" size="sm" />
            </div>

            <Link :href="`/pages/${page.id}`" class="page-card__name">
                {{ page.name }}
            </Link>

            <p v-if="page.description" class="page-card__desc">{{ page.description }}</p>

            <p class="page-card__stats">
                <Users :size="13" class="page-card__stats-icon" />
                <span>{{ page.subscribers_count }}</span>
            </p>

            <button
                v-if="subscribed"
                class="btn btn--secondary btn--sm"
                style="width: 100%;"
                @click="unsubscribe"
                :disabled="unsubscribeForm.processing"
                type="button"
            >
                Отписаться
            </button>
            <button
                v-else
                class="btn btn--primary btn--sm"
                style="width: 100%;"
                @click="subscribe"
                :disabled="subscribeForm.processing"
                type="button"
            >
                Подписаться
            </button>
        </div>
    </div>
</template>

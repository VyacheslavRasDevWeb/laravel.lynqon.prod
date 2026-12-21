<script setup lang="ts">
const props = withDefaults(defineProps<{
    user: { name: string; avatar?: string | null; avatar_url?: string | null };
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl';
}>(), {
    size: 'md',
});

const initials = props.user.name
    .split(' ')
    .map((w) => w[0])
    .slice(0, 2)
    .join('')
    .toUpperCase();

const src = props.user.avatar_url ?? (props.user.avatar ? `/storage/${props.user.avatar}` : null);
</script>

<template>
    <span :class="['avatar', `avatar--${size}`]">
        <img v-if="src" :src="src" :alt="user.name" class="avatar__img" />
        <span v-else class="avatar__initials">{{ initials }}</span>
    </span>
</template>

<style scoped>
.avatar {
    border-radius: 9999px;
    overflow: hidden;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    background: oklch(21% 0.007 285.823);
    font-weight: 600;
    color: #fff;
    text-transform: uppercase;
}

.avatar--xs { width: 28px; height: 28px; font-size: 11px; }
.avatar--sm { width: 36px; height: 36px; font-size: 14px; }
.avatar--md { width: 48px; height: 48px; font-size: 18px; }
.avatar--lg { width: 80px; height: 80px; font-size: 28px; }
.avatar--xl { width: 120px; height: 120px; font-size: 40px; }

.avatar__img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
</style>

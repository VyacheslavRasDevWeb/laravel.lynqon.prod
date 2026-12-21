<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import DeleteUser from '@/components/DeleteUser.vue';
import BirthDateSelect from '@/components/social/BirthDateSelect.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Настройки профиля',
                href: edit(),
            },
        ],
    },
});

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user as {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    avatar?: string;
    avatar_url?: string | null;
    cover_photo?: string;
    cover_photo_url?: string | null;
    bio?: string;
    location?: string;
    website?: string;
    first_name?: string;
    last_name?: string;
    middle_name?: string;
    birth_date?: string | null;
    profession?: string;
    workplace?: string;
    marital_status?: string;
});

const MARITAL_OPTIONS = [
    { value: '', label: 'Не указано' },
    { value: 'single', label: 'Не в отношениях' },
    { value: 'in_relationship', label: 'В отношениях' },
    { value: 'engaged', label: 'Помолвлен / Помолвлена' },
    { value: 'married', label: 'Женат / Замужем' },
    { value: 'divorced', label: 'Разведён / Разведена' },
    { value: 'widowed', label: 'Вдовец / Вдова' },
    { value: 'complicated', label: 'Всё сложно' },
];

const avatarPreview = ref<string | null>(null);
const coverPreview = ref<string | null>(null);

const form = useForm({
    name: user.value.name,
    email: user.value.email,
    avatar: null as File | null,
    cover_photo: null as File | null,
    bio: user.value.bio ?? '',
    location: user.value.location ?? '',
    website: user.value.website ?? '',
    first_name: user.value.first_name ?? '',
    last_name: user.value.last_name ?? '',
    middle_name: user.value.middle_name ?? '',
    birth_date: user.value.birth_date ?? null,
    profession: user.value.profession ?? '',
    workplace: user.value.workplace ?? '',
    marital_status: user.value.marital_status ?? '',
});

function handleAvatar(e: Event): void {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.avatar = file;
    avatarPreview.value = file ? URL.createObjectURL(file) : null;
}

function handleCover(e: Event): void {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.cover_photo = file;
    coverPreview.value = file ? URL.createObjectURL(file) : null;
}

const currentCoverSrc = computed(() =>
    coverPreview.value ?? user.value.cover_photo_url ?? null
);

function submit(): void {
    form.patch(edit(), { forceFormData: true });
}

const currentAvatarSrc = computed(() =>
    avatarPreview.value ?? user.value.avatar_url ?? null
);

const userInitials = computed(() =>
    user.value.name
        .split(' ')
        .map((w: string) => w[0])
        .slice(0, 2)
        .join('')
        .toUpperCase()
);
</script>

<template>
    <Head title="Настройки профиля" />

    <h1 class="sr-only">Настройки профиля</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Профиль"
            description="Обновите информацию о себе"
        />

        <form @submit.prevent="submit" class="space-y-6">

            <!-- Фотографии -->
            <div class="settings-section">
                <p class="settings-section__title">Фотографии</p>

                <div class="grid gap-4">
                    <div class="grid gap-2">
                        <Label>Аватар</Label>
                        <div class="avatar-upload-row">
                            <div class="avatar-upload-preview">
                                <img v-if="currentAvatarSrc" :src="currentAvatarSrc" alt="Аватар" class="avatar-upload-img" />
                                <span v-else class="avatar-upload-initials">{{ userInitials }}</span>
                            </div>
                            <div class="avatar-upload-field">
                                <input type="file" accept="image/*" class="avatar-file-input" @change="handleAvatar" />
                                <p class="avatar-upload-hint">JPG, PNG или WebP. Макс. 2 МБ.</p>
                                <InputError :message="form.errors.avatar" />
                            </div>
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label>Обложка профиля</Label>
                        <div class="cover-upload-wrap">
                            <div class="cover-upload-preview">
                                <img v-if="currentCoverSrc" :src="currentCoverSrc" alt="Обложка" class="cover-upload-img" />
                                <span v-else class="cover-upload-placeholder">Обложка не установлена</span>
                            </div>
                            <div class="cover-upload-field">
                                <input type="file" accept="image/*" class="avatar-file-input" @change="handleCover" />
                                <p class="avatar-upload-hint">JPG, PNG или WebP. Макс. 5 МБ. Рекомендуемый размер: 1200×300.</p>
                                <InputError :message="form.errors.cover_photo" />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Учётные данные -->
            <div class="settings-section">
                <p class="settings-section__title">Учётные данные</p>

                <div class="grid gap-4">
                    <div class="grid gap-2">
                        <Label for="name">Отображаемое имя</Label>
                        <Input id="name" v-model="form.name" name="name" required autocomplete="name" placeholder="Ваш никнейм" />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Email</Label>
                        <Input id="email" type="email" v-model="form.email" name="email" required autocomplete="username" placeholder="Email адрес" />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div v-if="mustVerifyEmail && !user.email_verified_at">
                        <p class="-mt-2 text-sm text-muted-foreground">
                            Ваш email не подтверждён.
                            <Link :href="send()" as="button" class="text-foreground underline underline-offset-4">
                                Отправить письмо подтверждения.
                            </Link>
                        </p>
                        <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                            Письмо с подтверждением отправлено.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Личная информация -->
            <div class="settings-section">
                <p class="settings-section__title">Личная информация</p>

                <div class="grid gap-4">
                    <div class="settings-row">
                        <div class="grid gap-2">
                            <Label for="first_name">Имя</Label>
                            <Input id="first_name" v-model="form.first_name" placeholder="Введите имя" />
                            <InputError :message="form.errors.first_name" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="last_name">Фамилия</Label>
                            <Input id="last_name" v-model="form.last_name" placeholder="Введите фамилию" />
                            <InputError :message="form.errors.last_name" />
                        </div>
                    </div>

                    <div class="grid gap-2">
                        <Label for="middle_name">Отчество</Label>
                        <Input id="middle_name" v-model="form.middle_name" placeholder="Введите отчество" />
                        <InputError :message="form.errors.middle_name" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Дата рождения</Label>
                        <BirthDateSelect v-model="form.birth_date" />
                        <InputError :message="form.errors.birth_date" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="marital_status">Семейное положение</Label>
                        <select id="marital_status" v-model="form.marital_status" class="settings-select">
                            <option v-for="opt in MARITAL_OPTIONS" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.marital_status" />
                    </div>
                </div>
            </div>

            <!-- Контакты и адрес -->
            <div class="settings-section">
                <p class="settings-section__title">Контакты и адрес</p>

                <div class="grid gap-4">
                    <div class="grid gap-2">
                        <Label for="location">Город</Label>
                        <Input id="location" v-model="form.location" placeholder="Ваш город" />
                        <InputError :message="form.errors.location" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="website">Сайт</Label>
                        <Input id="website" v-model="form.website" type="url" placeholder="https://example.com" />
                        <InputError :message="form.errors.website" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="bio">О себе</Label>
                        <textarea
                            id="bio"
                            v-model="form.bio"
                            class="settings-textarea"
                            rows="3"
                            placeholder="Расскажите о себе..."
                            maxlength="1000"
                        ></textarea>
                        <InputError :message="form.errors.bio" />
                    </div>
                </div>
            </div>

            <!-- Работа -->
            <div class="settings-section">
                <p class="settings-section__title">Работа</p>

                <div class="grid gap-4">
                    <div class="settings-row">
                        <div class="grid gap-2">
                            <Label for="profession">Профессия</Label>
                            <Input id="profession" v-model="form.profession" placeholder="Ваша профессия" />
                            <InputError :message="form.errors.profession" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="workplace">Место работы</Label>
                            <Input id="workplace" v-model="form.workplace" placeholder="Компания или организация" />
                            <InputError :message="form.errors.workplace" />
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button type="submit" :disabled="form.processing" data-test="update-profile-button">
                    {{ form.processing ? 'Сохранение...' : 'Сохранить' }}
                </Button>
            </div>
        </form>
    </div>

    <DeleteUser />
</template>

<style scoped>
.settings-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-bottom: 24px;
    border-bottom: 1px solid var(--lynqon-border-subtle);
}

.settings-section:last-of-type {
    border-bottom: none;
}

.settings-section__title {
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.07em;
    color: var(--lynqon-text-subtle);
}

.settings-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

/* Select — light mode (dark arrow) */
.settings-select {
    display: block;
    width: 100%;
    padding: 8px 32px 8px 12px;
    font-size: 14px;
    background: var(--lynqon-bg-input);
    border: 1px solid var(--lynqon-border);
    border-radius: 6px;
    color: var(--lynqon-text);
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='rgba(0,0,0,0.45)' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 10px center;
    cursor: pointer;
    height: 38px;
    transition: border-color 0.2s;
}

.settings-select:focus {
    outline: none;
    border-color: var(--lynqon-accent);
    box-shadow: 0 0 0 3px color-mix(in oklch, var(--lynqon-accent) 20%, transparent);
}

.settings-select option {
    background: var(--lynqon-bg-surface);
    color: var(--lynqon-text);
}

/* Select — dark mode (light arrow) */
:global(.dark) .settings-select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='rgba(255,255,255,0.45)' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
}

.settings-textarea {
    display: block;
    width: 100%;
    padding: 10px 12px;
    font-size: 14px;
    background: var(--lynqon-bg-input);
    border: 1px solid var(--lynqon-border);
    border-radius: 6px;
    color: var(--lynqon-text);
    resize: vertical;
    min-height: 80px;
    line-height: 1.5;
    font-family: inherit;
    transition: border-color 0.2s;
}

.settings-textarea::placeholder {
    color: var(--lynqon-text-subtle);
}

.settings-textarea:focus {
    outline: none;
    border-color: var(--lynqon-accent);
    box-shadow: 0 0 0 3px color-mix(in oklch, var(--lynqon-accent) 20%, transparent);
}

/* avatar / cover */
.avatar-upload-row {
    display: flex;
    align-items: center;
    gap: 16px;
}

.avatar-upload-preview {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    overflow: hidden;
    background: var(--lynqon-bg-elevated);
    border: 2px solid var(--lynqon-accent);
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}

.avatar-upload-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.avatar-upload-initials {
    font-size: 22px;
    font-weight: 700;
    color: var(--lynqon-text-muted);
    text-transform: uppercase;
}

.avatar-upload-field {
    flex: 1;
    min-width: 0;
}

.avatar-file-input {
    display: block;
    width: 100%;
    font-size: 13px;
    color: var(--lynqon-text-muted);
    cursor: pointer;
}

.avatar-file-input::file-selector-button {
    background: var(--lynqon-bg-elevated);
    border: 1px solid var(--lynqon-border);
    color: var(--lynqon-text);
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 13px;
    cursor: pointer;
    margin-right: 10px;
    transition: background 0.2s;
}

.avatar-file-input::file-selector-button:hover {
    background: var(--lynqon-btn-secondary-hover);
}

.avatar-upload-hint {
    font-size: 12px;
    color: var(--lynqon-text-subtle);
    margin-top: 6px;
}

.cover-upload-wrap {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.cover-upload-preview {
    width: 100%;
    height: 140px;
    border-radius: 10px;
    overflow: hidden;
    background: var(--lynqon-cover-gradient);
    border: 1px solid var(--lynqon-border);
    display: flex;
    align-items: center;
    justify-content: center;
}

.cover-upload-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cover-upload-placeholder {
    font-size: 13px;
    color: var(--lynqon-text-subtle);
}

.cover-upload-field {
    display: flex;
    flex-direction: column;
    gap: 0;
}

@media (max-width: 600px) {
    .settings-row {
        grid-template-columns: 1fr;
    }
}
</style>

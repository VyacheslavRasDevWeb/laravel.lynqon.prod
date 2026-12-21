<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    description: '',
    website: '',
    avatar: null as File | null,
    cover: null as File | null,
});

const avatarPreview = ref<string | null>(null);
const coverPreview  = ref<string | null>(null);

function handleAvatar(e: Event): void {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.avatar = file;
    avatarPreview.value = file ? URL.createObjectURL(file) : null;
}

function handleCover(e: Event): void {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.cover = file;
    coverPreview.value = file ? URL.createObjectURL(file) : null;
}

function submit(): void {
    form.post('/pages', { forceFormData: true });
}
</script>

<template>
    <Head title="Создать сообщество" />

    <div class="create-page">
        <div class="section-header" style="margin-bottom: 20px;">
            <h1 class="section-header__title">Создать сообщество</h1>
        </div>

        <div class="card" style="padding: 24px;">
            <form @submit.prevent="submit">
                <div class="form-group">
                    <label class="form-label">Название *</label>
                    <input
                        v-model="form.name"
                        class="input"
                        placeholder="Название сообщества"
                        maxlength="100"
                    />
                    <span v-if="form.errors.name" class="form-error">{{ form.errors.name }}</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Описание</label>
                    <textarea
                        v-model="form.description"
                        class="input"
                        style="min-height: 100px; resize: vertical;"
                        placeholder="Расскажите о сообществе..."
                    ></textarea>
                    <span v-if="form.errors.description" class="form-error">{{ form.errors.description }}</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Сайт</label>
                    <input
                        v-model="form.website"
                        class="input"
                        type="url"
                        placeholder="https://..."
                    />
                    <span v-if="form.errors.website" class="form-error">{{ form.errors.website }}</span>
                </div>

                <!-- Avatar with preview -->
                <div class="form-group">
                    <label class="form-label">Аватар сообщества</label>
                    <div class="img-preview-row">
                        <div class="img-preview-wrap" v-if="avatarPreview">
                            <img :src="avatarPreview" alt="Аватар" class="img-preview img-preview--avatar" />
                            <span class="img-preview__badge">Выбран</span>
                        </div>
                        <div class="img-preview-field">
                            <input
                                type="file"
                                accept="image/*"
                                class="input"
                                style="padding: 8px;"
                                @change="handleAvatar"
                            />
                            <span v-if="form.errors.avatar" class="form-error">{{ form.errors.avatar }}</span>
                            <p class="img-preview-hint">Необязательно. Макс. 2 МБ.</p>
                        </div>
                    </div>
                </div>

                <!-- Cover with preview -->
                <div class="form-group">
                    <label class="form-label">Обложка</label>
                    <div v-if="coverPreview" class="cover-preview-wrap">
                        <img :src="coverPreview" alt="Обложка" class="cover-preview" />
                        <span class="img-preview__badge">Выбрана</span>
                    </div>
                    <input
                        type="file"
                        accept="image/*"
                        class="input"
                        style="padding: 8px; margin-top: 8px;"
                        @change="handleCover"
                    />
                    <span v-if="form.errors.cover" class="form-error">{{ form.errors.cover }}</span>
                    <p class="img-preview-hint">Необязательно. Макс. 5 МБ.</p>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 8px;">
                    <button
                        type="submit"
                        class="btn btn--primary"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Создание...' : 'Создать сообщество' }}
                    </button>
                    <a href="/pages" class="btn btn--secondary">Отмена</a>
                </div>
            </form>
        </div>
    </div>
</template>

<style scoped>
.create-page {
    max-width: 600px;
    margin: 0 auto;
    padding: 20px;
    box-sizing: border-box;
}

.img-preview-row {
    display: flex;
    align-items: flex-start;
    gap: 16px;
}

.img-preview-wrap {
    position: relative;
    flex-shrink: 0;
}

.img-preview {
    display: block;
    border-radius: 50%;
    object-fit: cover;
}

.img-preview--avatar {
    width: 80px;
    height: 80px;
}

.img-preview__badge {
    position: absolute;
    bottom: -4px;
    left: 50%;
    transform: translateX(-50%);
    background: oklch(62.7% 0.194 149.214);
    color: #000;
    font-size: 10px;
    font-weight: 700;
    padding: 1px 6px;
    border-radius: 9999px;
    white-space: nowrap;
}

.img-preview-field {
    flex: 1;
    min-width: 0;
}

.img-preview-hint {
    font-size: 12px;
    color: var(--lynqon-text-subtle);
    margin-top: 6px;
    line-height: 1.4;
}

.cover-preview-wrap {
    position: relative;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 4px;
}

.cover-preview {
    width: 100%;
    height: 160px;
    object-fit: cover;
    display: block;
    border-radius: 8px;
}

.cover-preview-wrap .img-preview__badge {
    position: absolute;
    top: 8px;
    right: 8px;
    bottom: auto;
    left: auto;
    transform: none;
}
</style>

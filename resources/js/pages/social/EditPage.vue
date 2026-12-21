<script setup lang="ts">
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

interface PublicPage {
    id: number;
    name: string;
    description?: string;
    website?: string;
    avatar?: string;
    cover?: string;
}

const props = defineProps<{ page: PublicPage }>();

const form = useForm({
    name: props.page.name,
    description: props.page.description ?? '',
    website: props.page.website ?? '',
    avatar: null as File | null,
    cover: null as File | null,
});

// Local preview URLs for newly selected files
const avatarPreview = ref<string | null>(null);
const coverPreview  = ref<string | null>(null);

function handleAvatar(e: Event): void {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.avatar = file;
    if (file) {
        avatarPreview.value = URL.createObjectURL(file);
    } else {
        avatarPreview.value = null;
    }
}

function handleCover(e: Event): void {
    const input = e.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;
    form.cover = file;
    if (file) {
        coverPreview.value = URL.createObjectURL(file);
    } else {
        coverPreview.value = null;
    }
}

function submit(): void {
    form.patch(`/pages/${props.page.id}`, { forceFormData: true });
}
</script>

<template>
    <Head title="Редактировать сообщество" />

    <div class="edit-page">
        <div class="section-header" style="margin-bottom: 20px;">
            <h1 class="section-header__title">Редактировать сообщество</h1>
        </div>

        <div class="card" style="padding: 24px;">
            <form @submit.prevent="submit">

                <div class="form-group">
                    <label class="form-label">Название *</label>
                    <input v-model="form.name" class="input" maxlength="100" />
                    <span v-if="form.errors.name" class="form-error">{{ form.errors.name }}</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Описание</label>
                    <textarea
                        v-model="form.description"
                        class="input"
                        style="min-height: 100px; resize: vertical;"
                    ></textarea>
                    <span v-if="form.errors.description" class="form-error">{{ form.errors.description }}</span>
                </div>

                <div class="form-group">
                    <label class="form-label">Сайт</label>
                    <input v-model="form.website" class="input" type="url" placeholder="https://..." />
                    <span v-if="form.errors.website" class="form-error">{{ form.errors.website }}</span>
                </div>

                <!-- Avatar -->
                <div class="form-group">
                    <label class="form-label">Аватар сообщества</label>
                    <div class="img-preview-row">
                        <div class="img-preview-wrap">
                            <img
                                v-if="avatarPreview || page.avatar"
                                :src="avatarPreview ?? `/storage/${page.avatar}`"
                                alt="Аватар"
                                class="img-preview img-preview--avatar"
                            />
                            <div v-else class="img-preview img-preview--empty img-preview--avatar">
                                Нет аватара
                            </div>
                            <span v-if="avatarPreview" class="img-preview__badge">Новый</span>
                            <span v-else-if="page.avatar" class="img-preview__badge img-preview__badge--current">Текущий</span>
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
                            <p class="img-preview-hint">Загрузите новый аватар чтобы заменить текущий. Макс. 2 МБ.</p>
                        </div>
                    </div>
                </div>

                <!-- Cover -->
                <div class="form-group">
                    <label class="form-label">Обложка</label>
                    <div v-if="coverPreview || page.cover" class="cover-preview-wrap">
                        <img
                            :src="coverPreview ?? `/storage/${page.cover}`"
                            alt="Обложка"
                            class="cover-preview"
                        />
                        <span v-if="coverPreview" class="img-preview__badge">Новая</span>
                        <span v-else class="img-preview__badge img-preview__badge--current">Текущая</span>
                    </div>
                    <input
                        type="file"
                        accept="image/*"
                        class="input"
                        style="padding: 8px; margin-top: 8px;"
                        @change="handleCover"
                    />
                    <span v-if="form.errors.cover" class="form-error">{{ form.errors.cover }}</span>
                    <p class="img-preview-hint">Загрузите новую обложку чтобы заменить текущую. Макс. 5 МБ.</p>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 8px;">
                    <button type="submit" class="btn btn--primary" :disabled="form.processing">
                        {{ form.processing ? 'Сохранение...' : 'Сохранить' }}
                    </button>
                    <a :href="`/pages/${page.id}`" class="btn btn--secondary">Отмена</a>
                </div>
            </form>
        </div>
    </div>
</template>

<style scoped>
.edit-page {
    max-width: 600px;
    margin: 0 auto;
    padding: 20px;
    box-sizing: border-box;
}

/* ── Image preview row (avatar) ── */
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

.img-preview--empty {
    background: var(--lynqon-bg-elevated);
    border: 1px dashed var(--lynqon-border);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    color: var(--lynqon-text-subtle);
    text-align: center;
    padding: 4px;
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

.img-preview__badge--current {
    background: var(--lynqon-bg-elevated);
    color: var(--lynqon-text-muted);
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

/* ── Cover preview ── */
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

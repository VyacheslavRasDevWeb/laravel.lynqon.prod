<script setup lang="ts">
import { ref } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { Image, Video, X, CheckCircle2 } from '@lucide/vue';
import UserAvatar from './UserAvatar.vue';

const props = withDefaults(defineProps<{
    pageId?: number | null;
}>(), {
    pageId: null,
});

const page = usePage();
const authUser = page.props.auth?.user as { id: number; name: string; avatar?: string; avatar_url?: string } | null;

// File limits (client-side guards)
const MAX_FILE_SIZE_MB = 50;
const MAX_FILES = 10;
const ALLOWED_IMAGE = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
const ALLOWED_VIDEO = ['video/mp4', 'video/quicktime'];
const ALLOWED_TYPES = [...ALLOWED_IMAGE, ...ALLOWED_VIDEO];

interface Preview {
    src: string;
    name: string;
    isVideo: boolean;
}

const form = useForm({
    content: '',
    public_page_id: props.pageId,
    is_public: true,
    media: [] as File[],
});

const previews = ref<Preview[]>([]);
const clientError = ref('');
const justPublished = ref(false);

function handleFiles(event: Event): void {
    const input = event.target as HTMLInputElement;
    if (!input.files) return;

    clientError.value = '';

    const incoming = Array.from(input.files);
    input.value = '';

    if (form.media.length + incoming.length > MAX_FILES) {
        clientError.value = `Максимум ${MAX_FILES} файлов.`;
        return;
    }

    for (const file of incoming) {
        if (!ALLOWED_TYPES.includes(file.type)) {
            clientError.value = `Файл «${file.name}» имеет недопустимый формат. Разрешены: JPG, PNG, GIF, WebP, MP4, MOV.`;
            return;
        }
        if (file.size > MAX_FILE_SIZE_MB * 1024 * 1024) {
            clientError.value = `Файл «${file.name}» превышает ${MAX_FILE_SIZE_MB} МБ.`;
            return;
        }
    }

    for (const file of incoming) {
        form.media.push(file);
        const isVideo = ALLOWED_VIDEO.includes(file.type);
        const src = URL.createObjectURL(file);
        previews.value.push({ src, name: file.name, isVideo });
    }
}

function removePreview(index: number): void {
    URL.revokeObjectURL(previews.value[index].src);
    previews.value.splice(index, 1);
    form.media.splice(index, 1);
    clientError.value = '';
}

function submit(): void {
    if (!form.content.trim() && form.media.length === 0) return;
    clientError.value = '';

    form.post('/posts', {
        forceFormData: true,
        onSuccess: () => {
            // Revoke all object URLs
            previews.value.forEach((p) => URL.revokeObjectURL(p.src));
            form.reset();
            // Restore pageId after reset
            form.public_page_id = props.pageId;
            previews.value = [];
            justPublished.value = true;
            setTimeout(() => { justPublished.value = false; }, 3000);
        },
        onError: () => {
            clientError.value = '';
        },
    });
}
</script>

<template>
    <div class="post-form">
        <div class="post-form__header">
            <UserAvatar v-if="authUser" :user="authUser" size="sm" />
            <p class="post-form__placeholder">Что нового?</p>
        </div>

        <!-- Success state -->
        <div v-if="justPublished" class="post-form__success">
            <CheckCircle2 :size="18" />
            Публикация создана! Её можно посмотреть в вашем профиле.
        </div>

        <form v-else @submit.prevent="submit">
            <textarea
                v-model="form.content"
                class="post-form__textarea"
                placeholder="Напишите что-нибудь..."
                rows="3"
            ></textarea>

            <!-- Validation errors -->
            <div v-if="form.errors.content || form.errors.media || clientError" class="post-form__errors">
                <p v-if="form.errors.content">{{ form.errors.content }}</p>
                <p v-if="form.errors.media">{{ form.errors.media }}</p>
                <template v-for="(err, key) in form.errors" :key="key">
                    <p v-if="String(key).startsWith('media.')">{{ err }}</p>
                </template>
                <p v-if="clientError">{{ clientError }}</p>
            </div>

            <!-- Media previews -->
            <div v-if="previews.length > 0" class="post-form__media-previews">
                <div v-for="(p, i) in previews" :key="i" class="post-form__preview">
                    <video
                        v-if="p.isVideo"
                        :src="p.src"
                        class="post-form__preview-img"
                        muted
                        preload="metadata"
                    ></video>
                    <img
                        v-else
                        :src="p.src"
                        :alt="p.name"
                        class="post-form__preview-img"
                    />
                    <div v-if="p.isVideo" class="post-form__preview-badge">
                        <Video :size="10" /> Видео
                    </div>
                    <button type="button" class="post-form__preview-remove" @click="removePreview(i)">
                        <X :size="11" />
                    </button>
                </div>
            </div>

            <div class="post-form__footer">
                <div class="post-form__attachments">
                    <!-- Images -->
                    <label class="btn btn--ghost btn--sm post-form__attach-btn" title="Добавить фото">
                        <Image :size="15" />
                        <span>Фото</span>
                        <input
                            type="file"
                            multiple
                            accept="image/jpeg,image/png,image/gif,image/webp"
                            style="display: none;"
                            @change="handleFiles"
                        />
                    </label>
                    <!-- Videos -->
                    <label class="btn btn--ghost btn--sm post-form__attach-btn" title="Добавить видео">
                        <Video :size="15" />
                        <span>Видео</span>
                        <input
                            type="file"
                            multiple
                            accept="video/mp4,video/quicktime"
                            style="display: none;"
                            @change="handleFiles"
                        />
                    </label>
                    <span v-if="previews.length > 0" class="post-form__count">{{ previews.length }}/{{ 10 }}</span>
                </div>

                <button
                    type="submit"
                    class="btn btn--primary btn--sm"
                    :disabled="form.processing || (!form.content.trim() && previews.length === 0)"
                >
                    {{ form.processing ? 'Публикация...' : 'Опубликовать' }}
                </button>
            </div>
        </form>
    </div>
</template>

<style scoped>
.post-form__placeholder {
    color: var(--lynqon-text-subtle);
    font-size: 14px;
    margin: 0;
}

.post-form__errors {
    margin-top: 6px;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.post-form__errors p {
    font-size: 12px;
    color: #ef4444;
    margin: 0;
}

.post-form__success {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 12px 14px;
    background: color-mix(in oklch, var(--lynqon-accent) 10%, transparent);
    border: 1px solid color-mix(in oklch, var(--lynqon-accent) 30%, transparent);
    border-radius: 8px;
    color: var(--lynqon-accent);
    font-size: 14px;
    font-weight: 500;
    margin-top: 8px;
}

.post-form__preview {
    position: relative;
    width: 80px;
    height: 80px;
    border-radius: 6px;
    overflow: hidden;
    flex-shrink: 0;
}

.post-form__preview-badge {
    position: absolute;
    bottom: 4px;
    left: 4px;
    background: rgba(0, 0, 0, 0.65);
    color: #fff;
    font-size: 10px;
    padding: 2px 5px;
    border-radius: 4px;
    display: flex;
    align-items: center;
    gap: 3px;
}

.post-form__preview-remove {
    position: absolute;
    top: 3px;
    right: 3px;
    background: rgba(0, 0, 0, 0.65);
    color: #fff;
    border: none;
    border-radius: 50%;
    width: 18px;
    height: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
}

.post-form__attach-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 13px;
}

.post-form__count {
    font-size: 12px;
    color: var(--lynqon-text-subtle);
    align-self: center;
}
</style>

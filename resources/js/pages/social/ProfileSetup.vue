<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthSimpleLayout from '@/layouts/auth/AuthSimpleLayout.vue';
import InputError from '@/components/InputError.vue';
import BirthDateSelect from '@/components/social/BirthDateSelect.vue';

defineOptions({
    layout: (h: Function, page: any) => h(AuthSimpleLayout, {
        title: 'Расскажите о себе',
        description: 'Заполните профиль — другие пользователи смогут вас найти',
    }, () => page),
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

const form = useForm({
    first_name: '',
    last_name: '',
    middle_name: '',
    birth_date: null as string | null,
    location: '',
    profession: '',
    workplace: '',
    marital_status: '',
});

function submit(): void {
    form.post('/profile/setup');
}

function skip(): void {
    router.get('/feed');
}
</script>

<template>
    <Head title="Настройка профиля" />

    <form @submit.prevent="submit" class="ps-form">
        <div class="ps-row">
            <div class="ps-field">
                <label class="ps-label">Имя</label>
                <input v-model="form.first_name" type="text" class="input" placeholder="Введите имя" />
                <InputError :message="form.errors.first_name" />
            </div>
            <div class="ps-field">
                <label class="ps-label">Фамилия</label>
                <input v-model="form.last_name" type="text" class="input" placeholder="Введите фамилию" />
                <InputError :message="form.errors.last_name" />
            </div>
        </div>

        <div class="ps-field">
            <label class="ps-label">Отчество</label>
            <input v-model="form.middle_name" type="text" class="input" placeholder="Введите отчество" />
            <InputError :message="form.errors.middle_name" />
        </div>

        <div class="ps-field">
            <label class="ps-label">Дата рождения</label>
            <BirthDateSelect v-model="form.birth_date" />
            <InputError :message="form.errors.birth_date" />
        </div>

        <div class="ps-field">
            <label class="ps-label">Семейное положение</label>
            <select v-model="form.marital_status" class="input ps-select">
                <option v-for="opt in MARITAL_OPTIONS" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                </option>
            </select>
            <InputError :message="form.errors.marital_status" />
        </div>

        <div class="ps-field">
            <label class="ps-label">Город проживания</label>
            <input v-model="form.location" type="text" class="input" placeholder="Ваш город" />
            <InputError :message="form.errors.location" />
        </div>

        <div class="ps-row">
            <div class="ps-field">
                <label class="ps-label">Профессия</label>
                <input v-model="form.profession" type="text" class="input" placeholder="Ваша профессия" />
                <InputError :message="form.errors.profession" />
            </div>
            <div class="ps-field">
                <label class="ps-label">Место работы</label>
                <input v-model="form.workplace" type="text" class="input" placeholder="Компания или организация" />
                <InputError :message="form.errors.workplace" />
            </div>
        </div>

        <div class="ps-actions">
            <button type="submit" class="btn btn--primary" :disabled="form.processing">
                {{ form.processing ? 'Сохранение...' : 'Продолжить' }}
            </button>
            <button type="button" class="btn btn--ghost" @click="skip">
                Пропустить
            </button>
        </div>
    </form>
</template>

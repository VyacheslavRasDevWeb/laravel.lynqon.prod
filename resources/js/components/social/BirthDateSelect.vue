<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue';
import { onClickOutside } from '@vueuse/core';

const props = defineProps<{
    modelValue?: string | null;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string | null];
}>();

const MONTHS = [
    { v: '1',  l: 'Январь' },
    { v: '2',  l: 'Февраль' },
    { v: '3',  l: 'Март' },
    { v: '4',  l: 'Апрель' },
    { v: '5',  l: 'Май' },
    { v: '6',  l: 'Июнь' },
    { v: '7',  l: 'Июль' },
    { v: '8',  l: 'Август' },
    { v: '9',  l: 'Сентябрь' },
    { v: '10', l: 'Октябрь' },
    { v: '11', l: 'Ноябрь' },
    { v: '12', l: 'Декабрь' },
];

const currentYear = new Date().getFullYear();
const years = Array.from({ length: currentYear - 1923 }, (_, i) => currentYear - i);

function parse(val: string | null | undefined) {
    if (!val) return { d: '', m: '', y: '' };
    const s = val.substring(0, 10);
    const parts = s.split('-');
    return {
        y: parts[0] ?? '',
        m: parts[1] ? String(parseInt(parts[1])) : '',
        d: parts[2] ? String(parseInt(parts[2])) : '',
    };
}

const init = parse(props.modelValue);
const day   = ref(init.d);
const month = ref(init.m);
const year  = ref(init.y);

const daysInMonth = computed(() => {
    if (!month.value || !year.value) return 31;
    return new Date(Number(year.value), Number(month.value), 0).getDate();
});
const days = computed(() => Array.from({ length: daysInMonth.value }, (_, i) => i + 1));

watch(daysInMonth, (max) => {
    if (day.value && Number(day.value) > max) day.value = '';
});

watch([day, month, year], ([d, m, y]) => {
    if (d && m && y) {
        emit('update:modelValue', `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`);
    } else {
        emit('update:modelValue', null);
    }
});

watch(() => props.modelValue, (val) => {
    const p = parse(val);
    day.value   = p.d;
    month.value = p.m;
    year.value  = p.y;
});

// ── Кастомные дропдауны ──────────────────────────────────────
const dayOpen   = ref(false);
const monthOpen = ref(false);
const yearOpen  = ref(false);

const dayWrap   = ref<HTMLElement | null>(null);
const monthWrap = ref<HTMLElement | null>(null);
const yearWrap  = ref<HTMLElement | null>(null);

const activeDayEl  = ref<Element | null>(null);
const activeYearEl = ref<Element | null>(null);

onClickOutside(dayWrap,   () => { dayOpen.value   = false; });
onClickOutside(monthWrap, () => { monthOpen.value = false; });
onClickOutside(yearWrap,  () => { yearOpen.value  = false; });

function toggleDay() {
    dayOpen.value = !dayOpen.value;
    monthOpen.value = false;
    yearOpen.value  = false;
    if (dayOpen.value) nextTick(() => activeDayEl.value?.scrollIntoView({ block: 'nearest' }));
}

function toggleMonth() {
    monthOpen.value = !monthOpen.value;
    dayOpen.value  = false;
    yearOpen.value = false;
}

function toggleYear() {
    yearOpen.value = !yearOpen.value;
    dayOpen.value   = false;
    monthOpen.value = false;
    if (yearOpen.value) nextTick(() => activeYearEl.value?.scrollIntoView({ block: 'center' }));
}

function pickDay(val: string)   { day.value   = val; dayOpen.value   = false; }
function pickMonth(val: string) { month.value = val; monthOpen.value = false; }
function pickYear(val: string)  { year.value  = val; yearOpen.value  = false; }

const monthLabel = computed(() => MONTHS.find(m => m.v === month.value)?.l ?? '');
</script>

<template>
    <div class="bds">

        <!-- День -->
        <div class="bds__wrap bds__day" ref="dayWrap">
            <button type="button" class="bds__trigger" :class="{ 'bds__trigger--open': dayOpen }" @click="toggleDay">
                <span :class="day ? '' : 'bds__placeholder'">{{ day || 'День' }}</span>
                <svg class="bds__chevron" width="10" height="6" viewBox="0 0 10 6" fill="none">
                    <path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <div v-if="dayOpen" class="bds__list">
                <div
                    v-for="d in days"
                    :key="d"
                    :ref="(el) => { if (String(d) === day) activeDayEl = el }"
                    class="bds__option"
                    :class="{ 'bds__option--active': String(d) === day }"
                    @click="pickDay(String(d))"
                >{{ d }}</div>
            </div>
        </div>

        <!-- Месяц -->
        <div class="bds__wrap bds__month" ref="monthWrap">
            <button type="button" class="bds__trigger" :class="{ 'bds__trigger--open': monthOpen }" @click="toggleMonth">
                <span :class="month ? '' : 'bds__placeholder'">{{ monthLabel || 'Месяц' }}</span>
                <svg class="bds__chevron" width="10" height="6" viewBox="0 0 10 6" fill="none">
                    <path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <div v-if="monthOpen" class="bds__list">
                <div
                    v-for="m in MONTHS"
                    :key="m.v"
                    class="bds__option"
                    :class="{ 'bds__option--active': m.v === month }"
                    @click="pickMonth(m.v)"
                >{{ m.l }}</div>
            </div>
        </div>

        <!-- Год -->
        <div class="bds__wrap bds__year" ref="yearWrap">
            <button type="button" class="bds__trigger" :class="{ 'bds__trigger--open': yearOpen }" @click="toggleYear">
                <span :class="year ? '' : 'bds__placeholder'">{{ year || 'Год' }}</span>
                <svg class="bds__chevron" width="10" height="6" viewBox="0 0 10 6" fill="none">
                    <path d="M1 1L5 5L9 1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
            <div v-if="yearOpen" class="bds__list">
                <div
                    v-for="y in years"
                    :key="y"
                    :ref="(el) => { if (String(y) === year) activeYearEl = el }"
                    class="bds__option"
                    :class="{ 'bds__option--active': String(y) === year }"
                    @click="pickYear(String(y))"
                >{{ y }}</div>
            </div>
        </div>

    </div>
</template>

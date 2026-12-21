<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="lynqon-auth">
        <div class="lynqon-auth__card">
            <div class="lynqon-auth__logo-wrap">
                <Link :href="home()" class="lynqon-auth__logo-link">
                    <AppLogoIcon class="lynqon-auth__logo-img" />
                    <span class="lynqon-auth__logo-name">Lynqon</span>
                </Link>
            </div>

            <div class="lynqon-auth__header">
                <h1 class="lynqon-auth__title">{{ title }}</h1>
                <p class="lynqon-auth__desc">{{ description }}</p>
            </div>

            <slot />
        </div>
    </div>
</template>

<style>
/* ===== Lynqon Auth Layout ===== */

/* ── Light theme (default) ── */
.lynqon-auth {
    min-height: 100svh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    font-family: var(--font-sans, 'Instrument Sans', sans-serif);
    background: hsl(216 18% 91%);
    background-image:
        radial-gradient(ellipse 80% 60% at 50% -10%, oklch(80% 0.08 149.214 / 0.22), transparent),
        radial-gradient(ellipse 60% 40% at 80% 100%, hsl(216 30% 78% / 0.35), transparent);

    --primary: oklch(48% 0.194 149.214);
    --primary-foreground: #ffffff;
    --ring: oklch(48% 0.194 149.214);
    --foreground: hsl(220 30% 10%);
    --muted-foreground: hsla(220, 25%, 15%, 0.55);
    --border: rgba(0, 0, 0, 0.12);
    --input: #ffffff;
    --background: #ffffff;
    --secondary: hsl(216 15% 86%);
    --secondary-foreground: hsl(220 30% 10%);
    --accent: hsl(216 15% 86%);
    --accent-foreground: hsl(220 30% 10%);
}

.lynqon-auth__card {
    width: 100%;
    max-width: 420px;
    background: #ffffff;
    border: 1px solid rgba(0, 0, 0, 0.1);
    border-top: 3px solid oklch(48% 0.194 149.214);
    border-radius: 20px;
    padding: 40px 36px;
    box-shadow: 0 4px 24px rgba(0, 0, 0, 0.11), 0 1px 4px rgba(0, 0, 0, 0.06);
    display: flex;
    flex-direction: column;
    gap: 28px;
}

.lynqon-auth__logo-wrap {
    display: flex;
    justify-content: center;
}

.lynqon-auth__logo-link {
    display: inline-flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: hsl(220 30% 10%);
}

.lynqon-auth__logo-img {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    flex-shrink: 0;
    object-fit: cover;
}

.lynqon-auth__logo-name {
    font-size: 28px;
    font-weight: 800;
    letter-spacing: -1.5px;
    color: hsl(220 30% 10%);
    line-height: 1;
}

.lynqon-auth__header {
    text-align: center;
}

.lynqon-auth__title {
    font-size: 20px;
    font-weight: 700;
    color: hsl(220 30% 10%);
    margin-bottom: 6px;
    line-height: 1.3;
}

.lynqon-auth__desc {
    font-size: 14px;
    color: hsla(220, 25%, 15%, 0.55);
    line-height: 1.5;
}

/* Light mode inputs */
.lynqon-auth input[type="email"],
.lynqon-auth input[type="password"],
.lynqon-auth input[type="text"] {
    background: #ffffff !important;
    border-color: rgba(0, 0, 0, 0.15) !important;
    color: hsl(220 30% 10%) !important;
}

.lynqon-auth input[type="email"]:focus,
.lynqon-auth input[type="password"]:focus,
.lynqon-auth input[type="text"]:focus {
    border-color: oklch(48% 0.194 149.214) !important;
    box-shadow: 0 0 0 3px oklch(48% 0.194 149.214 / 0.2) !important;
    outline: none !important;
}

.lynqon-auth input[type="email"]::placeholder,
.lynqon-auth input[type="password"]::placeholder,
.lynqon-auth input[type="text"]::placeholder {
    color: hsla(220, 20%, 20%, 0.35) !important;
}

.lynqon-auth label {
    color: hsla(220, 25%, 10%, 0.75) !important;
}

.lynqon-auth a {
    color: oklch(48% 0.194 149.214);
}

.lynqon-auth a:hover {
    color: oklch(42% 0.194 149.214);
}

.lynqon-auth .text-muted-foreground {
    color: hsla(220, 20%, 15%, 0.5) !important;
}

.lynqon-auth [data-slot="checkbox"] {
    border-color: rgba(0, 0, 0, 0.2) !important;
    background: #ffffff !important;
}

/* ── Dark theme ── */
.dark .lynqon-auth {
    background: oklch(12% 0.005 285.823);
    background-image:
        radial-gradient(ellipse 80% 60% at 50% -10%, oklch(25% 0.04 149.214 / 0.18), transparent),
        radial-gradient(ellipse 60% 40% at 80% 100%, oklch(20% 0.03 285.823 / 0.4), transparent);

    --primary: oklch(62.7% 0.194 149.214);
    --primary-foreground: oklch(10% 0.01 149.214);
    --ring: oklch(62.7% 0.194 149.214);
    --foreground: #ffffff;
    --muted-foreground: rgba(255, 255, 255, 0.5);
    --border: rgba(255, 255, 255, 0.1);
    --input: rgba(255, 255, 255, 0.12);
    --background: oklch(18% 0.006 285.823);
    --secondary: oklch(22% 0.008 285.823);
    --secondary-foreground: rgba(255, 255, 255, 0.85);
    --accent: oklch(22% 0.008 285.823);
    --accent-foreground: rgba(255, 255, 255, 0.85);
}

.dark .lynqon-auth__card {
    background: oklch(17% 0.006 285.823);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-top: none;
    box-shadow:
        0 0 0 1px rgba(255, 255, 255, 0.04),
        0 24px 64px rgba(0, 0, 0, 0.6),
        0 8px 24px rgba(0, 0, 0, 0.4);
}

.dark .lynqon-auth__logo-link { color: #fff; }
.dark .lynqon-auth__logo-name { color: #fff; }
.dark .lynqon-auth__title { color: #fff; }
.dark .lynqon-auth__desc { color: rgba(255, 255, 255, 0.5); }

.dark .lynqon-auth input[type="email"],
.dark .lynqon-auth input[type="password"],
.dark .lynqon-auth input[type="text"] {
    background: oklch(21% 0.007 285.823) !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
    color: #fff !important;
}

.dark .lynqon-auth input[type="email"]:focus,
.dark .lynqon-auth input[type="password"]:focus,
.dark .lynqon-auth input[type="text"]:focus {
    border-color: oklch(62.7% 0.194 149.214) !important;
    box-shadow: 0 0 0 3px oklch(62.7% 0.194 149.214 / 0.2) !important;
}

.dark .lynqon-auth input::placeholder {
    color: rgba(255, 255, 255, 0.3) !important;
}

.dark .lynqon-auth label { color: rgba(255, 255, 255, 0.85) !important; }
.dark .lynqon-auth a { color: oklch(62.7% 0.194 149.214); }
.dark .lynqon-auth a:hover { color: oklch(70% 0.194 149.214); }
.dark .lynqon-auth .text-muted-foreground { color: rgba(255, 255, 255, 0.45) !important; }

.dark .lynqon-auth [data-slot="checkbox"] {
    border-color: rgba(255, 255, 255, 0.25) !important;
    background: oklch(21% 0.007 285.823) !important;
}

@media (max-width: 480px) {
    .lynqon-auth__card {
        padding: 32px 24px;
    }
}
</style>

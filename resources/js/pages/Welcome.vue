<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, login } from '@/routes';
import { register } from '@/routes';
</script>

<template>
    <Head title="Добро пожаловать">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    <div class="welcome-page">
        <div class="welcome-fade">
            <main class="welcome-card">
                <!-- Левый блок: приветствие -->
                <div class="welcome-left">
                    <p class="welcome-badge">Социальная сеть</p>
                    <h1 class="welcome-title">Добро пожаловать<br />в Lynqon</h1>
                    <p class="welcome-sub">Корпоративная платформа<br class="hidden lg:inline" />для общения и совместной работы</p>

                    <ul class="welcome-features">
                        <li class="welcome-feature">
                            <span class="welcome-check">✓</span>
                            Лента новостей и публикации
                        </li>
                        <li class="welcome-feature">
                            <span class="welcome-check">✓</span>
                            Личные сообщения и чаты
                        </li>
                        <li class="welcome-feature">
                            <span class="welcome-check">✓</span>
                            Сообщества и публичные страницы
                        </li>
                    </ul>

                    <div v-if="!$page.props.auth.user" class="welcome-actions">
                        <Link :href="register()" class="welcome-btn welcome-btn--primary">
                            Создать аккаунт
                        </Link>
                        <Link :href="login()" class="welcome-btn welcome-btn--secondary">
                            Войти
                        </Link>
                    </div>
                    <div v-else class="welcome-actions">
                        <Link :href="dashboard()" class="welcome-btn welcome-btn--primary">
                            Перейти в ленту
                        </Link>
                    </div>
                </div>

                <!-- Правый блок: изображение -->
                <div class="welcome-right">
                    <img
                        src="/logo2.png"
                        alt="Lynqon"
                        class="welcome-cover"
                    />
                </div>
            </main>
        </div>
    </div>
</template>

<style scoped>
/* ── Page wrapper ── */
.welcome-page {
    min-height: 100svh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    background: hsl(216 18% 91%);
    background-image:
        radial-gradient(ellipse 80% 55% at 50% -5%, oklch(80% 0.08 149.214 / 0.2), transparent),
        radial-gradient(ellipse 55% 40% at 85% 100%, hsl(216 30% 78% / 0.3), transparent);
}

:global(.dark) .welcome-page {
    background: oklch(11% 0.005 285.823);
    background-image:
        radial-gradient(ellipse 80% 55% at 50% -5%, oklch(25% 0.04 149.214 / 0.2), transparent),
        radial-gradient(ellipse 55% 40% at 85% 100%, oklch(18% 0.03 285.823 / 0.5), transparent);
}

.welcome-fade {
    width: 100%;
    max-width: 900px;
    animation: fadein 0.6s ease both;
}

@keyframes fadein {
    from { opacity: 0; transform: translateY(10px); }
    to   { opacity: 1; transform: translateY(0); }
}

/* ── Main card ── */
.welcome-card {
    display: flex;
    flex-direction: column-reverse;
    overflow: hidden;
    border-radius: 20px;
    box-shadow: 0 8px 40px rgba(0,0,0,0.14), 0 2px 8px rgba(0,0,0,0.08);
    border: 1px solid rgba(0,0,0,0.08);
}

@media (min-width: 1024px) {
    .welcome-card { flex-direction: row; }
}

:global(.dark) .welcome-card {
    border-color: rgba(255,255,255,0.07);
    box-shadow: 0 8px 40px rgba(0,0,0,0.5), 0 0 0 1px rgba(255,255,255,0.04);
}

/* ── Left panel ── */
.welcome-left {
    flex: 1;
    background: #ffffff;
    border-top: 4px solid oklch(48% 0.194 149.214);
    padding: 40px 36px 48px;
    display: flex;
    flex-direction: column;
}

:global(.dark) .welcome-left {
    background: oklch(16% 0.006 285.823);
    border-top-color: oklch(62.7% 0.194 149.214);
}

@media (min-width: 1024px) {
    .welcome-left { padding: 56px 56px 64px; }
}

.welcome-badge {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: oklch(48% 0.194 149.214);
    margin: 0 0 12px;
}

:global(.dark) .welcome-badge { color: oklch(62.7% 0.194 149.214); }

.welcome-title {
    font-size: 30px;
    font-weight: 600;
    line-height: 1.15;
    letter-spacing: -0.5px;
    color: hsl(220 30% 10%);
    margin: 0 0 12px;
}

:global(.dark) .welcome-title { color: #f0f0ee; }

@media (min-width: 1024px) {
    .welcome-title { font-size: 36px; }
}

.welcome-sub {
    font-size: 15px;
    line-height: 1.6;
    color: hsl(220 15% 42%);
    margin: 0 0 32px;
}

:global(.dark) .welcome-sub { color: rgba(255,255,255,0.55); }

/* ── Features list ── */
.welcome-features {
    list-style: none;
    padding: 0;
    margin: 0 0 36px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.welcome-feature {
    display: flex;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    color: hsl(220 15% 35%);
}

:global(.dark) .welcome-feature { color: rgba(255,255,255,0.7); }

.welcome-check {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    min-width: 22px;
    border-radius: 50%;
    background: oklch(92% 0.05 149.214);
    color: oklch(40% 0.194 149.214);
    font-size: 11px;
    font-weight: 800;
    flex-shrink: 0;
}

:global(.dark) .welcome-check {
    background: oklch(25% 0.05 149.214);
    color: oklch(70% 0.194 149.214);
}

/* ── Action buttons ── */
.welcome-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: auto;
}

.welcome-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 10px 22px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    transition: background 0.18s, border-color 0.18s, transform 0.15s;
}

.welcome-btn:active { transform: scale(0.98); }

.welcome-btn--primary {
    background: oklch(48% 0.194 149.214);
    color: #ffffff;
    border: 2px solid oklch(48% 0.194 149.214);
}

.welcome-btn--primary:hover {
    background: oklch(43% 0.194 149.214);
    border-color: oklch(43% 0.194 149.214);
}

:global(.dark) .welcome-btn--primary {
    background: oklch(62.7% 0.194 149.214);
    border-color: oklch(62.7% 0.194 149.214);
    color: oklch(10% 0.01 149.214);
}

:global(.dark) .welcome-btn--primary:hover {
    background: oklch(68% 0.194 149.214);
    border-color: oklch(68% 0.194 149.214);
}

.welcome-btn--secondary {
    background: transparent;
    color: hsl(220 30% 15%);
    border: 2px solid rgba(0,0,0,0.18);
}

.welcome-btn--secondary:hover {
    background: hsl(216 15% 93%);
    border-color: rgba(0,0,0,0.28);
}

:global(.dark) .welcome-btn--secondary {
    color: rgba(255,255,255,0.85);
    border-color: rgba(255,255,255,0.2);
}

:global(.dark) .welcome-btn--secondary:hover {
    background: oklch(22% 0.008 285.823);
    border-color: rgba(255,255,255,0.35);
}

/* ── Right panel: image ── */
.welcome-right {
    position: relative;
    aspect-ratio: 335 / 300;
    width: 100%;
    overflow: hidden;
    flex-shrink: 0;
}

@media (min-width: 1024px) {
    .welcome-right {
        aspect-ratio: auto;
        width: 420px;
    }
}

.welcome-cover {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    animation: fadein 0.75s ease both;
}
</style>

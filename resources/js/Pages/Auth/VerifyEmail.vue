<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import BrandIcon from '@/Components/BrandIcon.vue';
import { icons } from '@/config/icons';
import { brand } from '@/config/brand';

const props = defineProps({
    status: { type: String },
});

const form = useForm({});
const submit = () => { form.post(route('verification.send')); };
const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <Head title="Verify Email" />

    <div class="auth-root">
        <div class="auth-left">
            <div class="auth-left-content">
                <div class="left-logo"><BrandIcon :value="brand.brand.customer" label="NEMChow AI" class="h-16 w-16" /></div>
                <h1 class="left-title">NEMChow<br>AI</h1>
                <p class="left-sub">Your campus food ordering system</p>
                <div class="steps">
                    <div class="step done"><i class="bi" :class="icons.ui.success" aria-hidden="true"></i> Account Created</div>
                    <div class="step active"><i class="bi" :class="icons.auth.envelope" aria-hidden="true"></i> Verify Email</div>
                    <div class="step"><i class="bi bi-bag" aria-hidden="true"></i> Start Ordering</div>
                </div>
            </div>
        </div>

        <div class="auth-right">
            <div class="auth-card">
                <div class="icon-wrap"><i class="bi" :class="icons.auth.mailOpen" aria-hidden="true"></i></div>
                <h2>Check your inbox!</h2>
                <p class="subtitle">
                    Thanks for signing up! We sent a verification link to your email.
                    Click it to activate your NEMChow AI account.
                </p>

                <div v-if="verificationLinkSent" class="success-msg">
                    <i class="bi" :class="icons.ui.success" aria-hidden="true"></i> A new verification link has been sent to your email address!
                </div>

                <div class="info-box">
                    <span class="info-icon"><i class="bi" :class="icons.auth.lightbulb" aria-hidden="true"></i></span>
                    <span>Can't find it? Check your <strong>spam or junk folder</strong>, or resend below.</span>
                </div>

                <form @submit.prevent="submit">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="btn-submit"
                    >
                        <span v-if="form.processing" class="loading-spinner"></span>
                        <i v-else class="bi" :class="icons.auth.send" aria-hidden="true"></i>
                        {{ form.processing ? 'Sending...' : 'Resend Verification Email' }}
                    </button>
                </form>

                <div class="divider"></div>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="btn-logout"
                >
                    Log Out
                </Link>
            </div>
        </div>
    </div>
</template>

<style scoped>
* { box-sizing: border-box; margin: 0; padding: 0; }

.auth-root {
    display: flex;
    min-height: 100vh;
    font-family: var(--font-family-base);
}

.auth-left {
    width: 42%;
    background: var(--color-primary);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 3rem;
    position: relative;
    overflow: hidden;
}
.auth-left::before {
    content: '';
    position: absolute;
    width: 400px; height: 400px;
    background: rgba(59, 130, 246, 0.2);
    border-radius: 50%;
    bottom: -100px; right: -100px;
}
.auth-left-content { position: relative; z-index: 1; color: var(--color-on-primary); }
.left-logo { font-size: 4rem; margin-bottom: 1rem; }
.left-title {
    font-family: var(--font-family-heading);
    font-size: 3rem; font-weight: 800;
    line-height: 1.1; margin-bottom: 0.75rem;
}
.left-sub { color: var(--color-on-primary); font-size: 0.95rem; margin-bottom: 2rem; }

.steps { display: flex; flex-direction: column; gap: 0.75rem; }
.step {
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.15);
    border-radius: 10px;
    padding: 0.65rem 1rem;
    font-size: 0.875rem;
    color: rgba(255,255,255,0.5);
}
.step.done { color: var(--color-success); border-color: rgba(21,128,61,0.3); background: var(--color-primary-light); }
.step.active { color: var(--color-on-primary); border-color: rgba(255,255,255,0.4); background: rgba(255,255,255,0.12); font-weight: 600; }

.auth-right {
    flex: 1;
    background: var(--color-primary-light);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
}

.auth-card {
    background: var(--color-background);
    border-radius: 12px;
    padding: 2.5rem;
    width: 100%;
    max-width: 420px;
    border: 1px solid var(--color-border);
    text-align: center;
}

.icon-wrap {
    font-size: 3.5rem;
    margin-bottom: 1rem;
    display: block;
}

h2 {
    font-family: var(--font-family-heading);
    font-size: 1.8rem; font-weight: 800;
    color: var(--color-primary);
    margin-bottom: 0.75rem;
}

.subtitle {
    color: var(--color-text-muted);
    font-size: 0.9rem;
    line-height: 1.6;
    margin-bottom: 1.5rem;
}

.success-msg {
    background: var(--color-primary-light);
    color: var(--color-success);
    border-radius: 10px;
    padding: 0.75rem 1rem;
    font-size: 0.875rem;
    margin-bottom: 1.25rem;
    font-weight: 600;
}

.info-box {
    display: flex;
    align-items: flex-start;
    gap: 0.6rem;
    background: var(--color-surface);
    border: 1px solid var(--color-border);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    font-size: 0.85rem;
    color: var(--color-primary);
    text-align: left;
    margin-bottom: 1.5rem;
}
.info-icon { font-size: 1rem; flex-shrink: 0; margin-top: 1px; }

.btn-submit {
    width: 100%;
    background: var(--color-primary);
    color: var(--color-on-primary);
    font-weight: 700;
    font-size: 0.95rem;
    font-family: var(--font-family-base);
    padding: 0.85rem;
    border-radius: 12px;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    transition: all 0.2s;
}
.btn-submit:hover:not(:disabled) { transform: translateY(-2px); }
.btn-submit:focus-visible { outline: 2px solid var(--color-accent-text); outline-offset: 2px; }
.btn-submit:disabled { opacity: 0.6; cursor: not-allowed; }

.loading-spinner {
    width: 16px; height: 16px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: var(--color-on-primary);
    border-radius: 50%;
    animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.divider {
    height: 1px;
    background: var(--color-border);
    margin: 1.5rem 0;
}

.btn-logout {
    background: none;
    border: none;
    color: var(--color-text-muted);
    font-size: 0.875rem;
    font-family: var(--font-family-base);
    cursor: pointer;
    text-decoration: underline;
    transition: color 0.2s;
}
.btn-logout:hover { color: var(--color-accent-hover); }
.btn-logout:focus-visible { outline: 2px solid var(--color-accent-text); outline-offset: 2px; border-radius: 6px; }

@media (max-width: 768px) {
    .auth-left { display: none; }
    .auth-root { background: var(--color-primary-light); }
}
</style>

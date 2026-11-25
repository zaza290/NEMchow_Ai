<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import BrandIcon from '@/Components/BrandIcon.vue';
import { icons } from '@/config/icons';
import { brand } from '@/config/brand';

defineProps({
    status: {
        type: String,
        default: '',
    },
});

const form = useForm({
    email: '',
});

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Forgot Password" />

    <div class="auth-root">
        <div class="auth-left">
            <div class="auth-left-content">
                <div class="left-logo">
                    <BrandIcon :value="brand.brand.customer" label="NEMChow AI" class="h-16 w-16" />
                </div>
                <h1 class="left-title">NEMChow<br>AI</h1>
                <p class="left-sub">We'll help you get back to ordering.</p>
            </div>
        </div>

        <div class="auth-right">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="icon-wrap"><i class="bi" :class="icons.auth.key" aria-hidden="true"></i></div>
                    <h2>Forgot Password?</h2>
                    <p>Enter your email and we'll send you a reset link.</p>
                </div>

                <div v-if="status" class="status-message">{{ status }}</div>

                <form @submit.prevent="submit" class="auth-form">
                    <div class="form-group">
                        <label>Email Address</label>
                        <div class="input-wrap">
                            <span class="input-icon"><i class="bi" :class="icons.auth.envelope" aria-hidden="true"></i></span>
                            <input
                                type="email"
                                v-model="form.email"
                                required
                                autofocus
                                autocomplete="username"
                                placeholder="name@nemsu.edu.ph"
                                :class="['form-input', { 'input-error': form.errors.email }]"
                            />
                        </div>
                        <span v-if="form.errors.email" class="error-msg">{{ form.errors.email }}</span>
                    </div>

                    <button type="submit" :disabled="form.processing" class="btn-submit">
                        <span v-if="form.processing" class="loading-spinner"></span>
                        <i v-else class="bi" :class="icons.auth.key" aria-hidden="true"></i>
                        {{ form.processing ? 'Sending...' : 'Send Reset Link' }}
                    </button>

                    <Link :href="route('login')" class="back-link">
                        Back to Login
                    </Link>
                </form>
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
}
.auth-left-content { color: var(--color-on-primary); text-align: center; }
.left-logo { margin-bottom: 1rem; }
.left-title {
    font-family: var(--font-family-heading);
    font-size: 3rem;
    font-weight: 800;
    line-height: 1.1;
    margin-bottom: 0.75rem;
}
.left-sub { color: var(--color-on-primary); font-size: 0.95rem; }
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
}
.auth-header { text-align: center; margin-bottom: 1.5rem; }
.icon-wrap {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: var(--color-accent);
    color: var(--color-on-accent);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    margin-bottom: 0.75rem;
}
.auth-header h2 { color: var(--color-text); font-size: 1.5rem; font-weight: 800; }
.auth-header p { color: var(--color-muted); font-size: 0.875rem; margin-top: 0.35rem; }
.auth-form { display: flex; flex-direction: column; gap: 1rem; }
.form-group { display: flex; flex-direction: column; gap: 0.4rem; }
.form-group label { color: var(--color-text); font-size: 0.875rem; font-weight: 700; }
.input-wrap { position: relative; }
.input-icon {
    position: absolute;
    left: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-muted);
}
.form-input {
    width: 100%;
    height: 44px;
    border: 1px solid var(--color-border);
    border-radius: 8px;
    padding: 0 0.75rem 0 2.5rem;
    background: var(--color-background);
    color: var(--color-text);
}
.input-error { border-color: #dc2626; }
.error-msg { color: #dc2626; font-size: 0.75rem; }
.status-message {
    margin-bottom: 1rem;
    padding: 0.75rem;
    border-radius: 8px;
    background: rgba(16, 185, 129, 0.1);
    color: #047857;
    font-size: 0.875rem;
}
.btn-submit {
    height: 44px;
    border: none;
    border-radius: 8px;
    background: var(--color-primary);
    color: var(--color-on-primary);
    font-weight: 800;
    cursor: pointer;
}
.btn-submit:disabled { opacity: 0.65; cursor: not-allowed; }
.back-link {
    text-align: center;
    color: var(--color-primary);
    font-size: 0.875rem;
    font-weight: 700;
}
.loading-spinner {
    display: inline-block;
    width: 1rem;
    height: 1rem;
    border: 2px solid rgba(255,255,255,0.4);
    border-top-color: white;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
@media (max-width: 768px) {
    .auth-left { display: none; }
}
</style>

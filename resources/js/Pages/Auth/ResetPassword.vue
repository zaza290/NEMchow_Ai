<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import BrandIcon from '@/Components/BrandIcon.vue';
import { icons } from '@/config/icons';
import { brand } from '@/config/brand';

const props = defineProps({
    email: { type: String, required: true },
    token: { type: String, required: true },
});

const showPass = ref(false);

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <Head title="Reset Password" />

    <div class="auth-root">
        <div class="auth-left">
            <div class="auth-left-content">
                <div class="left-logo"><BrandIcon :value="brand.brand.customer" label="NEMChow AI" class="h-16 w-16" /></div>
                <h1 class="left-title">NEMChow<br>AI</h1>
                <p class="left-sub">Reset your password to get back to ordering!</p>
                <div class="tips">
                    <p class="tips-title"><i class="bi" :class="icons.auth.lock" aria-hidden="true"></i> Password Tips</p>
                    <div class="tip-item"><i class="bi" :class="icons.ui.success" aria-hidden="true"></i> At least <strong>8 characters</strong></div>
                    <div class="tip-item"><i class="bi" :class="icons.ui.success" aria-hidden="true"></i> Mix of <strong>letters & numbers</strong></div>
                    <div class="tip-item"><i class="bi" :class="icons.ui.success" aria-hidden="true"></i> Avoid <strong>common passwords</strong></div>
                </div>
            </div>
        </div>

        <div class="auth-right">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="icon-wrap"><i class="bi" :class="icons.auth.key" aria-hidden="true"></i></div>
                    <h2>Reset Password</h2>
                    <p>Enter your new password below</p>
                </div>

                <form @submit.prevent="submit" class="auth-form">
                    <div class="form-group">
                        <label>Email Address</label>
                        <div class="input-wrap">
                            <span class="input-icon"><i class="bi" :class="icons.auth.envelope" aria-hidden="true"></i></span>
                            <input
                                type="email"
                                v-model="form.email"
                                required
                                autocomplete="username"
                                :class="['form-input', { 'input-error': form.errors.email }]"
                            />
                        </div>
                        <span v-if="form.errors.email" class="error-msg">{{ form.errors.email }}</span>
                    </div>

                    <div class="form-group">
                        <label>New Password</label>
                        <div class="input-wrap">
                            <span class="input-icon"><i class="bi" :class="icons.auth.passwordLock" aria-hidden="true"></i></span>
                            <input
                                :type="showPass ? 'text' : 'password'"
                                v-model="form.password"
                                required
                                placeholder="Min. 8 characters"
                                autocomplete="new-password"
                                :class="['form-input', { 'input-error': form.errors.password }]"
                            />
                            <button type="button" @click="showPass = !showPass" class="pass-toggle">
                                <i class="bi" :class="showPass ? 'bi-eye-slash' : 'bi-eye'" aria-hidden="true"></i>
                            </button>
                        </div>
                        <span v-if="form.errors.password" class="error-msg">{{ form.errors.password }}</span>
                    </div>

                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <div class="input-wrap">
                            <span class="input-icon"><i class="bi" :class="icons.auth.passwordLock" aria-hidden="true"></i></span>
                            <input
                                :type="showPass ? 'text' : 'password'"
                                v-model="form.password_confirmation"
                                required
                                placeholder="Re-enter new password"
                                autocomplete="new-password"
                                :class="['form-input', { 'input-error': form.errors.password_confirmation }]"
                            />
                        </div>
                        <span v-if="form.errors.password_confirmation" class="error-msg">{{ form.errors.password_confirmation }}</span>
                    </div>

                    <button type="submit" :disabled="form.processing" class="btn-submit">
                        <span v-if="form.processing" class="loading-spinner"></span>
                        <i v-else class="bi" :class="icons.auth.lock" aria-hidden="true"></i>
                        {{ form.processing ? 'Resetting...' : 'Reset Password' }}
                    </button>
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

.tips { display: flex; flex-direction: column; gap: 0.6rem; }
.tips-title { font-weight: 700; color: var(--color-on-primary); margin-bottom: 0.25rem; font-size: 0.95rem; }
.tip-item {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.2);
    border-radius: 10px;
    padding: 0.6rem 1rem;
    font-size: 0.875rem;
    color: var(--color-on-primary);
}
.tip-item strong { color: var(--color-on-primary); }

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

.auth-header { text-align: center; margin-bottom: 2rem; }
.icon-wrap { font-size: 3rem; display: block; margin-bottom: 0.75rem; }
h2 {
    font-family: var(--font-family-heading);
    font-size: 1.8rem; font-weight: 800;
    color: var(--color-primary); margin-bottom: 0.25rem;
}
.auth-header p { color: var(--color-text-muted); font-size: 0.9rem; }

.auth-form { display: flex; flex-direction: column; gap: 1.25rem; }
.form-group { display: flex; flex-direction: column; gap: 0.4rem; }
.form-group label { font-size: 0.875rem; font-weight: 600; color: var(--color-text); }

.input-wrap { position: relative; }
.input-icon {
    position: absolute; left: 0.85rem; top: 50%;
    transform: translateY(-50%); font-size: 1rem;
    pointer-events: none;
}
.form-input {
    width: 100%;
    padding: 0.75rem 2.75rem;
    border: 2px solid var(--color-border);
    border-radius: 12px;
    font-size: 0.9rem;
    font-family: var(--font-family-base);
    transition: border-color 0.2s;
    color: var(--color-text);
}
.form-input:focus { outline: none; border-color: var(--color-accent); }
.input-error { border-color: var(--color-danger) !important; }
.error-msg { color: var(--color-danger); font-size: 0.78rem; }

.pass-toggle {
    position: absolute; right: 0.85rem; top: 50%;
    transform: translateY(-50%);
    background: none; border: none; cursor: pointer; font-size: 1rem;
    border-radius: 6px; transition: opacity 0.2s;
}
.pass-toggle:hover { opacity: 0.7; }
.pass-toggle:focus-visible { outline: 2px solid var(--color-accent-text); outline-offset: 2px; }

.btn-submit {
    width: 100%;
    background: var(--color-primary);
    color: var(--color-on-primary); font-weight: 700; font-size: 1rem;
    font-family: var(--font-family-base);
    padding: 0.85rem; border-radius: 12px; border: none;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 0.5rem; transition: all 0.2s;
}
.btn-submit:hover:not(:disabled) { transform: translateY(-2px); }
.btn-submit:focus-visible { outline: 2px solid var(--color-accent-text); outline-offset: 2px; }
.btn-submit:disabled { opacity: 0.6; cursor: not-allowed; }

.loading-spinner {
    width: 16px; height: 16px;
    border: 2px solid rgba(255,255,255,0.3);
    border-top-color: var(--color-on-primary); border-radius: 50%;
    animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

@media (max-width: 768px) {
    .auth-left { display: none; }
    .auth-root { background: var(--color-primary-light); }
}
</style>

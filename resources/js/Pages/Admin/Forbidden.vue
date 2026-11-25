<template>
  <div class="forbidden-root">
    <div class="card">
      <div class="icon"><i class="bi" :class="icons.auth.obstacle" aria-hidden="true"></i></div>
      <h1 class="title">403 · Access Denied</h1>
      <p class="desc">This section is for Admin only. Please login using an admin account.</p>

      <div class="actions">
        <Link :href="route('login')" class="btn primary">Login</Link>
        <Link :href="route('logout')" method="post" as="button" class="btn">Logout</Link>
        <Link :href="route('stores.index')" class="btn">Back to Stores</Link>
      </div>
    </div>
  </div>
  </template>

<script setup>
import { Link } from '@inertiajs/vue3'
import { icons } from '@/config/icons'
</script>

<style scoped>
* { box-sizing: border-box; }
.forbidden-root {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: var(--color-primary);
  font-family: var(--font-family-base);
}
.card {
  background-color: var(--color-background);
  border: 1px solid var(--color-border);
  border-radius: 12px;
  width: 100%;
  max-width: 520px;
  padding: 2rem;
  text-align: center;
}
.icon { font-size: 3rem; margin-bottom: 0.5rem; }
.title { font-family: var(--font-family-heading); font-size: 1.6rem; font-weight: 800; color: var(--color-text); }
.desc { color: var(--color-text-muted); margin-top: 0.25rem; margin-bottom: 1rem; }
.actions { display: flex; gap: 0.5rem; justify-content: center; flex-wrap: wrap; }
.btn {
  padding: 0.6rem 1rem;
  border-radius: 10px;
  border: 1px solid var(--color-border);
  text-decoration: none;
  color: var(--color-text);
  background-color: var(--color-background);
  font-weight: 700;
  font-size: 0.85rem;
}
.btn:hover { border-color: var(--color-accent-text); color: var(--color-accent-hover); }
.btn:focus-visible { outline: 2px solid var(--color-accent-text); outline-offset: 2px; }
.btn.primary {
  background-color: var(--color-primary);
  color: var(--color-on-primary);
  border: none;
}
.btn.primary:hover { background-color: var(--color-accent-hover); color: var(--color-on-primary); }
.btn.primary:focus-visible { outline: 2px solid var(--color-on-primary); outline-offset: 2px; }
</style>

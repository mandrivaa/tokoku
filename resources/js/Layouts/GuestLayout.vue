<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="guest-auth-shell">
        <div class="guest-auth-panel">
            <div class="guest-brand">
                <Link href="/" class="guest-brand-link">
                    <span class="brand-mark">
                        <i class="bi bi-shop"></i>
                    </span>
                    <div>
                        <div class="guest-brand-name">TOKO MANDRIVA</div>
                        <small>Retail Intelligence</small>
                    </div>
                </Link>
            </div>

            <div class="auth-card">
                <slot />
            </div>
        </div>
    </div>
</template>
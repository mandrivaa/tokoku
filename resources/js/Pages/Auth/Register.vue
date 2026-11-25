<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import FormLabel from '@/Components/FormLabel.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar | TOKOKU" />

        <main class="tokoku-auth">
            <section class="auth-shell">
                <aside class="auth-visual">
                    <div class="brand">
                        <div class="brand-icon">T</div>
                        <span>TOKOKU</span>
                    </div>

                    <div class="visual-content">
                        <span class="eyebrow">RETAIL MANAGEMENT SYSTEM</span>
                        <h2>Bergabung sebagai<br>pelanggan TOKOKU.</h2>
                        <p>
                            Buat akun pelanggan untuk berbelanja dan
                            menyelesaikan pembayaran pesanan melalui
                            QRIS dengan aman.
                        </p>

                        <div class="features">
                            <div class="feature">
                                <span>✓</span>
                                <p>Buat akun pelanggan</p>
                            </div>
                            <div class="feature">
                                <span>✓</span>
                                <p>Bayar pesanan melalui QRIS</p>
                            </div>
                            <div class="feature">
                                <span>✓</span>
                                <p>Pantau status pembayaran</p>
                            </div>
                        </div>
                    </div>

                    <div class="visual-footer">
                        TOKOKU · Retail Intelligence
                    </div>

                    <div class="circle circle-one"></div>
                    <div class="circle circle-two"></div>
                </aside>

                <section class="auth-content">
                    <div class="mobile-brand">
                        <div class="brand-icon">T</div>
                        <span>TOKOKU</span>
                    </div>

                    <div class="form-heading">
                        <span class="eyebrow">GET STARTED</span>
                        <h1>Buat akun pelanggan</h1>
                        <p>Pendaftaran publik hanya tersedia untuk akun pelanggan.</p>
                    </div>

                    <form @submit.prevent="submit" class="auth-form">
                        <div class="form-group">
                            <FormLabel for-id="name" icon="bi-person">Nama Lengkap</FormLabel>
                            <div class="input-box">
                                <span class="input-icon">♙</span>
                                <input
                                    id="name"
                                    v-model="form.name"
                                    type="text"
                                    placeholder="Masukkan nama lengkap"
                                    required
                                    autofocus
                                    autocomplete="name"
                                />
                            </div>
                            <small v-if="form.errors.name" class="error">
                                {{ form.errors.name }}
                            </small>
                        </div>

                        <div class="form-group">
                            <FormLabel for-id="email" icon="bi-envelope">Alamat Email</FormLabel>
                            <div class="input-box">
                                <span class="input-icon">✉</span>
                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    placeholder="nama@email.com"
                                    required
                                    autocomplete="username"
                                />
                            </div>
                            <small v-if="form.errors.email" class="error">
                                {{ form.errors.email }}
                            </small>
                        </div>

                        <div class="form-group">
                            <FormLabel for-id="password" icon="bi-lock">Password</FormLabel>
                            <div class="input-box">
                                <span class="input-icon">♙</span>
                                <input
                                    id="password"
                                    v-model="form.password"
                                    type="password"
                                    placeholder="Buat password"
                                    required
                                    autocomplete="new-password"
                                />
                            </div>
                            <small v-if="form.errors.password" class="error">
                                {{ form.errors.password }}
                            </small>
                        </div>

                        <div class="form-group">
                            <FormLabel for-id="password_confirmation" icon="bi-shield-lock">Konfirmasi Password</FormLabel>
                            <div class="input-box">
                                <span class="input-icon">♙</span>
                                <input
                                    id="password_confirmation"
                                    v-model="form.password_confirmation"
                                    type="password"
                                    placeholder="Ulangi password"
                                    required
                                    autocomplete="new-password"
                                />
                            </div>
                            <small
                                v-if="form.errors.password_confirmation"
                                class="error"
                            >
                                {{ form.errors.password_confirmation }}
                            </small>
                        </div>

                        <button
                            type="submit"
                            class="submit-button"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Memproses...' : 'Daftar sebagai Pelanggan' }}
                            <span>→</span>
                        </button>
                    </form>

                    <div class="divider">
                        <span></span>
                        <small>ATAU</small>
                        <span></span>
                    </div>

                    <p class="register-text">
                        Sudah punya akun?
                        <Link :href="route('login')" class="auth-link">
                            Masuk sekarang
                        </Link>
                    </p>

                    <p class="copyright">
                        © 2026 TOKOKU. All rights reserved.
                    </p>
                </section>
            </section>
        </main>
    </GuestLayout>
</template>

<style scoped>
.tokoku-auth,
.tokoku-auth * {
    box-sizing: border-box;
}

.tokoku-auth {
    --primary: var(--tokoku-primary);
    --primary-dark: #304fc4;
    --navy: #252F40;
    --text: #252F40;
    --muted: #788397;

    position: fixed;
    inset: 0;
    z-index: 9999;
    min-height: 100vh;
    width: 100%;

    display: grid;
    place-items: center;
    padding: 30px;
    overflow-y: auto;

    background: #F1F4FC;
    color: var(--text);
    font-family: Inter, Arial, sans-serif;
}

.auth-shell {
    width: min(100%, 1050px);
    min-height: 680px;

    display: grid;
    grid-template-columns: 1fr 1fr;

    background: white;
    border: 1px solid #e8edf6;
    border-radius: 24px;
    overflow: hidden;

    box-shadow: 0 25px 70px rgba(30, 48, 100, .12);
}

.auth-visual {
    position: relative;
    isolation: isolate;
    overflow: hidden;

    display: flex;
    flex-direction: column;
    justify-content: space-between;

    padding: 45px;
    color: white;

    background: linear-gradient(
        145deg,
        #2D3443 0%,
        #39445B 50%,
        #3b5bdb 100%
    );
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;

    font-size: 20px;
    font-weight: 800;
    letter-spacing: 2px;
}

.brand-icon {
    width: 43px;
    height: 43px;

    display: grid;
    place-items: center;

    border-radius: 13px;
    background: rgba(255,255,255,.17);
    border: 1px solid rgba(255,255,255,.3);

    font-size: 23px;
    font-weight: 800;
}

.visual-content {
    position: relative;
    z-index: 2;
    max-width: 390px;
    margin: 55px 0;
}

.eyebrow {
    color: #8295f3;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 2px;
}

.auth-visual .eyebrow {
    color: #c4ceff;
}

.visual-content h2 {
    margin: 18px 0;
    font-size: 38px;
    line-height: 1.2;
    letter-spacing: -1px;
}

.visual-content > p {
    color: rgba(255,255,255,.75);
    font-size: 14px;
    line-height: 1.9;
}

.features {
    display: flex;
    flex-direction: column;
    gap: 15px;
    margin-top: 35px;
}

.feature {
    display: flex;
    align-items: center;
    gap: 12px;
}

.feature span {
    width: 23px;
    height: 23px;

    display: grid;
    place-items: center;

    border-radius: 50%;
    background: rgba(255,255,255,.18);
    color: white;
    font-size: 12px;
}

.feature p {
    margin: 0;
    color: rgba(255,255,255,.85);
    font-size: 12px;
}

.visual-footer {
    position: relative;
    z-index: 2;
    color: rgba(255,255,255,.5);
    font-size: 11px;
}

.circle {
    position: absolute;
    z-index: -1;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
}

.circle-one {
    width: 400px;
    height: 400px;
    right: -180px;
    top: 100px;

    box-shadow:
        0 0 0 35px rgba(255,255,255,.03),
        0 0 0 75px rgba(255,255,255,.025);
}

.circle-two {
    width: 120px;
    height: 120px;
    right: 50px;
    bottom: 30px;
    background: rgba(255,255,255,.04);
}

.auth-content {
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 50px 65px;
}

.mobile-brand {
    display: none;
}

.form-heading {
    margin-bottom: 27px;
}

.form-heading h1 {
    margin: 12px 0 10px;
    color: var(--navy);
    font-size: 34px;
    font-weight: 800;
    letter-spacing: -1px;
}

.form-heading p {
    margin: 0;
    color: var(--muted);
    font-size: 13px;
    line-height: 1.7;
}

.auth-form {
    display: flex;
    flex-direction: column;
    gap: 17px;
}

.form-group label {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-bottom: 8px;
    color: #34415e;
    font-size: 12px;
    font-weight: 700;
}

.input-box {
    height: 49px;

    display: flex;
    align-items: center;
    gap: 12px;

    padding: 0 16px;

    background: #f8faff;
    border: 1px solid #e1e7f1;
    border-radius: 11px;

    transition: .2s ease;
}

.input-box:focus-within {
    background: white;
    border-color: var(--primary);
    box-shadow: 0 0 0 4px rgba(59,91,219,.10);
}

.input-icon {
    color: #8996ae;
    font-size: 17px;
}

.input-box input {
    width: 100%;
    border: none;
    outline: none;
    background: transparent;
    color: var(--text);
    font-size: 13px;
}

.input-box input::placeholder {
    color: #aab4c5;
}

.error {
    display: block;
    margin-top: 7px;
    color: #dc4242;
    font-size: 11px;
}

.auth-link {
    color: var(--primary);
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.auth-link:hover {
    color: var(--primary-dark);
    text-decoration: underline;
}

.submit-button {
    width: 100%;
    min-height: 51px;

    display: flex;
    justify-content: center;
    align-items: center;
    gap: 12px;

    margin-top: 5px;
    padding: 0 20px;

    border: none;
    border-radius: 11px;

    background: linear-gradient(100deg, var(--primary), var(--primary-dark));
    box-shadow: 0 8px 20px rgba(59,91,219,.23);

    color: white;
    font-size: 13px;
    font-weight: 750;

    cursor: pointer;
    transition: .2s ease;
}

.submit-button:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 12px 25px rgba(59,91,219,.30);
}

.submit-button:disabled {
    opacity: .6;
    cursor: wait;
}

.submit-button span {
    font-size: 18px;
}

.divider {
    display: flex;
    align-items: center;
    gap: 15px;
    margin: 25px 0 18px;
}

.divider span {
    flex: 1;
    height: 1px;
    background: #e8edf5;
}

.divider small {
    color: #a1aabd;
    font-size: 10px;
}

.register-text {
    margin: 0;
    color: #7b879d;
    text-align: center;
    font-size: 12px;
}

.copyright {
    margin: 28px 0 0;
    color: #a5adbc;
    text-align: center;
    font-size: 10px;
}

@media (max-width: 760px) {
    .tokoku-auth {
        padding: 15px;
    }

    .auth-shell {
        width: 100%;
        max-width: 460px;
        min-height: auto;
        display: block;
        border-radius: 20px;
    }

    .auth-visual {
        display: none;
    }

    .auth-content {
        padding: 35px 27px;
    }

    .mobile-brand {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 30px;
        color: var(--navy);
        font-size: 19px;
        font-weight: 800;
        letter-spacing: 1.5px;
    }

    .mobile-brand .brand-icon {
        background: var(--primary);
        color: white;
    }

    .form-heading h1 {
        font-size: 29px;
    }
}

@media (max-width: 380px) {
    .auth-content {
        padding: 28px 20px;
    }
}
</style>
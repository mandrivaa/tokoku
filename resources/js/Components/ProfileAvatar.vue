<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: '',
    },
    name: {
        type: String,
        default: 'Pengguna',
    },
    size: {
        type: String,
        default: 'default',
    },
});

const fallbackImage = '/images/profile-avatar.svg';
const imageSrc = ref(props.src || fallbackImage);

watch(
    () => props.src,
    (src) => {
        imageSrc.value = src || fallbackImage;
    },
);

const useFallbackImage = () => {
    imageSrc.value = fallbackImage;
};
</script>

<template>
    <img
        :src="imageSrc"
        :alt="`Foto profil ${name}`"
        :class="['profile-avatar', `profile-avatar--${size}`]"
        @error="useFallbackImage"
    />
</template>

<style scoped>
.profile-avatar {
    display: block;
    flex: 0 0 auto;
    object-fit: cover;
    background: #e9eeff;
    border: 2px solid rgba(255, 255, 255, 0.7);
    box-shadow: 0 8px 20px rgba(37, 54, 100, 0.12);
    transition: transform 220ms ease, box-shadow 220ms ease;
    animation: avatar-appear 420ms ease-out both;
}

.profile-avatar--default {
    width: 52px;
    height: 52px;
    border-radius: 17px;
}

.profile-avatar--navbar {
    width: 38px;
    height: 38px;
    border-radius: 12px;
}

.profile-avatar--sidebar {
    width: 72px;
    height: 72px;
    border-radius: 22px;
}

.profile-avatar--profile {
    width: 112px;
    height: 112px;
    border-radius: 30px;
}

.profile-avatar:hover {
    transform: translateY(-2px) scale(1.025);
    box-shadow: 0 12px 24px rgba(37, 54, 100, 0.18);
}

@keyframes avatar-appear {
    from {
        opacity: 0;
        transform: translateY(6px) scale(0.96);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

@media (max-width: 575.98px) {
    .profile-avatar--sidebar {
        width: 56px;
        height: 56px;
        border-radius: 18px;
    }

    .profile-avatar--profile {
        width: 88px;
        height: 88px;
        border-radius: 24px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .profile-avatar {
        animation: none;
        transition: none;
    }
}
</style>

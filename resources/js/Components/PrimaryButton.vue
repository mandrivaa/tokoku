<script setup>
defineProps({
    type: {
        type: String,
        default: 'submit',
    },
});
</script>

<template>
    <button
        :type="type"
        class="app-button app-button--primary"
    >
        <slot />
    </button>
</template>

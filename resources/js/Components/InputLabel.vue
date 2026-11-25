<script setup>
defineProps({
    for: {
        type: String,
        default: undefined,
    },
    value: {
        type: String,
    },
    icon: {
        type: String,
        default: 'bi-card-text',
    },
});
</script>

<template>
    <label :for="for" class="form-label form-label-with-icon">
        <i :class="['bi', icon]" aria-hidden="true"></i>
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>

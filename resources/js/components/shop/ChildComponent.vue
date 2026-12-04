<script setup>

import {themeKey} from './keys.js'
import {inject} from 'vue';

// const theme = inject(themeKey, 'light')
const themee = inject('theme', 'light')
</script>

<template>
    <div>
        <button>Поточна тема: {{themee}}</button>
    </div>
</template>

<style scoped>

</style>

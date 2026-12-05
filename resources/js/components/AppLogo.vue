<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const name = computed(() => page.props.name);
</script>

<template>
    <!-- Flaz Cloud mark, with the site's name. -->
    <img src="/brand/flaz.png" alt="" class="size-8 shrink-0" />
    <div class="ml-1 grid flex-1 text-left text-sm leading-tight">
        <span class="truncate font-semibold">{{ name }}</span>
        <span class="truncate text-xs text-muted-foreground"
            >Website Instan</span
        >
    </div>
</template>

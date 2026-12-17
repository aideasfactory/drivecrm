<template>
  <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-primary px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-primary-foreground shadow-sm">
    <Star class="size-3 fill-current" />
    <slot>Top Choice</slot>
  </span>
</template>

<script setup lang="ts">
import { Star } from 'lucide-vue-next'

/**
 * Brand pill for the recommended package or instructor. Replaces the old
 * amber ribbon and red-to-cream card gradient.
 */
</script>

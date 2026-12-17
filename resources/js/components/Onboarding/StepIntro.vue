<template>
  <div class="space-y-2">
    <p class="text-xs font-bold uppercase tracking-[0.14em] text-primary">
      Step {{ step }} of {{ totalSteps }}
    </p>
    <h1 class="text-3xl font-black tracking-tight sm:text-4xl">{{ title }}</h1>
    <p v-if="description" class="max-w-2xl text-base text-muted-foreground sm:text-lg">{{ description }}</p>
    <slot />
  </div>
</template>

<script setup lang="ts">
/**
 * Page heading for an onboarding step: "Step n of 6" eyebrow, title and lead text.
 * Sits above the step's main card so the card holds only the form itself.
 */
withDefaults(defineProps<{
  step: number
  title: string
  description?: string
  totalSteps?: number
}>(), {
  totalSteps: 6,
})
</script>

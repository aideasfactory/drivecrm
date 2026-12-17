<template>
  <header class="sticky top-0 z-50 border-b bg-card/90 backdrop-blur supports-[backdrop-filter]:bg-card/75">
    <div class="max-w-7xl mx-auto flex h-16 items-center justify-between gap-6 px-4 sm:px-6 lg:px-8">
      <span class="flex shrink-0 items-center gap-2">
        <AppLogoIcon class="h-8 w-8" />
        <span class="text-lg font-black tracking-tight">DRIVE</span>
      </span>
      <slot />
    </div>
  </header>
</template>

<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue'

/**
 * Plain public header (logo + optional right-hand content) for public pages
 * outside the 6-step onboarding stepper, e.g. gift voucher purchase.
 */
</script>

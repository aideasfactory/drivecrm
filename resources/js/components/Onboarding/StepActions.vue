<template>
  <div class="flex w-full min-w-0 flex-col-reverse gap-3 border-t pt-6 sm:flex-row sm:items-center sm:justify-between">
    <div class="sm:w-auto [&_a]:block [&_button]:w-full sm:[&_button]:w-auto">
      <slot name="back" />
    </div>
    <div class="flex min-w-0 flex-col gap-3 sm:ml-auto sm:flex-row sm:items-center [&>button]:w-full sm:[&>button]:w-auto">
      <slot />
    </div>
  </div>
</template>

<script setup lang="ts">
/**
 * Back / continue row at the foot of an onboarding step.
 * On mobile the primary action stacks on top at full width, Back underneath.
 */
</script>

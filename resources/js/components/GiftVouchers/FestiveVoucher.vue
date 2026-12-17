<script setup lang="ts">
import { Gift, Snowflake } from 'lucide-vue-next'

/**
 * The festive "wrapped present" look shared by the onboarding promo card and
 * the voucher preview on the gift voucher page: red gradient, gold ribbon
 * with a bow, and drifting snowflakes. Content goes in the default slot.
 * The seasonal colours live only here, so they are easy to change after
 * Christmas.
 */
/**
 * compact: smaller ribbon and padding (sidebar promo).
 * slim: one short strip (mobile promo), vertical ribbon only, bow centred.
 */
withDefaults(defineProps<{ compact?: boolean; slim?: boolean }>(), { compact: false, slim: false })
</script>

<template>
    <div
        class="relative isolate overflow-hidden rounded-xl bg-gradient-to-br from-red-600 via-red-700 to-red-900 text-white shadow-lg ring-1 ring-red-900/20"
    >
        <!-- Snowflakes -->
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <Snowflake class="absolute left-[8%] top-[12%] h-4 w-4 text-white/25" />
            <Snowflake class="absolute left-[38%] top-[6%] h-3 w-3 text-white/20" />
            <Snowflake class="absolute left-[22%] bottom-[14%] h-5 w-5 text-white/15" />
            <Snowflake class="absolute left-[55%] bottom-[30%] h-3 w-3 text-white/20" />
            <Snowflake class="absolute right-[30%] top-[45%] h-6 w-6 text-white/10" />
            <Snowflake class="absolute right-[6%] bottom-[10%] h-4 w-4 text-white/25" />
        </div>

        <!-- Gold ribbon wrapped round the corner, with a bow -->
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute inset-y-0 w-3 bg-gradient-to-b from-amber-200 via-amber-300 to-amber-400 shadow-sm" :class="compact || slim ? 'right-8' : 'right-12'" />
            <div v-if="!slim" class="absolute inset-x-0 h-3 bg-gradient-to-r from-amber-200 via-amber-300 to-amber-400 shadow-sm" :class="compact ? 'top-8' : 'top-12'" />
        </div>
        <div
            aria-hidden="true"
            class="pointer-events-none absolute flex h-10 w-10 items-center justify-center rounded-full bg-amber-300 text-red-700 shadow-md ring-4 ring-amber-200/60"
            :class="slim ? 'right-[1.125rem] top-1/2 -translate-y-1/2' : compact ? 'right-[1.125rem] top-[1.125rem]' : 'right-[2.125rem] top-[2.125rem]'"
        >
            <Gift class="h-5 w-5" />
        </div>

        <div :class="slim ? 'px-4 py-3 pr-16' : compact ? 'p-5 pr-16 pt-14' : 'p-6 pr-20 pt-20'">
            <slot />
        </div>
    </div>
</template>

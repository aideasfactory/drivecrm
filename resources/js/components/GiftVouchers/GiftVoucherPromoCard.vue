<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { ArrowRight, Gift, Sparkles } from 'lucide-vue-next'
import { show as giftVoucherPage } from '@/routes/gift-vouchers'
import FestiveVoucher from '@/components/GiftVouchers/FestiveVoucher.vue'

/**
 * Festive promo for the public gift voucher page, shown on onboarding.
 * slim: a short tappable strip for mobile, where it sits above the form.
 */
withDefaults(defineProps<{ slim?: boolean }>(), { slim: false })
</script>

<template>
    <Link v-if="slim" :href="giftVoucherPage().url" class="block rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500">
        <FestiveVoucher slim>
            <p class="font-semibold leading-tight">Give the gift of driving</p>
            <p class="mt-0.5 inline-flex items-center gap-1 text-xs text-white/85">
                Christmas lesson vouchers
                <ArrowRight class="h-3.5 w-3.5" />
            </p>
        </FestiveVoucher>
    </Link>

    <FestiveVoucher v-else compact>
        <div class="flex flex-col gap-3">
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-xs font-semibold uppercase tracking-wider">
                <Sparkles class="h-3.5 w-3.5 text-amber-200" />
                The perfect Christmas gift
            </span>
            <h2 class="text-2xl font-bold leading-tight">Give the gift of driving</h2>
            <p class="text-sm text-white/85">
                Driving lesson vouchers valid for 12 months, emailed straight away with your personal message. No account
                needed.
            </p>
            <Button as-child size="lg" class="mt-1 w-full bg-white font-semibold text-red-700 shadow-md hover:bg-red-50">
                <Link :href="giftVoucherPage().url">
                    <Gift class="h-4 w-4" />
                    Buy a gift voucher
                    <ArrowRight class="h-4 w-4" />
                </Link>
            </Button>
        </div>
    </FestiveVoucher>
</template>

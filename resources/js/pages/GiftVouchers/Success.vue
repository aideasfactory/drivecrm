<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { CheckCircle2, Clock, Gift, Mail, SearchX, Smartphone, Sparkles } from 'lucide-vue-next'
import FestiveVoucher from '@/components/GiftVouchers/FestiveVoucher.vue'
import PublicHeader from '@/components/Onboarding/PublicHeader.vue'
import OnboardingFooter from '@/components/Onboarding/OnboardingFooter.vue'

defineProps<{
    appName: string
    found: boolean
    paid: boolean
    amount: string | null
    expiresOn: string | null
    sentTo: string | null
    isGift: boolean
    buyerEmail: string | null
    buyUrl: string
}>()
</script>

<template>
    <div class="onboarding-theme flex min-h-screen flex-col">
        <Head title="Thank you" />

        <PublicHeader />

        <main class="mx-auto flex w-full max-w-xl flex-col gap-8 px-4 py-10 sm:px-6 lg:py-14">
            <header class="flex flex-col items-center gap-4 text-center">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-primary px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-primary-foreground shadow-sm"
                >
                    <Sparkles class="size-3.5" />
                    {{ paid ? 'Gift sorted' : 'Nearly there' }}
                </span>
                <h1 class="text-4xl font-black tracking-tight">
                    {{ paid ? 'Thank you!' : found ? 'Confirming your payment' : 'We could not find this purchase' }}
                </h1>
            </header>

            <!-- Paid: the voucher is on its way -->
            <FestiveVoucher v-if="paid">
                <div class="flex flex-col gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-white/75">{{ appName }} gift voucher</p>
                        <p class="mt-1 text-5xl font-extrabold tabular-nums tracking-tight">{{ amount }}</p>
                        <p class="mt-1 text-sm text-white/80">of driving lessons</p>
                        <p v-if="expiresOn" class="mt-1 text-xs text-white/75">Valid until {{ expiresOn }}</p>
                    </div>
                    <div class="flex items-start gap-2 rounded-lg bg-white/15 px-4 py-3 text-sm">
                        <CheckCircle2 class="mt-0.5 h-4 w-4 shrink-0 text-amber-200" />
                        <p>
                            Emailed to <span class="font-semibold break-all">{{ sentTo }}</span>
                        </p>
                    </div>
                </div>
            </FestiveVoucher>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Gift v-if="paid" class="h-5 w-5 text-primary" />
                        <Clock v-else-if="found" class="h-5 w-5 text-muted-foreground" />
                        <SearchX v-else class="h-5 w-5 text-muted-foreground" />
                        {{ paid ? 'What happens next' : found ? 'Stripe is still confirming' : 'Nothing to worry about yet' }}
                    </CardTitle>
                </CardHeader>
                <CardContent class="flex flex-col gap-4 text-sm">
                    <template v-if="paid">
                        <div class="flex items-start gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                <Mail class="h-4 w-4" />
                            </div>
                            <p class="text-muted-foreground">
                                <span class="font-medium text-foreground">Check the inbox.</span>
                                The voucher email has the code and how to use it. It can be forwarded or printed.
                                <template v-if="isGift"> We've also sent a receipt to {{ buyerEmail }}.</template>
                            </p>
                        </div>
                        <div class="flex items-start gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
                                <Smartphone class="h-4 w-4" />
                            </div>
                            <p class="text-muted-foreground">
                                <span class="font-medium text-foreground">Redeem it when booking.</span>
                                The code adds credit to their {{ appName }} account, online or in the app. It's valid for 12
                                months<template v-if="expiresOn">, until {{ expiresOn }}</template>.
                            </p>
                        </div>
                    </template>
                    <p v-else-if="found" class="text-muted-foreground">
                        As soon as Stripe confirms your payment, the voucher is emailed to
                        <span class="font-medium text-foreground break-all">{{ sentTo }}</span>. You don't need to stay
                        on this page or pay again.
                    </p>
                    <p v-else class="text-muted-foreground">
                        If you were charged, the voucher will still be emailed once Stripe confirms the payment.
                    </p>

                    <Button as="a" :href="buyUrl" variant="outline" class="mt-2 w-full sm:w-fit">
                        <Gift class="h-4 w-4" />
                        Buy another voucher
                    </Button>
                </CardContent>
            </Card>
        </main>

        <OnboardingFooter />
    </div>
</template>

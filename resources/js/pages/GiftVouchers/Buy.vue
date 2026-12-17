<script setup lang="ts">
import { computed } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Checkbox } from '@/components/ui/checkbox'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Spinner } from '@/components/ui/spinner'
import { Textarea } from '@/components/ui/textarea'
import { CarFront, Clock, Gift, Lock, Mail, Sparkles } from 'lucide-vue-next'
import { store } from '@/routes/gift-vouchers'
import FestiveVoucher from '@/components/GiftVouchers/FestiveVoucher.vue'

interface VoucherAmount {
    amount_pence: number
    label: string
}

const props = defineProps<{
    appName: string
    amounts: VoucherAmount[]
    messageMaxLength: number
    cancelled: boolean
    onboardingUrl: string
}>()

/** Highlighted as "Popular" and picked by default when it is on offer. */
const POPULAR_AMOUNT_PENCE = 10000

const form = useForm({
    amount_pence: (props.amounts.find((a) => a.amount_pence === POPULAR_AMOUNT_PENCE) ?? props.amounts[0])?.amount_pence ?? null as number | null,
    buyer_name: '',
    buyer_email: '',
    send_as_gift: false,
    recipient_name: '',
    recipient_email: '',
    message: '',
})

const paymentError = computed(() => (form.errors as Record<string, string | undefined>).payment)

const selectedLabel = computed(() => props.amounts.find((a) => a.amount_pence === form.amount_pence)?.label ?? '')

const previewTo = computed(() =>
    form.send_as_gift ? form.recipient_name.trim() || 'Someone special' : form.buyer_name.trim() || 'You',
)

const previewFrom = computed(() => form.buyer_name.trim() || 'You')

const previewMessage = computed(() => (form.send_as_gift ? form.message.trim() : ''))

const reasons = [
    { icon: Clock, title: 'Valid for 12 months', text: 'From the day you buy it. The end date is on the voucher.' },
    { icon: Mail, title: 'Emailed straight away', text: 'With your personal message, ready to forward or print.' },
    { icon: CarFront, title: 'For any lessons', text: 'Put towards any lessons they book and pay for in full.' },
    { icon: Lock, title: 'Secure payment', text: 'Pay safely with Stripe. No account needed.' },
]

function submit(): void {
    form.post(store.url())
}
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-red-50 via-background to-muted dark:from-red-950/30">
        <Head :title="`${appName} gift vouchers`" />

        <div class="mx-auto flex max-w-6xl flex-col gap-10 px-4 py-12 sm:px-6 lg:py-16">
            <header class="mx-auto flex max-w-2xl flex-col items-center gap-4 text-center">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-red-600 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-white shadow-sm"
                >
                    <Sparkles class="h-3.5 w-3.5 text-amber-200" />
                    The perfect Christmas gift
                </span>
                <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">Give the gift of driving</h1>
                <p class="text-lg text-muted-foreground">
                    A {{ appName }} gift voucher is credit towards driving lessons, valid for 12 months, and it lands
                    in their inbox the moment you pay.
                </p>
            </header>

            <Alert v-if="cancelled" class="mx-auto max-w-2xl">
                <AlertDescription>Payment was cancelled and nothing was charged. You can try again below.</AlertDescription>
            </Alert>

            <div class="grid grid-cols-1 gap-8 lg:grid-cols-5">
                <!-- Live voucher preview -->
                <aside class="flex flex-col gap-6 lg:col-span-2">
                    <div class="flex flex-col gap-6 lg:sticky lg:top-8">
                        <FestiveVoucher>
                            <div class="flex flex-col gap-5">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-widest text-white/75">{{ appName }} gift voucher</p>
                                    <p class="mt-1 text-5xl font-extrabold tabular-nums tracking-tight">{{ selectedLabel || '£—' }}</p>
                                    <p class="mt-1 text-sm text-white/80">of driving lessons</p>
                                </div>

                                <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
                                    <dt class="text-white/70">To</dt>
                                    <dd class="truncate font-medium">{{ previewTo }}</dd>
                                    <template v-if="form.send_as_gift">
                                        <dt class="text-white/70">From</dt>
                                        <dd class="truncate font-medium">{{ previewFrom }}</dd>
                                    </template>
                                </dl>

                                <blockquote
                                    v-if="previewMessage"
                                    class="line-clamp-4 whitespace-pre-line border-l-2 border-amber-300 pl-3 text-sm italic text-white/90"
                                >
                                    {{ previewMessage }}
                                </blockquote>

                                <div class="rounded-lg border border-dashed border-white/40 bg-white/10 px-4 py-3 text-center">
                                    <p class="font-mono text-xl font-bold tracking-[0.3em]">XXXX XXXX</p>
                                    <p class="mt-1 text-xs text-white/70">Their code arrives by email</p>
                                </div>
                            </div>
                        </FestiveVoucher>

                        <Card>
                            <CardContent class="flex flex-col gap-4">
                                <div v-for="reason in reasons" :key="reason.title" class="flex items-start gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-300">
                                        <component :is="reason.icon" class="h-4 w-4" />
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium">{{ reason.title }}</p>
                                        <p class="text-sm text-muted-foreground">{{ reason.text }}</p>
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </aside>

                <!-- Purchase form -->
                <Card class="lg:col-span-3">
                    <CardHeader>
                        <CardTitle class="flex items-center gap-2"><Gift class="h-5 w-5 text-red-600" /> Buy a gift voucher</CardTitle>
                        <CardDescription>No account needed. You'll pay securely with Stripe.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <p v-if="amounts.length === 0" class="text-sm text-muted-foreground">
                            Gift vouchers are not available right now. Please check back soon.
                        </p>

                        <form v-else class="space-y-6" novalidate @submit.prevent="submit">
                            <div class="space-y-2">
                                <Label>Choose an amount <span class="text-destructive">*</span></Label>
                                <div class="grid grid-cols-4 gap-2 pt-2 sm:grid-cols-7">
                                    <button
                                        v-for="amount in amounts"
                                        :key="amount.amount_pence"
                                        type="button"
                                        :aria-pressed="form.amount_pence === amount.amount_pence"
                                        class="relative cursor-pointer rounded-lg border-2 px-2 py-2.5 text-center text-base font-semibold tabular-nums transition"
                                        :class="
                                            form.amount_pence === amount.amount_pence
                                                ? 'border-red-600 bg-red-50 text-red-700 shadow-sm dark:bg-red-950/40 dark:text-red-300'
                                                : 'border-border hover:border-red-300 hover:bg-red-50/50 dark:hover:bg-red-950/20'
                                        "
                                        @click="form.amount_pence = amount.amount_pence"
                                    >
                                        <span
                                            v-if="amount.amount_pence === POPULAR_AMOUNT_PENCE"
                                            class="absolute -top-2 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-red-600 px-1.5 py-0.5 text-[9px] font-semibold uppercase leading-tight tracking-wide text-white"
                                        >
                                            Popular
                                        </span>
                                        {{ amount.label.replace(/\.00$/, '') }}
                                    </button>
                                </div>
                                <p v-if="form.errors.amount_pence" class="text-sm text-destructive">{{ form.errors.amount_pence }}</p>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="buyer_name">Your name <span class="text-destructive">*</span></Label>
                                    <Input id="buyer_name" v-model="form.buyer_name" autocomplete="name" maxlength="120" />
                                    <p v-if="form.errors.buyer_name" class="text-sm text-destructive">{{ form.errors.buyer_name }}</p>
                                </div>
                                <div class="space-y-2">
                                    <Label for="buyer_email">Your email <span class="text-destructive">*</span></Label>
                                    <Input id="buyer_email" v-model="form.buyer_email" type="email" autocomplete="email" maxlength="255" />
                                    <p v-if="form.errors.buyer_email" class="text-sm text-destructive">{{ form.errors.buyer_email }}</p>
                                </div>
                            </div>

                            <div
                                class="flex items-start gap-3 rounded-lg border p-4 transition"
                                :class="form.send_as_gift ? 'border-red-300 bg-red-50/60 dark:border-red-900 dark:bg-red-950/30' : ''"
                            >
                                <Checkbox id="send_as_gift" :model-value="form.send_as_gift" @update:model-value="(v) => (form.send_as_gift = v === true)" />
                                <label for="send_as_gift" class="cursor-pointer text-sm leading-snug">
                                    <span class="flex items-center gap-1.5 font-medium"><Gift class="h-4 w-4 text-red-600" /> Send it as a gift</span>
                                    <span class="block text-muted-foreground">
                                        We'll email the voucher straight to the recipient and send you a receipt. Otherwise the voucher comes to you.
                                    </span>
                                </label>
                            </div>

                            <div v-if="form.send_as_gift" class="space-y-4">
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div class="space-y-2">
                                        <Label for="recipient_name">Recipient's name <span class="text-destructive">*</span></Label>
                                        <Input id="recipient_name" v-model="form.recipient_name" maxlength="120" />
                                        <p v-if="form.errors.recipient_name" class="text-sm text-destructive">{{ form.errors.recipient_name }}</p>
                                    </div>
                                    <div class="space-y-2">
                                        <Label for="recipient_email">Recipient's email <span class="text-destructive">*</span></Label>
                                        <Input id="recipient_email" v-model="form.recipient_email" type="email" maxlength="255" />
                                        <p v-if="form.errors.recipient_email" class="text-sm text-destructive">{{ form.errors.recipient_email }}</p>
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <Label for="message">Personal message (optional)</Label>
                                    <Textarea
                                        id="message"
                                        v-model="form.message"
                                        rows="4"
                                        :maxlength="messageMaxLength"
                                        placeholder="Merry Christmas! Time to hit the road…"
                                    />
                                    <p class="text-xs text-muted-foreground">{{ form.message.length }} / {{ messageMaxLength }}</p>
                                    <p v-if="form.errors.message" class="text-sm text-destructive">{{ form.errors.message }}</p>
                                </div>
                            </div>

                            <p v-if="paymentError" class="text-sm text-destructive">{{ paymentError }}</p>

                            <Button
                                type="submit"
                                class="w-full cursor-pointer bg-red-600 text-white shadow-md hover:bg-red-700"
                                size="lg"
                                :disabled="form.processing || !form.amount_pence"
                            >
                                <Spinner v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                                <Lock v-else class="mr-2 h-4 w-4" />
                                Pay {{ selectedLabel }}
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>

            <p class="text-center text-sm text-muted-foreground">
                Learning to drive yourself? <a :href="onboardingUrl" class="font-medium underline">Book lessons</a>
            </p>
        </div>
    </div>
</template>

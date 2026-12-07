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
import { Gift, Lock } from 'lucide-vue-next'
import { store } from '@/routes/gift-vouchers'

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

const form = useForm({
    amount_pence: props.amounts[0]?.amount_pence ?? null as number | null,
    buyer_name: '',
    buyer_email: '',
    send_as_gift: false,
    recipient_name: '',
    recipient_email: '',
    message: '',
})

const paymentError = computed(() => (form.errors as Record<string, string | undefined>).payment)

const selectedLabel = computed(() => props.amounts.find((a) => a.amount_pence === form.amount_pence)?.label ?? '')

function submit(): void {
    form.post(store.url())
}
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-background to-muted">
        <Head :title="`${appName} gift vouchers`" />

        <div class="mx-auto flex max-w-2xl flex-col gap-8 px-4 py-12 sm:px-6 lg:py-16">
            <header class="text-center">
                <p class="text-sm font-medium uppercase tracking-wider text-muted-foreground">{{ appName }}</p>
                <h1 class="mt-3 text-4xl font-bold tracking-tight">Gift driving lessons</h1>
                <p class="mt-4 text-lg text-muted-foreground">
                    A gift voucher is credit towards driving lessons with {{ appName }}. It never expires and can be
                    used on any lessons the learner books and pays for in full.
                </p>
            </header>

            <Alert v-if="cancelled">
                <AlertDescription>Payment was cancelled and nothing was charged. You can try again below.</AlertDescription>
            </Alert>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2"><Gift class="h-5 w-5" /> Buy a gift voucher</CardTitle>
                    <CardDescription>No account needed. You'll pay securely with Stripe.</CardDescription>
                </CardHeader>
                <CardContent>
                    <p v-if="amounts.length === 0" class="text-sm text-muted-foreground">
                        Gift vouchers are not available right now. Please check back soon.
                    </p>

                    <form v-else class="space-y-6" novalidate @submit.prevent="submit">
                        <div class="space-y-2">
                            <Label>Amount <span class="text-destructive">*</span></Label>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <button
                                    v-for="amount in amounts"
                                    :key="amount.amount_pence"
                                    type="button"
                                    class="cursor-pointer rounded-lg border p-3 text-center text-lg font-semibold transition"
                                    :class="form.amount_pence === amount.amount_pence ? 'border-primary bg-primary/5' : 'hover:border-primary'"
                                    @click="form.amount_pence = amount.amount_pence"
                                >
                                    {{ amount.label }}
                                </button>
                            </div>
                            <p v-if="form.errors.amount_pence" class="text-sm text-destructive">{{ form.errors.amount_pence }}</p>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-2">
                                <Label for="buyer_name">Your name <span class="text-destructive">*</span></Label>
                                <Input id="buyer_name" v-model="form.buyer_name" autocomplete="name" maxlength="255" />
                                <p v-if="form.errors.buyer_name" class="text-sm text-destructive">{{ form.errors.buyer_name }}</p>
                            </div>
                            <div class="space-y-2">
                                <Label for="buyer_email">Your email <span class="text-destructive">*</span></Label>
                                <Input id="buyer_email" v-model="form.buyer_email" type="email" autocomplete="email" maxlength="255" />
                                <p v-if="form.errors.buyer_email" class="text-sm text-destructive">{{ form.errors.buyer_email }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3 rounded-lg border p-4">
                            <Checkbox id="send_as_gift" :model-value="form.send_as_gift" @update:model-value="(v) => (form.send_as_gift = v === true)" />
                            <label for="send_as_gift" class="cursor-pointer text-sm leading-snug">
                                <span class="font-medium">Send it as a gift</span>
                                <span class="block text-muted-foreground">
                                    We'll email the voucher straight to the recipient and send you a receipt. Otherwise the voucher comes to you.
                                </span>
                            </label>
                        </div>

                        <div v-if="form.send_as_gift" class="space-y-4">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div class="space-y-2">
                                    <Label for="recipient_name">Recipient's name <span class="text-destructive">*</span></Label>
                                    <Input id="recipient_name" v-model="form.recipient_name" maxlength="255" />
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
                                <Textarea id="message" v-model="form.message" rows="4" :maxlength="messageMaxLength" />
                                <p class="text-xs text-muted-foreground">{{ form.message.length }} / {{ messageMaxLength }}</p>
                                <p v-if="form.errors.message" class="text-sm text-destructive">{{ form.errors.message }}</p>
                            </div>
                        </div>

                        <p v-if="paymentError" class="text-sm text-destructive">{{ paymentError }}</p>

                        <Button type="submit" class="w-full cursor-pointer" size="lg" :disabled="form.processing || !form.amount_pence">
                            <Spinner v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" />
                            <Lock v-else class="mr-2 h-4 w-4" />
                            Pay {{ selectedLabel }}
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <p class="text-center text-sm text-muted-foreground">
                Learning to drive yourself? <a :href="onboardingUrl" class="font-medium underline">Book lessons</a>
            </p>
        </div>
    </div>
</template>

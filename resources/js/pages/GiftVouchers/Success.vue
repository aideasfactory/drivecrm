<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { CheckCircle2, Clock } from 'lucide-vue-next'

defineProps<{
    appName: string
    found: boolean
    paid: boolean
    amount: string | null
    sentTo: string | null
    isGift: boolean
    buyerEmail: string | null
    buyUrl: string
}>()
</script>

<template>
    <div class="min-h-screen bg-gradient-to-b from-background to-muted">
        <Head title="Thank you" />

        <div class="mx-auto max-w-xl px-4 py-16 sm:px-6">
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <CheckCircle2 v-if="paid" class="h-6 w-6 text-green-600" />
                        <Clock v-else class="h-6 w-6 text-muted-foreground" />
                        {{ paid ? 'Thank you — your gift voucher is on its way' : found ? 'Payment is being confirmed' : 'We could not find this purchase' }}
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4 text-sm">
                    <template v-if="paid">
                        <p>
                            Your {{ amount }} {{ appName }} gift voucher has been emailed to
                            <span class="font-medium">{{ sentTo }}</span>.
                        </p>
                        <p v-if="isGift">We've also sent a receipt to {{ buyerEmail }}.</p>
                    </template>
                    <template v-else-if="found">
                        <p>
                            Stripe is still confirming your payment. As soon as it's confirmed the voucher is emailed
                            to {{ sentTo }} — you don't need to stay on this page or pay again.
                        </p>
                    </template>
                    <template v-else>
                        <p>If you were charged, the voucher will still be emailed once Stripe confirms the payment.</p>
                    </template>

                    <Button as="a" :href="buyUrl" variant="outline">Buy another voucher</Button>
                </CardContent>
            </Card>
        </div>
    </div>
</template>

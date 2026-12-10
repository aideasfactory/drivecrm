<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, useForm, usePage } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Textarea } from '@/components/ui/textarea'
import { Ban, Mail, RotateCcw } from 'lucide-vue-next'
import { cancel, index as giftVouchersIndex, refund, resend } from '@/routes/gift-vouchers'

interface Voucher {
    id: number
    code: string
    amount_pence: number
    remaining_pence: number
    refunded_pence: number
    expired_pence: number
    unspent_pence: number
    status: 'unclaimed' | 'claimed' | 'spent' | 'cancelled' | 'expired'
    status_label: string
    buyer_name: string | null
    buyer_email: string | null
    recipient_name: string | null
    recipient_email: string | null
    send_as_gift: boolean
    message: string | null
    purchased_at: string | null
    expires_at: string | null
    expired_at: string | null
    stripe_reference: string | null
    learner: { id: number; name: string; email: string | null } | null
    claimed_at: string | null
    cancelled_at: string | null
    cancelled_by: string | null
    cancellation_reason: string | null
    voucher_emailed_at: string | null
    receipt_emailed_at: string | null
}

interface VoucherEvent {
    id: number
    label: string
    amount_pence: number | null
    actor: string
    reason: string | null
    stripe_reference: string | null
    to: string | null
    created_at: string | null
}

interface Spend {
    order_id: number
    package: string | null
    amount_pence: number
    restored_pence: number
    status: string
    created_at: string | null
}

interface CreditEntry {
    id: number
    label: string
    direction: number
    amount_pence: number
    reason: string | null
    order_id: number | null
    actor: string
    created_at: string | null
}

const props = defineProps<{
    voucher: Voucher
    events: VoucherEvent[]
    spends: Spend[]
    creditHistory: CreditEntry[]
}>()

const page = usePage()
const flash = computed(() => (page.props as unknown as { flash?: { success?: string | null; error?: string | null } }).flash)

const errorsOf = (form: { errors: object }): Record<string, string | undefined> => form.errors as Record<string, string | undefined>

const formatCurrency = (pence: number | null): string =>
    pence === null ? '—' : new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(pence / 100)

const formatDateTime = (date: string | null): string =>
    date ? new Date(date).toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—'

const isCancelled = computed(() => props.voucher.status === 'cancelled')

const resendForm = useForm({ email: 'voucher' as 'voucher' | 'receipt', to: null as 'recipient' | 'buyer' | null })
function sendEmail(email: 'voucher' | 'receipt', to: 'recipient' | 'buyer' | null = null): void {
    resendForm.email = email
    resendForm.to = to
    resendForm.post(resend.url(props.voucher.id), { preserveScroll: true })
}

const cancelOpen = ref(false)
const cancelForm = useForm({ reason: '' })
function submitCancel(): void {
    cancelForm.post(cancel.url(props.voucher.id), { preserveScroll: true, onSuccess: () => { cancelOpen.value = false; cancelForm.reset() } })
}

const refundOpen = ref(false)
const refundForm = useForm({ amount: '', reason: '' })
function submitRefund(): void {
    refundForm
        .transform((data) => ({ amount_pence: Math.round(parseFloat(data.amount || '0') * 100), reason: data.reason }))
        .post(refund.url(props.voucher.id), { preserveScroll: true, onSuccess: () => { refundOpen.value = false; refundForm.reset() } })
}
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Gift Vouchers', href: giftVouchersIndex().url }, { title: voucher.code }]">
        <Head :title="`Voucher ${voucher.code}`" />
        <div class="flex flex-col gap-6 p-6">
            <Alert v-if="flash?.success"><AlertDescription>{{ flash?.success }}</AlertDescription></Alert>
            <Alert v-if="Object.keys(resendForm.errors).length || flash?.error" variant="destructive">
                <AlertDescription>{{ flash?.error ?? Object.values(resendForm.errors)[0] }}</AlertDescription>
            </Alert>

            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="font-mono text-3xl font-bold tracking-widest">{{ voucher.code }}</h1>
                    <div class="mt-2 flex items-center gap-2">
                        <Badge>{{ voucher.status_label }}</Badge>
                        <span class="text-sm text-muted-foreground">
                            Purchased {{ formatDateTime(voucher.purchased_at) }}
                            · {{ voucher.status === 'expired' ? 'Expired' : 'Expires' }} {{ formatDateTime(voucher.expired_at ?? voucher.expires_at) }}
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Button variant="outline" :disabled="resendForm.processing" @click="sendEmail('voucher')">
                        <Mail class="h-4 w-4" /> Resend voucher{{ voucher.send_as_gift ? ' to recipient' : '' }}
                    </Button>
                    <Button v-if="voucher.send_as_gift" variant="outline" :disabled="resendForm.processing" @click="sendEmail('voucher', 'buyer')">
                        <Mail class="h-4 w-4" /> Send voucher to buyer
                    </Button>
                    <Button v-if="voucher.send_as_gift" variant="outline" :disabled="resendForm.processing" @click="sendEmail('receipt')">
                        <Mail class="h-4 w-4" /> Resend receipt
                    </Button>
                    <Button v-if="!isCancelled && voucher.unspent_pence > 0" variant="outline" @click="refundOpen = true">
                        <RotateCcw class="h-4 w-4" /> Refund
                    </Button>
                    <Button v-if="!isCancelled" variant="destructive" @click="cancelOpen = true">
                        <Ban class="h-4 w-4" /> Cancel voucher
                    </Button>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <Card>
                    <CardHeader><CardTitle>Value</CardTitle></CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-muted-foreground">Paid</span><span class="font-medium">{{ formatCurrency(voucher.amount_pence) }}</span></div>
                        <div class="flex justify-between"><span class="text-muted-foreground">Remaining</span><span class="font-medium">{{ formatCurrency(voucher.remaining_pence) }}</span></div>
                        <div class="flex justify-between"><span class="text-muted-foreground">Paid and still unspent</span><span class="font-medium">{{ formatCurrency(voucher.unspent_pence) }}</span></div>
                        <div v-if="voucher.expired_pence > 0" class="flex justify-between"><span class="text-muted-foreground">Expired unused</span><span class="font-medium">{{ formatCurrency(voucher.expired_pence) }}</span></div>
                        <div class="flex justify-between"><span class="text-muted-foreground">Refunded</span><span class="font-medium">{{ formatCurrency(voucher.refunded_pence) }}</span></div>
                        <div class="flex justify-between"><span class="text-muted-foreground">Stripe</span><span class="font-mono text-xs">{{ voucher.stripe_reference ?? '—' }}</span></div>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Buyer and recipient</CardTitle></CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div><div class="text-muted-foreground">Buyer</div>{{ voucher.buyer_name }} · {{ voucher.buyer_email }}</div>
                        <div v-if="voucher.send_as_gift"><div class="text-muted-foreground">Recipient</div>{{ voucher.recipient_name }} · {{ voucher.recipient_email }}</div>
                        <div v-if="voucher.message"><div class="text-muted-foreground">Message</div><p class="whitespace-pre-line">{{ voucher.message }}</p></div>
                        <div class="text-xs text-muted-foreground">Voucher emailed {{ formatDateTime(voucher.voucher_emailed_at) }}<template v-if="voucher.send_as_gift"> · Receipt emailed {{ formatDateTime(voucher.receipt_emailed_at) }}</template></div>
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader><CardTitle>Learner</CardTitle></CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <template v-if="voucher.learner">
                            <div>{{ voucher.learner.name }} · {{ voucher.learner.email }}</div>
                            <div class="text-muted-foreground">Claimed {{ formatDateTime(voucher.claimed_at) }}</div>
                        </template>
                        <p v-else class="text-muted-foreground">Not claimed yet.</p>
                        <div v-if="isCancelled" class="rounded-md border border-destructive/30 p-3">
                            Cancelled {{ formatDateTime(voucher.cancelled_at) }} by {{ voucher.cancelled_by ?? '—' }}: {{ voucher.cancellation_reason }}
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Card v-if="spends.length">
                <CardHeader><CardTitle>Spent on bookings</CardTitle></CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader><TableRow><TableHead>Booking</TableHead><TableHead>Package</TableHead><TableHead class="text-right">Credit</TableHead><TableHead class="text-right">Restored</TableHead><TableHead>Status</TableHead><TableHead>When</TableHead></TableRow></TableHeader>
                        <TableBody>
                            <TableRow v-for="spend in spends" :key="`${spend.order_id}-${spend.created_at}`">
                                <TableCell>#{{ spend.order_id }}</TableCell>
                                <TableCell>{{ spend.package ?? '—' }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ formatCurrency(spend.amount_pence) }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ formatCurrency(spend.restored_pence) }}</TableCell>
                                <TableCell><Badge variant="outline">{{ spend.status === 'reserved' ? 'Set aside' : spend.status === 'spent' ? 'Spent' : 'Released' }}</Badge></TableCell>
                                <TableCell class="text-sm">{{ formatDateTime(spend.created_at) }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>History</CardTitle></CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader><TableRow><TableHead>When</TableHead><TableHead>What</TableHead><TableHead class="text-right">Amount</TableHead><TableHead>Who</TableHead><TableHead>Reason / detail</TableHead></TableRow></TableHeader>
                        <TableBody>
                            <TableRow v-for="event in events" :key="`e-${event.id}`">
                                <TableCell class="text-sm">{{ formatDateTime(event.created_at) }}</TableCell>
                                <TableCell>{{ event.label }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ formatCurrency(event.amount_pence) }}</TableCell>
                                <TableCell class="text-sm">{{ event.actor }}</TableCell>
                                <TableCell class="text-sm">{{ [event.reason, event.to ? `to ${event.to}` : null, event.stripe_reference].filter(Boolean).join(' · ') || '—' }}</TableCell>
                            </TableRow>
                            <TableRow v-for="entry in creditHistory" :key="`c-${entry.id}`">
                                <TableCell class="text-sm">{{ formatDateTime(entry.created_at) }}</TableCell>
                                <TableCell>Credit: {{ entry.label }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ entry.direction < 0 ? '−' : '' }}{{ formatCurrency(entry.amount_pence) }}</TableCell>
                                <TableCell class="text-sm">{{ entry.actor }}</TableCell>
                                <TableCell class="text-sm">{{ entry.reason ?? '—' }}<template v-if="entry.order_id"> · booking #{{ entry.order_id }}</template></TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>

        <Sheet v-model:open="cancelOpen">
            <SheetContent side="right" class="flex flex-col gap-4 overflow-y-auto sm:max-w-md">
                <SheetHeader>
                    <SheetTitle>Cancel voucher {{ voucher.code }}</SheetTitle>
                    <SheetDescription>
                        The code stops working. If it was claimed, the {{ formatCurrency(voucher.unspent_pence) }} still unspent is removed from the learner's credit; anything already spent stays spent.
                        No money is refunded — use Refund for that.
                    </SheetDescription>
                </SheetHeader>
                <div class="space-y-2 px-4">
                    <Label for="cancel_reason">Reason</Label>
                    <Textarea id="cancel_reason" v-model="cancelForm.reason" rows="3" />
                    <p v-if="cancelForm.errors.reason" class="text-sm text-destructive">{{ cancelForm.errors.reason }}</p>
                    <p v-if="errorsOf(cancelForm).voucher" class="text-sm text-destructive">{{ errorsOf(cancelForm).voucher }}</p>
                </div>
                <SheetFooter>
                    <Button variant="outline" @click="cancelOpen = false">Keep voucher</Button>
                    <Button variant="destructive" :disabled="cancelForm.processing" @click="submitCancel">Cancel voucher</Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>

        <Sheet v-model:open="refundOpen">
            <SheetContent side="right" class="flex flex-col gap-4 overflow-y-auto sm:max-w-md">
                <SheetHeader>
                    <SheetTitle>Refund voucher {{ voucher.code }}</SheetTitle>
                    <SheetDescription>
                        Refunds the buyer's payment through Stripe. Up to {{ formatCurrency(voucher.unspent_pence) }} (paid and still unspent).
                        The refunded amount is taken off the voucher; refunding everything left cancels the code.
                    </SheetDescription>
                </SheetHeader>
                <div class="space-y-4 px-4">
                    <div class="space-y-2">
                        <Label for="refund_amount">Amount (£)</Label>
                        <Input id="refund_amount" v-model="refundForm.amount" type="number" min="0.01" step="0.01" :max="voucher.unspent_pence / 100" />
                        <p v-if="errorsOf(refundForm).amount_pence" class="text-sm text-destructive">{{ errorsOf(refundForm).amount_pence }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="refund_reason">Reason</Label>
                        <Textarea id="refund_reason" v-model="refundForm.reason" rows="3" />
                        <p v-if="refundForm.errors.reason" class="text-sm text-destructive">{{ refundForm.errors.reason }}</p>
                        <p v-if="errorsOf(refundForm).voucher" class="text-sm text-destructive">{{ errorsOf(refundForm).voucher }}</p>
                    </div>
                </div>
                <SheetFooter>
                    <Button variant="outline" @click="refundOpen = false">Close</Button>
                    <Button :disabled="refundForm.processing" @click="submitRefund">Refund</Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    </AppLayout>
</template>

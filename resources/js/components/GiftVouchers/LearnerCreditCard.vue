<script setup lang="ts">
import { onMounted, ref } from 'vue'
import axios from 'axios'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Sheet, SheetContent, SheetDescription, SheetFooter, SheetHeader, SheetTitle } from '@/components/ui/sheet'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Skeleton } from '@/components/ui/skeleton'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Textarea } from '@/components/ui/textarea'
import { toast } from '@/components/ui/sonner'
import { Gift, Plus } from 'lucide-vue-next'
import { giftCredit } from '@/routes/pupils'
import { store as storeLearnerCredit } from '@/routes/gift-vouchers/learner-credit'

interface CreditEntry {
    id: number
    label: string
    direction: number
    amount_pence: number
    available_after_pence: number
    reason: string | null
    voucher_code: string | null
    order_id: number | null
    actor: string
    created_at: string | null
}

interface ExpiringCredit {
    amount_pence: number
    expires_at: string | null
    source_label: string
    voucher_code: string | null
}

const props = defineProps<{ studentId: number }>()

const loading = ref(true)
const balance = ref(0)
const reserved = ref(0)
const canAddCredit = ref(false)
const history = ref<CreditEntry[]>([])
const expiring = ref<ExpiringCredit[]>([])

const addOpen = ref(false)
const amount = ref('')
const reason = ref('')
const saving = ref(false)
const errors = ref<Record<string, string>>({})

const formatCurrency = (pence: number): string =>
    new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(pence / 100)

const formatDay = (date: string | null): string =>
    date ? new Date(date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Never'

const formatDate = (date: string | null): string =>
    date ? new Date(date).toLocaleString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—'

async function load(): Promise<void> {
    loading.value = true
    try {
        const { data } = await axios.get(giftCredit.url(props.studentId))
        balance.value = data.balance_pence
        reserved.value = data.reserved_pence
        canAddCredit.value = data.can_add_credit
        history.value = data.history ?? []
        expiring.value = data.expiring ?? []
    } catch {
        toast.error('Failed to load gift credit')
    } finally {
        loading.value = false
    }
}

async function addCredit(): Promise<void> {
    saving.value = true
    errors.value = {}
    try {
        await axios.post(storeLearnerCredit.url(props.studentId), {
            amount_pence: Math.round(parseFloat(amount.value || '0') * 100),
            reason: reason.value,
        })
        toast.success('Credit added')
        addOpen.value = false
        amount.value = ''
        reason.value = ''
        await load()
    } catch (error: any) {
        const fieldErrors = error?.response?.data?.errors ?? {}
        errors.value = Object.fromEntries(Object.entries(fieldErrors).map(([k, v]) => [k, (v as string[])[0]]))
        if (!Object.keys(errors.value).length) toast.error(error?.response?.data?.message ?? 'Failed to add credit')
    } finally {
        saving.value = false
    }
}

onMounted(load)
</script>

<template>
    <Skeleton v-if="loading" class="h-24 w-full" />
    <Card v-else>
        <CardHeader class="flex flex-row items-center justify-between gap-4">
            <CardTitle class="flex items-center gap-2"><Gift class="h-5 w-5" /> Gift credit</CardTitle>
            <Button v-if="canAddCredit" size="sm" variant="outline" @click="addOpen = true"><Plus class="h-4 w-4" /> Add credit</Button>
        </CardHeader>
        <CardContent class="space-y-4">
            <div class="flex gap-8">
                <div><div class="text-sm text-muted-foreground">Balance</div><div class="text-2xl font-semibold tabular-nums">{{ formatCurrency(balance) }}</div></div>
                <div v-if="reserved > 0"><div class="text-sm text-muted-foreground">Set aside for a checkout</div><div class="text-2xl font-semibold tabular-nums">{{ formatCurrency(reserved) }}</div></div>
            </div>
            <div v-if="expiring.length > 0" class="space-y-2">
                <div class="text-sm font-medium">Expires</div>
                <div class="flex flex-wrap gap-2">
                    <div v-for="(credit, index) in expiring" :key="index" class="rounded-md border px-3 py-2 text-sm">
                        <span class="font-medium tabular-nums">{{ formatCurrency(credit.amount_pence) }}</span>
                        <span class="text-muted-foreground"> · {{ credit.voucher_code ?? credit.source_label }} · {{ formatDay(credit.expires_at) }}</span>
                    </div>
                </div>
            </div>
            <p v-if="history.length === 0" class="text-sm text-muted-foreground">No gift credit yet.</p>
            <Table v-else>
                <TableHeader><TableRow><TableHead>When</TableHead><TableHead>What</TableHead><TableHead class="text-right">Amount</TableHead><TableHead class="text-right">Balance after</TableHead><TableHead>Who</TableHead><TableHead>Reason / detail</TableHead></TableRow></TableHeader>
                <TableBody>
                    <TableRow v-for="entry in history" :key="entry.id">
                        <TableCell class="text-sm">{{ formatDate(entry.created_at) }}</TableCell>
                        <TableCell>{{ entry.label }}</TableCell>
                        <TableCell class="text-right tabular-nums">{{ entry.direction < 0 ? '−' : entry.direction > 0 ? '+' : '' }}{{ formatCurrency(entry.amount_pence) }}</TableCell>
                        <TableCell class="text-right tabular-nums">{{ formatCurrency(entry.available_after_pence) }}</TableCell>
                        <TableCell class="text-sm">{{ entry.actor }}</TableCell>
                        <TableCell class="text-sm">
                            {{ entry.reason ?? '—' }}<template v-if="entry.voucher_code"> · {{ entry.voucher_code }}</template><template v-if="entry.order_id"> · booking #{{ entry.order_id }}</template>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </CardContent>

        <Sheet v-model:open="addOpen">
            <SheetContent side="right" class="flex flex-col gap-4 overflow-y-auto sm:max-w-md">
                <SheetHeader>
                    <SheetTitle>Add gift credit</SheetTitle>
                    <SheetDescription>Owners only. The credit expires 12 months from today, stacks with the learner's balance and is spent like voucher credit.</SheetDescription>
                </SheetHeader>
                <div class="space-y-4 px-4">
                    <div class="space-y-2">
                        <Label for="credit_amount">Amount (£)</Label>
                        <Input id="credit_amount" v-model="amount" type="number" min="0.01" step="0.01" />
                        <p v-if="errors.amount_pence" class="text-sm text-destructive">{{ errors.amount_pence }}</p>
                    </div>
                    <div class="space-y-2">
                        <Label for="credit_reason">Reason</Label>
                        <Textarea id="credit_reason" v-model="reason" rows="3" />
                        <p v-if="errors.reason" class="text-sm text-destructive">{{ errors.reason }}</p>
                    </div>
                </div>
                <SheetFooter>
                    <Button variant="outline" @click="addOpen = false">Cancel</Button>
                    <Button :disabled="saving" @click="addCredit">Add credit</Button>
                </SheetFooter>
            </SheetContent>
        </Sheet>
    </Card>
</template>

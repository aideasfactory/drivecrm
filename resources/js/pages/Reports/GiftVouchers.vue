<script setup lang="ts">
import { computed, ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { Download } from 'lucide-vue-next'
import { giftVouchers, index as reportsIndex } from '@/routes/reports'
import { exportMethod as exportGiftVouchers } from '@/routes/reports/gift-vouchers'
import { show as adminShow } from '@/routes/gift-vouchers/admin'

interface Totals {
    sold_count: number
    sold_pence: number
    refunded_pence: number
    claimed_pence: number
    spent_pence: number
    restored_pence: number
    manual_added_pence: number
    expired_pence: number
    outstanding_unclaimed_pence: number
    outstanding_balances_pence: number
    outstanding_total_pence: number
}

interface Row {
    id: number
    code: string
    purchased_at: string | null
    amount_pence: number
    remaining_pence: number
    refunded_pence: number
    expired_pence: number
    expires_at: string | null
    status_label: string
    buyer_name: string | null
    recipient_name: string | null
    learner_name: string | null
    stripe_reference: string | null
}

const props = defineProps<{
    report: { from: string; to: string; totals: Totals; rows: Row[]; generated_at: string }
    filters: { from: string; to: string }
}>()

const from = ref(props.filters.from)
const to = ref(props.filters.to)

const exportUrl = computed(() => exportGiftVouchers.url({ query: { from: props.filters.from, to: props.filters.to } }))

function apply(): void {
    router.get(giftVouchers.url(), { from: from.value, to: to.value }, { preserveScroll: true, preserveState: true })
}

const formatCurrency = (pence: number): string =>
    new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(pence / 100)

const formatDate = (date: string | null): string =>
    date ? new Date(date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—'

const periodCards = computed(() => [
    { label: 'Value sold (card and Klarna)', value: props.report.totals.sold_pence, note: `${props.report.totals.sold_count} vouchers` },
    { label: 'Refunded', value: props.report.totals.refunded_pence },
    { label: 'Value claimed', value: props.report.totals.claimed_pence },
    { label: 'Value spent', value: props.report.totals.spent_pence },
    { label: 'Restored after cancellations', value: props.report.totals.restored_pence },
    { label: 'Credit added by hand', value: props.report.totals.manual_added_pence },
    { label: 'Expired unused', value: props.report.totals.expired_pence },
])
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Reports', href: reportsIndex().url }, { title: 'Gift Vouchers' }]">
        <Head title="Gift Vouchers report" />
        <div class="flex flex-col gap-6 p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Gift Vouchers</h1>
                    <p class="text-sm text-muted-foreground">
                        Sales and credit movements for the dates chosen. Outstanding credit is money owed to learners, not earned revenue.
                    </p>
                </div>
                <Button as="a" :href="exportUrl" variant="outline"><Download class="h-4 w-4" /> Download CSV</Button>
            </div>

            <Card>
                <CardContent class="flex flex-wrap items-end gap-4 pt-6">
                    <div class="space-y-2"><Label for="from">From</Label><Input id="from" v-model="from" type="date" /></div>
                    <div class="space-y-2"><Label for="to">To</Label><Input id="to" v-model="to" type="date" /></div>
                    <Button @click="apply">Show</Button>
                </CardContent>
            </Card>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <Card v-for="card in periodCards" :key="card.label">
                    <CardContent class="pt-6">
                        <div class="text-sm text-muted-foreground">{{ card.label }}</div>
                        <div class="text-2xl font-semibold tabular-nums">{{ formatCurrency(card.value) }}</div>
                        <div v-if="card.note" class="text-xs text-muted-foreground">{{ card.note }}</div>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader><CardTitle>Owed to learners now (liability, not revenue)</CardTitle></CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-3">
                    <div><div class="text-sm text-muted-foreground">Unclaimed vouchers</div><div class="text-xl font-semibold tabular-nums">{{ formatCurrency(report.totals.outstanding_unclaimed_pence) }}</div></div>
                    <div><div class="text-sm text-muted-foreground">Learner credit balances</div><div class="text-xl font-semibold tabular-nums">{{ formatCurrency(report.totals.outstanding_balances_pence) }}</div></div>
                    <div><div class="text-sm text-muted-foreground">Total owed</div><div class="text-xl font-semibold tabular-nums">{{ formatCurrency(report.totals.outstanding_total_pence) }}</div></div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Vouchers sold</CardTitle></CardHeader>
                <CardContent>
                    <p v-if="report.rows.length === 0" class="py-6 text-center text-sm text-muted-foreground">No vouchers sold in this period.</p>
                    <Table v-else>
                        <TableHeader><TableRow><TableHead>Purchased</TableHead><TableHead>Code</TableHead><TableHead class="text-right">Value</TableHead><TableHead class="text-right">Remaining</TableHead><TableHead>Expires</TableHead><TableHead>Buyer</TableHead><TableHead>Recipient</TableHead><TableHead>Learner</TableHead><TableHead>Status</TableHead></TableRow></TableHeader>
                        <TableBody>
                            <TableRow v-for="row in report.rows" :key="row.id">
                                <TableCell class="text-sm">{{ formatDate(row.purchased_at) }}</TableCell>
                                <TableCell><Link :href="adminShow.url(row.id)" class="font-mono font-semibold underline">{{ row.code }}</Link></TableCell>
                                <TableCell class="text-right tabular-nums">{{ formatCurrency(row.amount_pence) }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ formatCurrency(row.remaining_pence) }}</TableCell>
                                <TableCell class="text-sm">{{ row.expires_at ? formatDate(row.expires_at) : '—' }}</TableCell>
                                <TableCell class="text-sm">{{ row.buyer_name }}</TableCell>
                                <TableCell class="text-sm">{{ row.recipient_name ?? '—' }}</TableCell>
                                <TableCell class="text-sm">{{ row.learner_name ?? '—' }}</TableCell>
                                <TableCell><Badge variant="outline">{{ row.status_label }}</Badge></TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

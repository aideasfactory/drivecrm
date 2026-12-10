<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { BarChart3, Gift, Search } from 'lucide-vue-next'
import { index as giftVouchersIndex } from '@/routes/gift-vouchers'
import { show as adminShow } from '@/routes/gift-vouchers/admin'
import { giftVouchers as giftVouchersReport } from '@/routes/reports'

interface VoucherRow {
    id: number
    code: string
    amount_pence: number
    remaining_pence: number
    status: 'unclaimed' | 'claimed' | 'spent' | 'cancelled' | 'expired'
    status_label: string
    buyer_name: string | null
    buyer_email: string | null
    recipient_name: string | null
    recipient_email: string | null
    purchased_at: string | null
    expires_at: string | null
    stripe_reference: string | null
    learner: { id: number; name: string; email: string | null } | null
}

interface Paginated<T> {
    data: T[]
    current_page: number
    last_page: number
    total: number
    prev_page_url: string | null
    next_page_url: string | null
}

const props = defineProps<{
    vouchers: Paginated<VoucherRow>
    filters: { search: string | null; status: string | null }
    statuses: { value: string; label: string }[]
}>()

const search = ref(props.filters.search ?? '')

function applyFilters(status: string | null = props.filters.status): void {
    const query: Record<string, string> = {}
    if (search.value.trim()) query.search = search.value.trim()
    if (status) query.status = status
    router.get(giftVouchersIndex.url({ query }), {}, { preserveScroll: true, preserveState: true })
}

const formatCurrency = (pence: number): string =>
    new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(pence / 100)

const formatDate = (date: string | null): string =>
    date ? new Date(date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—'

const statusVariant = (status: VoucherRow['status']): 'default' | 'secondary' | 'outline' | 'destructive' =>
    status === 'unclaimed' ? 'default' : status === 'claimed' ? 'secondary' : status === 'cancelled' ? 'destructive' : 'outline'
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Gift Vouchers', href: giftVouchersIndex().url }]">
        <Head title="Gift Vouchers" />
        <div class="flex flex-col gap-6 p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h1 class="flex items-center gap-2 text-2xl font-bold tracking-tight"><Gift class="h-6 w-6" /> Gift Vouchers</h1>
                    <p class="text-sm text-muted-foreground">Every paid voucher, its code, who bought it, who claimed it and what is left.</p>
                </div>
                <Button as-child variant="outline">
                    <Link :href="giftVouchersReport().url"><BarChart3 class="h-4 w-4" /> Report</Link>
                </Button>
            </div>

            <Card>
                <CardContent class="flex flex-col gap-4 pt-6 sm:flex-row sm:items-center">
                    <form class="relative flex-1" @submit.prevent="applyFilters()">
                        <Search class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                        <Input v-model="search" class="pl-9" placeholder="Search code, buyer, recipient, email, learner or Stripe reference" />
                    </form>
                    <div class="flex flex-wrap gap-2">
                        <Button size="sm" :variant="filters.status === null ? 'default' : 'outline'" @click="applyFilters(null)">All</Button>
                        <Button
                            v-for="status in statuses"
                            :key="status.value"
                            size="sm"
                            :variant="filters.status === status.value ? 'default' : 'outline'"
                            @click="applyFilters(status.value)"
                        >
                            {{ status.label }}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="pt-6">
                    <p v-if="vouchers.data.length === 0" class="py-8 text-center text-sm text-muted-foreground">No vouchers found.</p>
                    <Table v-else>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Code</TableHead>
                                <TableHead class="text-right">Value</TableHead>
                                <TableHead class="text-right">Remaining</TableHead>
                                <TableHead>Buyer</TableHead>
                                <TableHead>Recipient</TableHead>
                                <TableHead>Learner</TableHead>
                                <TableHead>Purchased</TableHead>
                                <TableHead>Expires</TableHead>
                                <TableHead>Stripe</TableHead>
                                <TableHead>Status</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="voucher in vouchers.data" :key="voucher.id" class="cursor-pointer" @click="router.visit(adminShow.url(voucher.id))">
                                <TableCell class="font-mono font-semibold">{{ voucher.code }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ formatCurrency(voucher.amount_pence) }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ formatCurrency(voucher.remaining_pence) }}</TableCell>
                                <TableCell class="text-sm">
                                    {{ voucher.buyer_name }}
                                    <div class="text-xs text-muted-foreground">{{ voucher.buyer_email }}</div>
                                </TableCell>
                                <TableCell class="text-sm">
                                    <template v-if="voucher.recipient_name">
                                        {{ voucher.recipient_name }}
                                        <div class="text-xs text-muted-foreground">{{ voucher.recipient_email }}</div>
                                    </template>
                                    <span v-else class="text-muted-foreground">—</span>
                                </TableCell>
                                <TableCell class="text-sm">{{ voucher.learner?.name ?? '—' }}</TableCell>
                                <TableCell class="text-sm">{{ formatDate(voucher.purchased_at) }}</TableCell>
                                <TableCell class="text-sm">{{ voucher.expires_at ? formatDate(voucher.expires_at) : '—' }}</TableCell>
                                <TableCell class="max-w-[10rem] truncate font-mono text-xs">{{ voucher.stripe_reference ?? '—' }}</TableCell>
                                <TableCell><Badge :variant="statusVariant(voucher.status)">{{ voucher.status_label }}</Badge></TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>

                    <div v-if="vouchers.last_page > 1" class="mt-4 flex items-center justify-between text-sm">
                        <span class="text-muted-foreground">Page {{ vouchers.current_page }} of {{ vouchers.last_page }} ({{ vouchers.total }} vouchers)</span>
                        <div class="flex gap-2">
                            <Button size="sm" variant="outline" :disabled="!vouchers.prev_page_url" @click="vouchers.prev_page_url && router.visit(vouchers.prev_page_url)">Previous</Button>
                            <Button size="sm" variant="outline" :disabled="!vouchers.next_page_url" @click="vouchers.next_page_url && router.visit(vouchers.next_page_url)">Next</Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

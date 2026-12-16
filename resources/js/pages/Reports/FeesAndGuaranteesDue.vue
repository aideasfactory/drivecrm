<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { CheckCircle2, Download, PoundSterling, X } from 'lucide-vue-next';
import { feesAndGuaranteesDue, index as reportsIndex } from '@/routes/reports';
import { exportMethod as exportFeesAndGuaranteesDue } from '@/routes/reports/fees-and-guarantees-due';

interface FeesAndGuaranteesDueRow {
    row_key: string;
    source_type: string;
    order_id: number;
    lesson_id: number | null;
    lesson_payment_id: number | null;
    student_id: number | null;
    instructor_id: number | null;
    learner_name: string;
    learner_email: string | null;
    instructor_name: string | null;
    package_name: string;
    payment_mode: 'weekly' | 'upfront';
    payment_mode_label: string;
    booking_status: 'active' | 'pending';
    booking_status_label: string;
    due_date: string | null;
    lesson_date: string | null;
    booking_fee_pence: number;
    digital_fee_pence: number;
    test_pass_guarantee_pence: number;
    fees_and_guarantee_pence: number;
    lesson_pence: number;
    total_pence: number;
}

interface Totals {
    items_count: number;
    items_with_fees_or_guarantee_count: number;
    guarantees_due_count: number;
    booking_fee_due_pence: number;
    digital_fee_due_pence: number;
    test_pass_guarantee_due_pence: number;
    fees_and_guarantee_due_pence: number;
    lesson_payments_due_pence: number;
    combined_total_due_pence: number;
}

interface Filters {
    due_from: string | null;
    due_to: string | null;
    payment_mode: 'weekly' | 'upfront' | null;
    booking_status: 'active' | 'pending' | null;
}

interface Props {
    report: {
        rows: FeesAndGuaranteesDueRow[];
        totals: Totals;
        generated_at: string;
    };
    filters: Filters;
}

const props = defineProps<Props>();

const bookingStatusOptions: { value: Filters['booking_status']; label: string }[] = [
    { value: null, label: 'All' },
    { value: 'active', label: 'Active bookings' },
    { value: 'pending', label: 'Awaiting first payment' },
];

const paymentModeOptions: { value: Filters['payment_mode']; label: string }[] = [
    { value: null, label: 'All' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'upfront', label: 'Pay in full' },
];

const dueFrom = ref(props.filters.due_from ?? '');
const dueTo = ref(props.filters.due_to ?? '');

const activeFilterParams = (changes: Partial<Filters> = {}): Record<string, string> => {
    const merged: Filters = {
        due_from: dueFrom.value || null,
        due_to: dueTo.value || null,
        payment_mode: props.filters.payment_mode,
        booking_status: props.filters.booking_status,
        ...changes,
    };

    return Object.fromEntries(Object.entries(merged).filter(([, value]) => value !== null && value !== '')) as Record<string, string>;
};

const applyFilters = (changes: Partial<Filters> = {}): void => {
    router.get(feesAndGuaranteesDue.url(), activeFilterParams(changes), { preserveScroll: true, preserveState: true });
};

const clearDates = (): void => {
    dueFrom.value = '';
    dueTo.value = '';
    applyFilters();
};

const hasDateFilter = computed(() => dueFrom.value !== '' || dueTo.value !== '');

const exportUrl = computed(() => exportFeesAndGuaranteesDue.url({ query: activeFilterParams() }));

const formatCurrency = (pence: number): string =>
    new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(pence / 100);

const formatDate = (date: string | null): string =>
    date ? new Date(date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Reports', href: reportsIndex().url }, { title: 'Fees & Test Pass Guarantees Due' }]">
        <Head title="Fees & Test Pass Guarantees Due" />
        <div class="flex flex-col gap-6 p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Fees &amp; Test Pass Guarantees Due</h1>
                    <p class="text-sm text-muted-foreground">
                        Unpaid booking fees, digital fees and Pass Your Test Guarantees owed to DRIVE, with lesson payments kept separate.
                    </p>
                </div>
                <Button v-if="report.rows.length > 0" as="a" :href="exportUrl" variant="outline">
                    <Download class="h-4 w-4" />
                    Download CSV
                </Button>
            </div>

            <Card>
                <CardContent class="flex flex-wrap items-end gap-6 pt-6">
                    <div class="flex flex-col gap-1.5">
                        <Label class="text-xs text-muted-foreground">Booking status</Label>
                        <div class="flex items-center gap-1 rounded-lg border p-1">
                            <Button
                                v-for="option in bookingStatusOptions"
                                :key="option.value ?? 'all'"
                                size="sm"
                                :variant="filters.booking_status === option.value ? 'default' : 'ghost'"
                                @click="applyFilters({ booking_status: option.value })"
                            >
                                {{ option.label }}
                            </Button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label class="text-xs text-muted-foreground">Payment mode</Label>
                        <div class="flex items-center gap-1 rounded-lg border p-1">
                            <Button
                                v-for="option in paymentModeOptions"
                                :key="option.value ?? 'all'"
                                size="sm"
                                :variant="filters.payment_mode === option.value ? 'default' : 'ghost'"
                                @click="applyFilters({ payment_mode: option.value })"
                            >
                                {{ option.label }}
                            </Button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <div class="flex flex-col gap-1.5">
                            <Label for="due_from" class="text-xs text-muted-foreground">Due from</Label>
                            <Input id="due_from" v-model="dueFrom" type="date" class="w-40" @change="applyFilters()" />
                        </div>
                        <div class="flex flex-col gap-1.5">
                            <Label for="due_to" class="text-xs text-muted-foreground">Due to</Label>
                            <Input id="due_to" v-model="dueTo" type="date" class="w-40" @change="applyFilters()" />
                        </div>
                        <Button v-if="hasDateFilter" size="sm" variant="ghost" @click="clearDates">
                            <X class="h-4 w-4" />
                            Clear dates
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Fees &amp; Test Pass Guarantees Due (DRIVE)</CardTitle>
                    <CardDescription>
                        Platform fees and guarantees owed across {{ report.totals.items_with_fees_or_guarantee_count }} due
                        {{ report.totals.items_with_fees_or_guarantee_count === 1 ? 'item' : 'items' }} (excludes lesson payments).
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-lg border p-4">
                        <div class="text-sm text-muted-foreground">Booking fees due</div>
                        <div class="mt-1 text-2xl font-semibold tabular-nums">{{ formatCurrency(report.totals.booking_fee_due_pence) }}</div>
                    </div>
                    <div class="rounded-lg border p-4">
                        <div class="text-sm text-muted-foreground">Digital fees due</div>
                        <div class="mt-1 text-2xl font-semibold tabular-nums">{{ formatCurrency(report.totals.digital_fee_due_pence) }}</div>
                    </div>
                    <div class="rounded-lg border p-4">
                        <div class="text-sm text-muted-foreground">Test Pass Guarantees due</div>
                        <div class="mt-1 text-2xl font-semibold tabular-nums">
                            {{ formatCurrency(report.totals.test_pass_guarantee_due_pence) }}
                        </div>
                        <div class="mt-0.5 text-xs text-muted-foreground">
                            {{ report.totals.guarantees_due_count }} {{ report.totals.guarantees_due_count === 1 ? 'guarantee' : 'guarantees' }}
                        </div>
                    </div>
                    <div class="rounded-lg border border-primary/30 bg-primary/5 p-4">
                        <div class="text-sm font-medium text-muted-foreground">Total Fees &amp; Guarantees due</div>
                        <div class="mt-1 text-2xl font-bold tabular-nums">{{ formatCurrency(report.totals.fees_and_guarantee_due_pence) }}</div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Lesson Payments Due (Separate)</CardTitle>
                    <CardDescription>
                        Lesson fees owed for instructor payouts — kept separate from DRIVE fees and Test Pass Guarantees above.
                    </CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4 sm:grid-cols-2">
                    <div class="rounded-lg border p-4">
                        <div class="text-sm text-muted-foreground">Lesson payments due</div>
                        <div class="mt-1 text-2xl font-semibold tabular-nums">{{ formatCurrency(report.totals.lesson_payments_due_pence) }}</div>
                        <div class="mt-0.5 text-xs text-muted-foreground">
                            Across {{ report.totals.items_count }} due {{ report.totals.items_count === 1 ? 'item' : 'items' }}
                        </div>
                    </div>
                    <div class="rounded-lg border bg-muted/30 p-4">
                        <div class="text-sm text-muted-foreground">Combined total due (Fees &amp; Guarantees + Lessons)</div>
                        <div class="mt-1 text-2xl font-semibold tabular-nums">{{ formatCurrency(report.totals.combined_total_due_pence) }}</div>
                        <div class="mt-0.5 text-xs text-muted-foreground">Matches total unpaid invoice / checkout amounts</div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <PoundSterling class="h-5 w-5" />
                        Due breakdown ({{ report.rows.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div v-if="report.rows.length > 0" class="overflow-x-auto">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Due Date</TableHead>
                                    <TableHead>Learner</TableHead>
                                    <TableHead>Instructor</TableHead>
                                    <TableHead>Booking</TableHead>
                                    <TableHead class="text-right">Booking Fee</TableHead>
                                    <TableHead class="text-right">Digital Fee</TableHead>
                                    <TableHead class="text-right">Test Pass Guarantee</TableHead>
                                    <TableHead class="text-right">Fees &amp; Guarantee</TableHead>
                                    <TableHead class="border-l bg-muted/30 text-right">Lesson Payment</TableHead>
                                    <TableHead class="text-right">Total Due</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                <TableRow v-for="row in report.rows" :key="row.row_key">
                                    <TableCell class="whitespace-nowrap text-sm">
                                        <div>{{ formatDate(row.due_date) }}</div>
                                        <div v-if="row.lesson_date && row.lesson_date !== row.due_date" class="text-xs text-muted-foreground">
                                            Lesson: {{ formatDate(row.lesson_date) }}
                                        </div>
                                    </TableCell>
                                    <TableCell class="font-medium">
                                        <Link
                                            v-if="row.student_id && row.instructor_id"
                                            :href="`/instructors/${row.instructor_id}?tab=student&student=${row.student_id}&subtab=payments`"
                                            class="hover:text-primary hover:underline"
                                        >
                                            {{ row.learner_name }}
                                        </Link>
                                        <span v-else>{{ row.learner_name }}</span>
                                    </TableCell>
                                    <TableCell class="text-sm">{{ row.instructor_name ?? '—' }}</TableCell>
                                    <TableCell class="text-sm">
                                        <div class="font-medium">#{{ row.order_id }} — {{ row.package_name }}</div>
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <Badge variant="outline">{{ row.payment_mode_label }}</Badge>
                                            <Badge :variant="row.booking_status === 'pending' ? 'secondary' : 'outline'">
                                                {{ row.booking_status_label }}
                                            </Badge>
                                        </div>
                                    </TableCell>
                                    <TableCell class="text-right tabular-nums">{{ formatCurrency(row.booking_fee_pence) }}</TableCell>
                                    <TableCell class="text-right tabular-nums">{{ formatCurrency(row.digital_fee_pence) }}</TableCell>
                                    <TableCell class="text-right tabular-nums">{{ formatCurrency(row.test_pass_guarantee_pence) }}</TableCell>
                                    <TableCell class="text-right font-semibold tabular-nums">
                                        {{ formatCurrency(row.fees_and_guarantee_pence) }}
                                    </TableCell>
                                    <TableCell class="border-l bg-muted/30 text-right tabular-nums">
                                        {{ formatCurrency(row.lesson_pence) }}
                                    </TableCell>
                                    <TableCell class="text-right font-medium tabular-nums">{{ formatCurrency(row.total_pence) }}</TableCell>
                                </TableRow>
                            </TableBody>
                        </Table>
                    </div>
                    <div v-else class="flex flex-col items-center justify-center py-12 text-center">
                        <CheckCircle2 class="h-12 w-12 text-muted-foreground/50" />
                        <p class="mt-4 text-lg font-medium text-muted-foreground">No due fees or guarantees</p>
                        <p class="mt-1 text-sm text-muted-foreground/70">
                            There are no unpaid fees, Test Pass Guarantees or lesson payments matching the selected filters.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

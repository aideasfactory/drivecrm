<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { BarChart3, Calendar, Loader2, PoundSterling } from 'lucide-vue-next';

export type DateRangePreset = 'today' | 'last_7_days' | 'this_month' | 'last_month' | 'custom';

export interface DateRangeFilter {
    preset: DateRangePreset;
    date_from: string;
    date_to: string;
}

export interface SplitInt {
    total: number;
    new: number;
    rebooked: number;
}

export interface NullableSplitInt {
    total: number;
    new: number | null;
    rebooked: number | null;
}

export interface CountWithPercentage {
    count: number;
    percentage: number;
}

export interface SplitCountWithPercentage {
    total: CountWithPercentage;
    new: CountWithPercentage;
    rebooked: CountWithPercentage;
}

export interface DateRangeMetrics {
    volume: {
        totalLeads: NullableSplitInt;
        totalBookings: SplitInt;
        blockBookings: SplitCountWithPercentage;
        singleLessons: SplitCountWithPercentage;
        passGuaranteeUptake: SplitCountWithPercentage;
    };
    revenue: {
        blockBookingRevenue: SplitInt;
        singleLessonRevenue: SplitInt;
        passGuaranteeRevenue: SplitInt;
        bookingFeeRevenue: SplitInt;
        digitalFeeRevenue: SplitInt;
        totalRevenue: SplitInt;
    };
}

const props = defineProps<{
    dateRange: DateRangeFilter;
    rangeMetrics: DateRangeMetrics;
}>();

const presets: { value: Exclude<DateRangePreset, 'custom'>; label: string }[] = [
    { value: 'today', label: 'Today' },
    { value: 'last_7_days', label: 'Last 7 days' },
    { value: 'this_month', label: 'This month' },
    { value: 'last_month', label: 'Last month' },
];

const customFrom = ref<string>(props.dateRange.date_from);
const customTo = ref<string>(props.dateRange.date_to);
const validationError = ref<string | null>(null);
const isLoading = ref(false);

watch(
    () => [props.dateRange.date_from, props.dateRange.date_to],
    ([from, to]) => {
        customFrom.value = from;
        customTo.value = to;
        validationError.value = null;
    },
);

const navigateWithParams = (params: Record<string, string>): void => {
    validationError.value = null;
    router.get(dashboard().url, params, {
        only: ['rangeMetrics', 'dateRange'],
        preserveScroll: true,
        preserveState: true,
        replace: true,
        onStart: () => {
            isLoading.value = true;
        },
        onFinish: () => {
            isLoading.value = false;
        },
    });
};

const selectPreset = (preset: Exclude<DateRangePreset, 'custom'>): void => {
    navigateWithParams({ preset });
};

const applyCustomRange = (): void => {
    if (!customFrom.value || !customTo.value) {
        validationError.value = 'Please choose both a start and end date.';
        return;
    }

    if (customTo.value < customFrom.value) {
        validationError.value = 'The end date must be on or after the start date.';
        return;
    }

    navigateWithParams({
        preset: 'custom',
        date_from: customFrom.value,
        date_to: customTo.value,
    });
};

const formatDateLabel = (isoDate: string): string => {
    if (!isoDate) return '';
    const [year, month, day] = isoDate.split('-').map(Number);
    if (!year || !month || !day) return isoDate;
    return new Date(Date.UTC(year, month - 1, day)).toLocaleDateString('en-GB', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        timeZone: 'UTC',
    });
};

const activeRangeSummary = computed(() => {
    const fromLabel = formatDateLabel(props.dateRange.date_from);
    const toLabel = formatDateLabel(props.dateRange.date_to);
    return fromLabel === toLabel ? fromLabel : `${fromLabel} – ${toLabel}`;
});

const formatNumber = (value: number): string => new Intl.NumberFormat('en-GB').format(value || 0);

const formatPercent = (value: number): string => `${(value || 0).toFixed(1)}%`;

const formatCurrency = (pence: number): string =>
    new Intl.NumberFormat('en-GB', {
        style: 'currency',
        currency: 'GBP',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format((pence || 0) / 100);

const revenueRows = computed(() => [
    { key: 'blockBookingRevenue', label: 'Block Booking Revenue', values: props.rangeMetrics.revenue.blockBookingRevenue },
    { key: 'singleLessonRevenue', label: 'Single Lesson Revenue', values: props.rangeMetrics.revenue.singleLessonRevenue },
    { key: 'passGuaranteeRevenue', label: 'Pass Guarantee Revenue', values: props.rangeMetrics.revenue.passGuaranteeRevenue },
    { key: 'bookingFeeRevenue', label: 'Booking Fee Revenue', values: props.rangeMetrics.revenue.bookingFeeRevenue },
    { key: 'digitalFeeRevenue', label: 'Digital Fee Revenue', values: props.rangeMetrics.revenue.digitalFeeRevenue },
]);
</script>

<template>
    <section class="flex flex-col gap-4">
        <!-- Date range filter bar -->
        <Card>
            <CardHeader class="pb-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <CardTitle class="flex items-center gap-2 text-lg">
                            <Calendar class="h-5 w-5" />
                            Key Metrics by Date Range
                        </CardTitle>
                        <CardDescription>
                            Showing {{ activeRangeSummary }} — split by Total, New (first paid booking) and Rebooked.
                        </CardDescription>
                    </div>
                    <div
                        v-if="isLoading"
                        class="flex items-center gap-1.5 text-xs text-muted-foreground"
                    >
                        <Loader2 class="h-3.5 w-3.5 animate-spin" />
                        Updating…
                    </div>
                </div>
            </CardHeader>
            <CardContent class="flex flex-wrap items-end gap-4">
                <div class="flex flex-col gap-1.5">
                    <Label class="text-xs text-muted-foreground">Presets</Label>
                    <div class="flex flex-wrap items-center gap-1 rounded-lg border p-1">
                        <Button
                            v-for="preset in presets"
                            :key="preset.value"
                            size="sm"
                            :variant="dateRange.preset === preset.value ? 'default' : 'ghost'"
                            :disabled="isLoading"
                            @click="selectPreset(preset.value)"
                        >
                            {{ preset.label }}
                        </Button>
                    </div>
                </div>

                <form
                    class="flex flex-wrap items-end gap-2"
                    @submit.prevent="applyCustomRange"
                >
                    <div class="flex flex-col gap-1.5">
                        <Label for="dashboard-date-from" class="text-xs text-muted-foreground">
                            From
                        </Label>
                        <Input
                            id="dashboard-date-from"
                            v-model="customFrom"
                            type="date"
                            class="h-9 w-40"
                            :disabled="isLoading"
                        />
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <Label for="dashboard-date-to" class="text-xs text-muted-foreground">
                            To
                        </Label>
                        <Input
                            id="dashboard-date-to"
                            v-model="customTo"
                            type="date"
                            class="h-9 w-40"
                            :disabled="isLoading"
                        />
                    </div>
                    <Button
                        type="submit"
                        size="sm"
                        :variant="dateRange.preset === 'custom' ? 'default' : 'outline'"
                        class="h-9"
                        :disabled="isLoading"
                    >
                        Apply range
                    </Button>
                </form>

                <p v-if="validationError" class="w-full text-xs text-destructive">
                    {{ validationError }}
                </p>
            </CardContent>
        </Card>

        <!-- Volume & Revenue tables -->
        <div
            class="grid gap-4 xl:grid-cols-2 transition-opacity"
            :class="{ 'opacity-60': isLoading }"
        >
            <!-- Volume Metrics -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <BarChart3 class="h-5 w-5" />
                        Volume Metrics
                    </CardTitle>
                    <CardDescription>
                        Enquiries created and completed paid checkouts in the period
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Metric</TableHead>
                                <TableHead class="text-right">Total</TableHead>
                                <TableHead class="text-right">New</TableHead>
                                <TableHead class="text-right">Rebooked</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow>
                                <TableCell class="font-medium">Total Leads</TableCell>
                                <TableCell class="text-right font-semibold tabular-nums">
                                    {{ formatNumber(rangeMetrics.volume.totalLeads.total) }}
                                </TableCell>
                                <TableCell class="text-right text-muted-foreground">—</TableCell>
                                <TableCell class="text-right text-muted-foreground">—</TableCell>
                            </TableRow>

                            <TableRow>
                                <TableCell class="font-medium">Total Bookings</TableCell>
                                <TableCell class="text-right font-semibold tabular-nums">
                                    {{ formatNumber(rangeMetrics.volume.totalBookings.total) }}
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    {{ formatNumber(rangeMetrics.volume.totalBookings.new) }}
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    {{ formatNumber(rangeMetrics.volume.totalBookings.rebooked) }}
                                </TableCell>
                            </TableRow>

                            <TableRow>
                                <TableCell class="font-medium">
                                    <div>Block Bookings</div>
                                    <div class="text-xs font-normal text-muted-foreground">
                                        Packages bought (% of Total Bookings)
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div class="font-semibold">
                                        {{ formatNumber(rangeMetrics.volume.blockBookings.total.count) }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatPercent(rangeMetrics.volume.blockBookings.total.percentage) }}
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div>{{ formatNumber(rangeMetrics.volume.blockBookings.new.count) }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatPercent(rangeMetrics.volume.blockBookings.new.percentage) }}
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div>{{ formatNumber(rangeMetrics.volume.blockBookings.rebooked.count) }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatPercent(rangeMetrics.volume.blockBookings.rebooked.percentage) }}
                                    </div>
                                </TableCell>
                            </TableRow>

                            <TableRow>
                                <TableCell class="font-medium">
                                    <div>Single Lessons</div>
                                    <div class="text-xs font-normal text-muted-foreground">
                                        Single-lesson bookings (% of Total Bookings)
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div class="font-semibold">
                                        {{ formatNumber(rangeMetrics.volume.singleLessons.total.count) }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatPercent(rangeMetrics.volume.singleLessons.total.percentage) }}
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div>{{ formatNumber(rangeMetrics.volume.singleLessons.new.count) }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatPercent(rangeMetrics.volume.singleLessons.new.percentage) }}
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div>{{ formatNumber(rangeMetrics.volume.singleLessons.rebooked.count) }}</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatPercent(rangeMetrics.volume.singleLessons.rebooked.percentage) }}
                                    </div>
                                </TableCell>
                            </TableRow>

                            <TableRow>
                                <TableCell class="font-medium">
                                    <div>Pass Guarantee Uptake</div>
                                    <div class="text-xs font-normal text-muted-foreground">
                                        % of bookings with Test Pass Guarantee
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div class="font-semibold">
                                        {{ formatPercent(rangeMetrics.volume.passGuaranteeUptake.total.percentage) }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatNumber(rangeMetrics.volume.passGuaranteeUptake.total.count) }} bookings
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div>
                                        {{ formatPercent(rangeMetrics.volume.passGuaranteeUptake.new.percentage) }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatNumber(rangeMetrics.volume.passGuaranteeUptake.new.count) }} bookings
                                    </div>
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    <div>
                                        {{ formatPercent(rangeMetrics.volume.passGuaranteeUptake.rebooked.percentage) }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ formatNumber(rangeMetrics.volume.passGuaranteeUptake.rebooked.count) }} bookings
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <p class="mt-3 text-xs text-muted-foreground">
                        Total Leads are pre-booking enquiries and are not linked to pupil booking history, so New / Rebooked split is not applicable.
                    </p>
                </CardContent>
            </Card>

            <!-- Revenue Metrics -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <PoundSterling class="h-5 w-5" />
                        Revenue Metrics
                    </CardTitle>
                    <CardDescription>
                        Paid card amounts received in the period (refunds not deducted)
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Metric</TableHead>
                                <TableHead class="text-right">Total</TableHead>
                                <TableHead class="text-right">New</TableHead>
                                <TableHead class="text-right">Rebooked</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="row in revenueRows" :key="row.key">
                                <TableCell class="font-medium">{{ row.label }}</TableCell>
                                <TableCell class="text-right font-semibold tabular-nums">
                                    {{ formatCurrency(row.values.total) }}
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    {{ formatCurrency(row.values.new) }}
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    {{ formatCurrency(row.values.rebooked) }}
                                </TableCell>
                            </TableRow>
                            <TableRow class="border-t bg-muted/50">
                                <TableCell class="font-semibold">Total Revenue</TableCell>
                                <TableCell class="text-right font-bold tabular-nums">
                                    {{ formatCurrency(rangeMetrics.revenue.totalRevenue.total) }}
                                </TableCell>
                                <TableCell class="text-right font-semibold tabular-nums">
                                    {{ formatCurrency(rangeMetrics.revenue.totalRevenue.new) }}
                                </TableCell>
                                <TableCell class="text-right font-semibold tabular-nums">
                                    {{ formatCurrency(rangeMetrics.revenue.totalRevenue.rebooked) }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <p class="mt-3 text-xs text-muted-foreground">
                        Derived from stored CRM payment records (no live Stripe calls). Weekly instalments are counted in the period each instalment was paid.
                    </p>
                </CardContent>
            </Card>
        </div>
    </section>
</template>

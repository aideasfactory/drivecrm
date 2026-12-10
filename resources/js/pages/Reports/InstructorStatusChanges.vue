<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Download, History, X } from 'lucide-vue-next';
import {
    index as reportsIndex,
    instructorStatusChanges,
    exportInstructorStatusChanges,
} from '@/actions/App/Http/Controllers/ReportController';

interface StatusChangeRow {
    id: number;
    instructor_id: number;
    instructor_name: string;
    postcode: string | null;
    operating_area: string;
    previous_status: 'available' | 'full';
    previous_status_label: string;
    new_status: 'available' | 'full';
    new_status_label: string;
    reason: string | null;
    reason_label: string | null;
    notes: string | null;
    changed_at: string;
    changed_by_name: string | null;
    duration_full_seconds: number | null;
    duration_full_label: string | null;
    duration_full_ongoing: boolean;
}

interface InstructorOption {
    id: number;
    name: string;
}

interface Filters {
    date_from: string | null;
    date_to: string | null;
    instructor_id: number | null;
    status: 'available' | 'full' | null;
}

interface Props {
    report: {
        rows: StatusChangeRow[];
        instructors: InstructorOption[];
        generated_at: string;
    };
    filters: Filters;
}

const props = defineProps<Props>();

const statusOptions: { value: Filters['status']; label: string }[] = [
    { value: null, label: 'All' },
    { value: 'full', label: 'Marked Full' },
    { value: 'available', label: 'Marked Available' },
];

const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');
const instructorId = ref<string>(props.filters.instructor_id ? String(props.filters.instructor_id) : '');

const activeFilterParams = (changes: Partial<Filters> = {}): Record<string, string> => {
    const merged = {
        date_from: dateFrom.value || null,
        date_to: dateTo.value || null,
        instructor_id: instructorId.value || null,
        status: props.filters.status,
        ...changes,
    };

    return Object.fromEntries(
        Object.entries(merged)
            .filter(([, value]) => value !== null && value !== '')
            .map(([key, value]) => [key, String(value)]),
    );
};

const applyFilters = (changes: Partial<Filters> = {}) => {
    router.get(instructorStatusChanges.url(), activeFilterParams(changes), {
        preserveScroll: true,
        preserveState: true,
    });
};

const clearFilters = () => {
    dateFrom.value = '';
    dateTo.value = '';
    instructorId.value = '';
    applyFilters({ status: null });
};

const hasActiveFilters = computed(
    () =>
        dateFrom.value !== '' ||
        dateTo.value !== '' ||
        instructorId.value !== '' ||
        props.filters.status !== null,
);

const exportUrl = computed(() => exportInstructorStatusChanges.url({ query: activeFilterParams() }));

const formatDateTime = (date: string | null): string =>
    date
        ? new Date(date).toLocaleString('en-GB', {
              day: 'numeric',
              month: 'short',
              year: 'numeric',
              hour: '2-digit',
              minute: '2-digit',
          })
        : '—';

const statusBadgeClass = (status: 'available' | 'full'): string =>
    status === 'full'
        ? 'border-amber-500 bg-amber-50 text-amber-900'
        : 'border-green-600 bg-green-50 text-green-800';
</script>

<template>
    <Head title="Instructor Status Changes" />

    <AppLayout
        :breadcrumbs="[
            { title: 'Reports', href: reportsIndex.url() },
            { title: 'Instructor Status Changes' },
        ]"
    >
        <div class="flex flex-col gap-6 p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Instructor Status Change Report</h1>
                    <p class="text-sm text-muted-foreground">
                        Audit history of every change between Available and Full, including reason, actor, and length of time marked Full.
                    </p>
                </div>
                <Button as="a" :href="exportUrl" variant="outline">
                    <Download class="mr-2 h-4 w-4" />
                    Export CSV
                </Button>
            </div>

            <!-- Filters -->
            <Card>
                <CardContent class="flex flex-wrap items-end gap-4 pt-6">
                    <div class="flex flex-col gap-1.5">
                        <Label class="text-xs text-muted-foreground">New Status</Label>
                        <div class="flex items-center gap-1 rounded-lg border p-1">
                            <Button
                                v-for="option in statusOptions"
                                :key="option.label"
                                size="sm"
                                :variant="filters.status === option.value ? 'default' : 'ghost'"
                                @click="applyFilters({ status: option.value })"
                            >
                                {{ option.label }}
                            </Button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="filter-instructor" class="text-xs text-muted-foreground">Instructor</Label>
                        <select
                            id="filter-instructor"
                            v-model="instructorId"
                            class="h-9 min-w-[200px] rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            @change="applyFilters()"
                        >
                            <option value="">All instructors</option>
                            <option
                                v-for="inst in report.instructors"
                                :key="inst.id"
                                :value="String(inst.id)"
                            >
                                {{ inst.name }} (#{{ inst.id }})
                            </option>
                        </select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="date-from" class="text-xs text-muted-foreground">From date</Label>
                        <Input
                            id="date-from"
                            v-model="dateFrom"
                            type="date"
                            class="w-40"
                            @change="applyFilters()"
                        />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <Label for="date-to" class="text-xs text-muted-foreground">To date</Label>
                        <Input
                            id="date-to"
                            v-model="dateTo"
                            type="date"
                            class="w-40"
                            @change="applyFilters()"
                        />
                    </div>

                    <Button v-if="hasActiveFilters" variant="ghost" size="sm" @click="clearFilters">
                        <X class="mr-1 h-4 w-4" />
                        Clear
                    </Button>
                </CardContent>
            </Card>

            <!-- Results Table -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <History class="h-5 w-5" />
                        Status changes ({{ report.rows.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <Table v-if="report.rows.length > 0">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Instructor</TableHead>
                                <TableHead>Postcode / Area</TableHead>
                                <TableHead>Previous Status</TableHead>
                                <TableHead>New Status</TableHead>
                                <TableHead>Reason</TableHead>
                                <TableHead>Date &amp; Time</TableHead>
                                <TableHead>Time Marked Full</TableHead>
                                <TableHead>Changed By</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="row in report.rows" :key="row.id">
                                <TableCell class="font-medium">
                                    <Link
                                        :href="`/instructors/${row.instructor_id}`"
                                        class="hover:text-primary hover:underline"
                                    >
                                        {{ row.instructor_name }}
                                    </Link>
                                    <span class="ml-1.5 text-xs text-muted-foreground">#{{ row.instructor_id }}</span>
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">
                                    {{ row.operating_area || '—' }}
                                </TableCell>
                                <TableCell>
                                    <Badge variant="outline" :class="statusBadgeClass(row.previous_status)">
                                        {{ row.previous_status_label }}
                                    </Badge>
                                </TableCell>
                                <TableCell>
                                    <Badge variant="outline" :class="statusBadgeClass(row.new_status)">
                                        {{ row.new_status_label }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="max-w-xs text-sm">
                                    <div v-if="row.reason_label">{{ row.reason_label }}</div>
                                    <div v-if="row.notes" class="text-xs text-muted-foreground">{{ row.notes }}</div>
                                    <span v-if="!row.reason_label && !row.notes" class="text-muted-foreground">—</span>
                                </TableCell>
                                <TableCell class="whitespace-nowrap text-sm tabular-nums">
                                    {{ formatDateTime(row.changed_at) }}
                                </TableCell>
                                <TableCell class="whitespace-nowrap text-sm tabular-nums">
                                    <span v-if="row.duration_full_label">{{ row.duration_full_label }}</span>
                                    <span v-else class="text-muted-foreground">—</span>
                                </TableCell>
                                <TableCell class="text-sm text-muted-foreground">
                                    {{ row.changed_by_name || '—' }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div v-else class="flex flex-col items-center justify-center py-12 text-center">
                        <History class="h-12 w-12 text-muted-foreground/50" />
                        <p class="mt-4 text-lg font-medium text-muted-foreground">No status changes found</p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Try adjusting your filters, or check back after instructors update their Full/Available status.
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

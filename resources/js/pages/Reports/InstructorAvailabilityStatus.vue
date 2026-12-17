<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { CheckCircle2, Download, PauseCircle, Users } from 'lucide-vue-next';
import {
    index as reportsIndex,
    instructorAvailabilityStatus,
    exportInstructorAvailabilityStatus,
} from '@/actions/App/Http/Controllers/ReportController';

interface AvailabilityStatusRow {
    instructor_id: number;
    instructor_name: string;
    postcode: string | null;
    operating_area: string;
    availability_status: 'available' | 'full';
    availability_status_label: string;
    reason: string | null;
    reason_label: string | null;
    notes: string | null;
    last_changed_at: string | null;
}

interface Summary {
    total: number;
    available_count: number;
    full_count: number;
    available_percentage: number;
    full_percentage: number;
}

interface Props {
    report: {
        summary: Summary;
        rows: AvailabilityStatusRow[];
        generated_at: string;
    };
    filters: {
        status: 'available' | 'full' | null;
    };
}

const props = defineProps<Props>();

const statusOptions: { value: 'available' | 'full' | null; label: string }[] = [
    { value: null, label: 'All' },
    { value: 'available', label: 'Available' },
    { value: 'full', label: 'Full' },
];

const applyStatusFilter = (status: 'available' | 'full' | null) => {
    const params = status ? { status } : {};
    router.get(instructorAvailabilityStatus.url(), params, {
        preserveScroll: true,
        preserveState: true,
    });
};

const exportUrl = computed(() =>
    exportInstructorAvailabilityStatus.url({
        query: props.filters.status ? { status: props.filters.status } : {},
    }),
);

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
    <Head title="Full vs Available Instructors" />

    <AppLayout
        :breadcrumbs="[
            { title: 'Reports', href: reportsIndex.url() },
            { title: 'Full vs Available Instructors' },
        ]"
    >
        <div class="flex flex-col gap-6 p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Full vs Available Instructor Report</h1>
                    <p class="text-sm text-muted-foreground">
                        Current capacity status of all instructors, including those marked Full (temporarily deactivated for new learners).
                    </p>
                </div>
                <Button as="a" :href="exportUrl" variant="outline">
                    <Download class="mr-2 h-4 w-4" />
                    Export CSV
                </Button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Instructors</CardTitle>
                        <Users class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ report.summary.total }}</div>
                        <p class="text-xs text-muted-foreground">All non-archived instructors</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Available</CardTitle>
                        <CheckCircle2 class="h-4 w-4 text-green-600" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums text-green-700">
                            {{ report.summary.available_count }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ report.summary.available_percentage }}% accepting new learners
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Full</CardTitle>
                        <PauseCircle class="h-4 w-4 text-amber-600" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums text-amber-800">
                            {{ report.summary.full_count }}
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ report.summary.full_percentage }}% temporarily deactivated
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Filter Bar -->
            <div class="flex items-center gap-2">
                <div class="flex items-center gap-1 rounded-lg border p-1">
                    <Button
                        v-for="option in statusOptions"
                        :key="option.label"
                        size="sm"
                        :variant="filters.status === option.value ? 'default' : 'ghost'"
                        @click="applyStatusFilter(option.value)"
                    >
                        {{ option.label }}
                    </Button>
                </div>
            </div>

            <!-- Instructors Table -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Users class="h-5 w-5" />
                        Instructors ({{ report.rows.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <Table v-if="report.rows.length > 0">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Instructor</TableHead>
                                <TableHead>Postcode / Operating Area</TableHead>
                                <TableHead>Current Status</TableHead>
                                <TableHead>Reason</TableHead>
                                <TableHead>Most Recent Status Change</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="row in report.rows" :key="row.instructor_id">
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
                                    <Badge variant="outline" :class="statusBadgeClass(row.availability_status)">
                                        {{ row.availability_status_label }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="max-w-xs text-sm">
                                    <div v-if="row.reason_label">{{ row.reason_label }}</div>
                                    <div v-if="row.notes" class="text-xs text-muted-foreground">{{ row.notes }}</div>
                                    <span v-if="!row.reason_label && !row.notes" class="text-muted-foreground">—</span>
                                </TableCell>
                                <TableCell class="whitespace-nowrap text-sm tabular-nums text-muted-foreground">
                                    {{ formatDateTime(row.last_changed_at) }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div v-else class="flex flex-col items-center justify-center py-12 text-center">
                        <Users class="h-12 w-12 text-muted-foreground/50" />
                        <p class="mt-4 text-lg font-medium text-muted-foreground">No instructors match this filter</p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

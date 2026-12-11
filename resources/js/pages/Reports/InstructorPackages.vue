<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { ArrowDown, ArrowUp, ArrowUpDown, Download, Package, Search } from 'lucide-vue-next';
import {
    index as reportsIndex,
    exportInstructorPackages,
} from '@/actions/App/Http/Controllers/ReportController';

interface InstructorPackageRow {
    package_id: number;
    instructor_id: number;
    instructor_name: string;
    instructor_status: string | null;
    package_name: string;
    is_one_off: boolean;
    type: 'Standard' | 'One-off';
    lessons_count: number;
    total_hours: number;
    total_price_pence: number;
    lesson_price_pence: number;
    hourly_rate_pence: number;
    active: boolean;
    visible_to_pupils: boolean;
    status: 'active' | 'hidden' | 'inactive';
    status_label: string;
}

interface Summary {
    total_packages: number;
    active_count: number;
    hidden_count: number;
    inactive_count: number;
    instructors_count: number;
}

interface Props {
    report: {
        rows: InstructorPackageRow[];
        summary: Summary;
        lesson_hours: number;
        generated_at: string;
    };
}

type SortKey =
    | 'instructor_name'
    | 'package_name'
    | 'type'
    | 'lessons_count'
    | 'total_hours'
    | 'total_price_pence'
    | 'lesson_price_pence'
    | 'hourly_rate_pence'
    | 'status_label';

type SortDirection = 'asc' | 'desc';

const props = defineProps<Props>();

const searchQuery = ref('');
const sortKey = ref<SortKey>('instructor_name');
const sortDirection = ref<SortDirection>('asc');

const toggleSort = (key: SortKey): void => {
    if (sortKey.value === key) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
        return;
    }

    sortKey.value = key;
    sortDirection.value = 'asc';
};

const filteredAndSortedRows = computed<InstructorPackageRow[]>(() => {
    const term = searchQuery.value.trim().toLowerCase();

    const filtered = term
        ? props.report.rows.filter(
              (row) =>
                  row.instructor_name.toLowerCase().includes(term) ||
                  row.package_name.toLowerCase().includes(term) ||
                  row.type.toLowerCase().includes(term) ||
                  row.status_label.toLowerCase().includes(term),
          )
        : [...props.report.rows];

    const key = sortKey.value;
    const multiplier = sortDirection.value === 'asc' ? 1 : -1;

    return filtered.sort((a, b) => {
        const aVal = a[key];
        const bVal = b[key];

        let cmp = 0;
        if (typeof aVal === 'number' && typeof bVal === 'number') {
            cmp = aVal - bVal;
        } else {
            cmp = String(aVal).localeCompare(String(bVal), undefined, {
                numeric: true,
                sensitivity: 'base',
            });
        }

        if (cmp !== 0) {
            return cmp * multiplier;
        }

        const instructorCmp = a.instructor_name.localeCompare(b.instructor_name, undefined, {
            numeric: true,
            sensitivity: 'base',
        });
        if (instructorCmp !== 0) {
            return instructorCmp;
        }

        const packageCmp = a.package_name.localeCompare(b.package_name, undefined, {
            numeric: true,
            sensitivity: 'base',
        });
        if (packageCmp !== 0) {
            return packageCmp;
        }

        return a.package_id - b.package_id;
    });
});

const exportUrl = computed(() => {
    const query: Record<string, string> = {
        sort: sortKey.value,
        direction: sortDirection.value,
    };

    const trimmed = searchQuery.value.trim();
    if (trimmed !== '') {
        query.search = trimmed;
    }

    return exportInstructorPackages.url({ query });
});

const formatCurrency = (pence: number): string =>
    new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' }).format(pence / 100);

const formatInstructorStatus = (status: string | null): string | null => {
    if (!status || status === 'active') {
        return null;
    }

    return status.replace(/_/g, ' ').replace(/\b\w/g, (char) => char.toUpperCase());
};

const statusBadgeVariant = (status: InstructorPackageRow['status']): 'default' | 'secondary' | 'outline' => {
    if (status === 'active') {
        return 'default';
    }

    if (status === 'hidden') {
        return 'secondary';
    }

    return 'outline';
};

const sortIcon = (key: SortKey) => {
    if (sortKey.value !== key) {
        return ArrowUpDown;
    }

    return sortDirection.value === 'asc' ? ArrowUp : ArrowDown;
};
</script>

<template>
    <Head title="Instructor Packages" />

    <AppLayout
        :breadcrumbs="[
            { title: 'Reports', href: reportsIndex.url() },
            { title: 'Instructor Packages' },
        ]"
    >
        <div class="flex flex-col gap-6 p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Instructor Packages</h1>
                    <p class="text-sm text-muted-foreground">
                        All packages across all instructors, including hidden and inactive packages. Total hours are
                        calculated at {{ report.lesson_hours }} hours per lesson.
                    </p>
                </div>
                <Button as="a" :href="exportUrl" variant="outline">
                    <Download class="mr-2 h-4 w-4" />
                    Download CSV
                </Button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Total Packages</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ report.summary.total_packages }}</div>
                        <p class="text-xs text-muted-foreground">
                            Across {{ report.summary.instructors_count }} instructor{{
                                report.summary.instructors_count === 1 ? '' : 's'
                            }}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Active</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ report.summary.active_count }}</div>
                        <p class="text-xs text-muted-foreground">Visible to pupils</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Hidden from Pupils</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ report.summary.hidden_count }}</div>
                        <p class="text-xs text-muted-foreground">Active, private</p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader class="pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">Inactive</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ report.summary.inactive_count }}</div>
                        <p class="text-xs text-muted-foreground">Deactivated / removed</p>
                    </CardContent>
                </Card>
            </div>

            <!-- Search Bar -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="relative max-w-md flex-1">
                    <Search class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search by instructor, package, type or status..."
                        class="pl-9"
                    />
                </div>
                <p class="text-sm text-muted-foreground tabular-nums">
                    Showing {{ filteredAndSortedRows.length }} of {{ report.rows.length }} package{{
                        report.rows.length === 1 ? '' : 's'
                    }}
                </p>
            </div>

            <!-- Packages Table -->
            <Card>
                <CardHeader>
                    <CardTitle class="flex items-center gap-2">
                        <Package class="h-5 w-5" />
                        Packages ({{ filteredAndSortedRows.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <Table v-if="filteredAndSortedRows.length > 0">
                        <TableHeader>
                            <TableRow>
                                <TableHead>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('instructor_name')"
                                    >
                                        Instructor
                                        <component :is="sortIcon('instructor_name')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('package_name')"
                                    >
                                        Package
                                        <component :is="sortIcon('package_name')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('type')"
                                    >
                                        Type
                                        <component :is="sortIcon('type')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead class="text-right">
                                    <button
                                        type="button"
                                        class="ml-auto inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('lessons_count')"
                                    >
                                        Lessons
                                        <component :is="sortIcon('lessons_count')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead class="text-right">
                                    <button
                                        type="button"
                                        class="ml-auto inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('total_hours')"
                                    >
                                        Total Hours
                                        <component :is="sortIcon('total_hours')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead class="text-right">
                                    <button
                                        type="button"
                                        class="ml-auto inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('total_price_pence')"
                                    >
                                        Total Price
                                        <component :is="sortIcon('total_price_pence')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead class="text-right">
                                    <button
                                        type="button"
                                        class="ml-auto inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('lesson_price_pence')"
                                    >
                                        Price / Lesson
                                        <component :is="sortIcon('lesson_price_pence')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead class="text-right">
                                    <button
                                        type="button"
                                        class="ml-auto inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('hourly_rate_pence')"
                                    >
                                        Price / Hour
                                        <component :is="sortIcon('hourly_rate_pence')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                                <TableHead>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 hover:text-foreground"
                                        @click="toggleSort('status_label')"
                                    >
                                        Status
                                        <component :is="sortIcon('status_label')" class="h-3.5 w-3.5" />
                                    </button>
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="row in filteredAndSortedRows" :key="row.package_id">
                                <TableCell class="font-medium">
                                    <Link
                                        :href="`/instructors/${row.instructor_id}`"
                                        class="hover:text-primary hover:underline"
                                    >
                                        {{ row.instructor_name }}
                                    </Link>
                                    <span
                                        v-if="formatInstructorStatus(row.instructor_status)"
                                        class="ml-1.5 text-xs font-normal text-muted-foreground"
                                    >
                                        ({{ formatInstructorStatus(row.instructor_status) }})
                                    </span>
                                </TableCell>
                                <TableCell>{{ row.package_name }}</TableCell>
                                <TableCell class="text-sm text-muted-foreground">{{ row.type }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ row.lessons_count }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ row.total_hours }} hrs</TableCell>
                                <TableCell class="text-right tabular-nums">
                                    {{ formatCurrency(row.total_price_pence) }}
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    {{ formatCurrency(row.lesson_price_pence) }}
                                </TableCell>
                                <TableCell class="text-right tabular-nums">
                                    {{ formatCurrency(row.hourly_rate_pence) }}
                                </TableCell>
                                <TableCell>
                                    <Badge :variant="statusBadgeVariant(row.status)">
                                        {{ row.status_label }}
                                    </Badge>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div v-else class="flex flex-col items-center justify-center py-12 text-center">
                        <Package class="h-12 w-12 text-muted-foreground/50" />
                        <p class="mt-4 text-lg font-medium text-muted-foreground">No packages found</p>
                        <p class="mt-1 text-sm text-muted-foreground/70">
                            {{
                                searchQuery.trim()
                                    ? 'Try clearing or adjusting your search.'
                                    : 'No instructor packages exist yet.'
                            }}
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

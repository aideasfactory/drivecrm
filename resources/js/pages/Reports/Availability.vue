<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { CalendarDays, Users, CalendarCheck, Percent, Download, UserPlus } from 'lucide-vue-next';
import { index as reportsIndex } from '@/routes/reports';
import { exportMethod as exportAvailability } from '@/routes/reports/availability';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface InstructorAnalytics {
    id: number;
    name: string;
    avatar: string | null;
    total_slots: number;
    booked_slots: number;
    open_slots: number;
    open_slots_next_2_weeks: number;
    availability_rate: number;
    needs_leads: boolean;
}

interface AnalyticsSummary {
    needs_leads_count: number;
    total_slots: number;
    total_booked: number;
    total_open: number;
    overall_availability: number;
}

interface Props {
    analytics: {
        instructors: InstructorAnalytics[];
        summary: AnalyticsSummary;
    };
}

const props = defineProps<Props>();

const filter = ref<'all' | 'needs_leads'>('all');

const exportUrl = computed(() =>
    exportAvailability.url({
        query: filter.value === 'needs_leads' ? { filter: 'needs_leads' } : {},
    }),
);

const filteredInstructors = computed(() => {
    if (filter.value === 'needs_leads') {
        return props.analytics.instructors.filter((instructor) => instructor.needs_leads);
    }

    return props.analytics.instructors;
});

const getInitials = (name: string): string => {
    return name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .toUpperCase()
        .slice(0, 2);
};

const bookedSharePercent = (instructor: InstructorAnalytics): number => {
    if (instructor.total_slots <= 0) {
        return 0;
    }

    return Math.min(100, Math.max(0, (instructor.booked_slots / instructor.total_slots) * 100));
};

const openSharePercent = (instructor: InstructorAnalytics): number => {
    if (instructor.total_slots <= 0) {
        return 0;
    }

    return Math.min(100, Math.max(0, (instructor.open_slots / instructor.total_slots) * 100));
};

const leadStatusTitle = (instructor: InstructorAnalytics): string => {
    if (instructor.needs_leads) {
        return `${instructor.availability_rate}% available over the next 4 weeks with ${instructor.open_slots_next_2_weeks} open slots in the next 2 weeks`;
    }

    if (instructor.total_slots === 0) {
        return 'No slots added in the next 4 weeks';
    }

    const overTenPercent = instructor.open_slots * 10 > instructor.total_slots;

    if (overTenPercent && instructor.open_slots_next_2_weeks < 2) {
        return `Over 10% available over 4 weeks, but only ${instructor.open_slots_next_2_weeks} open slot${instructor.open_slots_next_2_weeks === 1 ? '' : 's'} in the next 2 weeks (minimum 2 required)`;
    }

    return '10% or less available over the next 4 weeks';
};

const summaryCards = computed(() => [
    {
        title: 'Needs Leads',
        value: `${props.analytics.summary.needs_leads_count} / ${props.analytics.instructors.length}`,
        icon: UserPlus,
    },
    {
        title: 'Open Slots (4 wks)',
        value: props.analytics.summary.total_open,
        icon: CalendarDays,
    },
    {
        title: 'Booked Slots (4 wks)',
        value: props.analytics.summary.total_booked,
        icon: CalendarCheck,
    },
    {
        title: 'Overall Availability',
        value: `${props.analytics.summary.overall_availability}%`,
        icon: Percent,
    },
]);
</script>

<template>
    <AppLayout :breadcrumbs="[{ title: 'Reports', href: reportsIndex().url }, { title: 'Instructor Availability' }]">
        <div class="flex flex-col gap-6 p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Instructor Availability &amp; Booking</h1>
                    <p class="text-sm text-muted-foreground">
                        Next 4 weeks slot availability (past slots excluded). Instructors over 10% available with at least 2 open slots in the next 2 weeks need leads, ordered highest availability first.
                    </p>
                </div>
                <Button as="a" :href="exportUrl" variant="outline">
                    <Download class="h-4 w-4" />
                    Download CSV
                </Button>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <Card v-for="card in summaryCards" :key="card.title">
                    <CardHeader class="flex flex-row items-center justify-between space-y-0 pb-2">
                        <CardTitle class="text-sm font-medium text-muted-foreground">
                            {{ card.title }}
                        </CardTitle>
                        <component :is="card.icon" class="h-4 w-4 text-muted-foreground" />
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-bold tabular-nums">{{ card.value }}</div>
                    </CardContent>
                </Card>
            </div>

            <!-- Instructor Availability Table -->
            <Card>
                <CardHeader class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle class="flex items-center gap-2">
                            <Users class="h-5 w-5" />
                            4-Week Slot Availability &amp; Lead Priority
                        </CardTitle>
                        <CardDescription class="mt-1 flex items-center gap-3">
                            <span>Grey = booked</span>
                            <span>Red = open</span>
                        </CardDescription>
                    </div>
                    <div class="flex items-center gap-2">
                        <Button
                            size="sm"
                            :variant="filter === 'all' ? 'default' : 'outline'"
                            @click="filter = 'all'"
                        >
                            All ({{ analytics.instructors.length }})
                        </Button>
                        <Button
                            size="sm"
                            :variant="filter === 'needs_leads' ? 'default' : 'outline'"
                            @click="filter = 'needs_leads'"
                        >
                            Needs leads ({{ analytics.summary.needs_leads_count }})
                        </Button>
                    </div>
                </CardHeader>
                <CardContent>
                    <Table v-if="filteredInstructors.length > 0">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Instructor</TableHead>
                                <TableHead>Lead status</TableHead>
                                <TableHead class="text-right">Availability</TableHead>
                                <TableHead class="text-right">Open (4 wks)</TableHead>
                                <TableHead class="text-right">Booked (4 wks)</TableHead>
                                <TableHead class="text-right">Total (4 wks)</TableHead>
                                <TableHead class="text-right">Open (2 wks)</TableHead>
                                <TableHead class="w-[180px]">Booked vs Open</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="instructor in filteredInstructors" :key="instructor.id">
                                <TableCell>
                                    <Link
                                        :href="`/instructors/${instructor.id}`"
                                        class="flex items-center gap-3 hover:text-primary hover:underline"
                                    >
                                        <Avatar class="h-8 w-8">
                                            <AvatarImage v-if="instructor.avatar" :src="instructor.avatar" :alt="instructor.name" />
                                            <AvatarFallback>{{ getInitials(instructor.name) }}</AvatarFallback>
                                        </Avatar>
                                        <span class="font-medium">{{ instructor.name }}</span>
                                    </Link>
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        v-if="instructor.needs_leads"
                                        variant="default"
                                        :title="leadStatusTitle(instructor)"
                                    >
                                        Needs leads
                                    </Badge>
                                    <Badge
                                        v-else
                                        variant="outline"
                                        class="text-muted-foreground"
                                        :title="leadStatusTitle(instructor)"
                                    >
                                        No leads
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-right font-semibold tabular-nums">
                                    {{ instructor.availability_rate }}%
                                </TableCell>
                                <TableCell class="text-right tabular-nums">{{ instructor.open_slots }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ instructor.booked_slots }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ instructor.total_slots }}</TableCell>
                                <TableCell class="text-right tabular-nums">{{ instructor.open_slots_next_2_weeks }}</TableCell>
                                <TableCell>
                                    <div
                                        v-if="instructor.total_slots > 0"
                                        class="flex h-2.5 w-full overflow-hidden rounded-full bg-muted"
                                        :title="`${instructor.booked_slots} booked, ${instructor.open_slots} open (${instructor.availability_rate}% available)`"
                                    >
                                        <div
                                            class="h-full bg-muted-foreground/45 transition-all"
                                            :style="{ width: `${bookedSharePercent(instructor)}%` }"
                                        />
                                        <div
                                            class="h-full bg-red-500 transition-all"
                                            :style="{ width: `${openSharePercent(instructor)}%` }"
                                        />
                                    </div>
                                    <div
                                        v-else
                                        class="h-2.5 w-full rounded-full bg-muted"
                                        title="No slots in the next 4 weeks"
                                    />
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <div v-else class="flex flex-col items-center justify-center py-12 text-center">
                        <CalendarDays class="h-12 w-12 text-muted-foreground/50" />
                        <p class="mt-4 text-lg font-medium text-muted-foreground">
                            {{ filter === 'needs_leads' ? 'No instructors currently need leads' : 'No analytics data available' }}
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground/70">
                            {{
                                filter === 'needs_leads'
                                    ? 'No active instructor is over 10% available with at least 2 open slots in the next 2 weeks.'
                                    : 'Instructor availability data will appear here once calendar slots are created.'
                            }}
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </AppLayout>
</template>

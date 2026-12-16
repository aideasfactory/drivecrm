<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Card, CardContent } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table'
import { Avatar, AvatarFallback } from '@/components/ui/avatar'
import { Badge } from '@/components/ui/badge'
import {
    Search,
    Plus,
    Download,
    FileUp,
    X,
    ArrowUpDown,
    ArrowUp,
    ArrowDown,
    Mail,
    UserCheck,
    CreditCard,
    CalendarCheck,
    ChevronLeft,
    ChevronRight,
} from 'lucide-vue-next'
import type { Instructor, InstructorFormOptions, LowAvailabilitySettings } from '@/types/instructor'
import AddInstructorSheet from '@/components/Instructors/AddInstructorSheet.vue'
import CsvImportSheet from '@/components/CsvImportSheet.vue'
import { useRole } from '@/composables/useRole'
import { exportCsv } from '@/actions/App/Http/Controllers/InstructorController'
import { index as instructorsIndex } from '@/routes/instructors'

type SetupFilter = '' | 'complete' | 'incomplete'
type OnboardingEmailFilter = '' | 'sent' | 'not_sent'
type SignedUpFilter = '' | 'signed_up' | 'not_signed_up'
type StripeFilter = '' | 'connected' | 'not_connected'
type AvailabilityFilter = '' | 'added' | 'not_added'
type LowAvailabilityFilter = '' | 'low' | 'not_low'
type NeedsLeadsFilter = '' | 'yes' | 'no'
type AvailabilityStatusFilter = '' | 'available' | 'full'
type SlotsSort = '' | 'asc' | 'desc'
type AvailabilitySort = '' | 'asc' | 'desc'

interface Pagination {
    current_page: number
    last_page: number
    total: number
    from: number | null
    to: number | null
    prev_page_url: string | null
    next_page_url: string | null
}

interface Filters {
    search: string
    setup: SetupFilter
    onboarding_email: OnboardingEmailFilter
    signed_up: SignedUpFilter
    stripe: StripeFilter
    availability: AvailabilityFilter
    low_availability: LowAvailabilityFilter
    needs_leads: NeedsLeadsFilter
    availability_status: AvailabilityStatusFilter
    sort_slots: SlotsSort
    sort_availability: AvailabilitySort
}

interface Props {
    instructors: Instructor[]
    pagination: Pagination
    filters: Filters
    formOptions: InstructorFormOptions
    lowAvailability: LowAvailabilitySettings
}

const props = defineProps<Props>()

const { isOwner } = useRole()

const filterSelectClass =
    'h-9 rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring'

const isAddSheetOpen = ref(false)
const isCsvImportOpen = ref(false)

// Instructor CSV import is hidden for now: it emails every new instructor
// immediately and doesn't record them as imported. Use Data Import instead.
// Set to true to bring the CSV Template / Upload CSV buttons back.
const SHOW_INSTRUCTOR_CSV_IMPORT = false

const handleCsvImported = () => {
    router.reload()
}

const searchQuery = ref(props.filters.search ?? '')
let searchDebounce: ReturnType<typeof setTimeout> | undefined

watch(
    () => props.filters.search,
    (value) => {
        if ((value ?? '') !== searchQuery.value.trim()) {
            searchQuery.value = value ?? ''
        }
    },
)

const applyFilters = (changes: Partial<Filters> = {}) => {
    clearTimeout(searchDebounce)

    const next: Filters = {
        ...props.filters,
        search: searchQuery.value.trim(),
        ...changes,
    }

    const query: Record<string, string> = {}

    for (const [key, value] of Object.entries(next)) {
        if (value) query[key] = value
    }

    router.get(instructorsIndex.url({ query }), {}, { preserveScroll: true, preserveState: true })
}

watch(searchQuery, () => {
    clearTimeout(searchDebounce)
    searchDebounce = setTimeout(() => {
        if ((props.filters.search ?? '') === searchQuery.value.trim()) {
            return
        }

        applyFilters({ search: searchQuery.value.trim() })
    }, 400)
})

const toggleSlotsSort = () => {
    const next: SlotsSort =
        props.filters.sort_slots === '' ? 'asc' : props.filters.sort_slots === 'asc' ? 'desc' : ''
    applyFilters({ sort_slots: next, sort_availability: '' })
}

const toggleAvailabilitySort = () => {
    const next: AvailabilitySort =
        props.filters.sort_availability === ''
            ? 'desc'
            : props.filters.sort_availability === 'desc'
              ? 'asc'
              : ''
    applyFilters({ sort_availability: next, sort_slots: '' })
}

const availabilityTitle = (instructor: Instructor) =>
    [
        `Next 4 weeks: ${instructor.open_slots_4_weeks} open, ${instructor.booked_slots_4_weeks} booked (${instructor.total_slots_4_weeks} total)`,
        `Next 2 weeks: ${instructor.open_slots_2_weeks} open`,
        instructor.needs_leads
            ? 'Needs leads (>10% available and 2+ open in next 2 weeks)'
            : 'Does not meet needs leads threshold (>10% available and 2+ open in next 2 weeks)',
    ].join('\n')

const slotsTitle = (instructor: Instructor) =>
    instructor.available_slots_by_week
        .map((slots, week) => `Week ${week + 1}: ${slots} slot${slots === 1 ? '' : 's'}`)
        .join('\n')

const hasActiveFilters = computed(
    () =>
        searchQuery.value.trim() !== '' ||
        props.filters.setup !== '' ||
        props.filters.onboarding_email !== '' ||
        props.filters.signed_up !== '' ||
        props.filters.stripe !== '' ||
        props.filters.availability !== '' ||
        props.filters.low_availability !== '' ||
        props.filters.needs_leads !== '' ||
        props.filters.availability_status !== '',
)

const clearFilters = () => {
    searchQuery.value = ''
    applyFilters({
        search: '',
        setup: '',
        onboarding_email: '',
        signed_up: '',
        stripe: '',
        availability: '',
        low_availability: '',
        needs_leads: '',
        availability_status: '',
    })
}

const exportUrl = computed(() => {
    const query: Record<string, string> = {}

    if (props.filters.search) query.search = props.filters.search
    if (props.filters.setup) query.setup = props.filters.setup
    if (props.filters.onboarding_email) query.onboarding_email = props.filters.onboarding_email
    if (props.filters.signed_up) query.signed_up = props.filters.signed_up
    if (props.filters.stripe) query.stripe = props.filters.stripe
    if (props.filters.availability) query.availability = props.filters.availability
    if (props.filters.low_availability) query.low_availability = props.filters.low_availability
    if (props.filters.needs_leads) query.needs_leads = props.filters.needs_leads
    if (props.filters.availability_status) query.availability_status = props.filters.availability_status

    return exportCsv.url({ query })
})

const goToPage = (url: string | null) => {
    if (!url) return
    router.visit(url, { preserveScroll: true, preserveState: true })
}

const formatShortDate = (date: string) =>
    new Date(date).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' })

const getInitials = (name: string) => {
    return name
        .split(' ')
        .map((n) => n[0])
        .join('')
        .toUpperCase()
        .slice(0, 2)
}

const setupSteps = (instructor: Instructor) => [
    {
        key: 'onboarding_email',
        icon: Mail,
        done: instructor.onboarding_email_sent,
        title: `Onboarding email: ${instructor.onboarding_email_sent ? 'Sent' : 'Not sent'}`,
    },
    {
        key: 'signed_up',
        icon: UserCheck,
        done: instructor.signed_up,
        title: instructor.signed_up
            ? 'Signed up'
            : ['Not signed up', notSignedUpTitle(instructor)].filter(Boolean).join(' — '),
    },
    {
        key: 'stripe',
        icon: CreditCard,
        done: instructor.stripe_connected,
        title: `Stripe: ${instructor.stripe_connected ? 'Connected' : 'Not connected'}`,
    },
    {
        key: 'availability',
        icon: CalendarCheck,
        done: instructor.availability_added,
        title: `Availability: ${instructor.availability_added ? 'Added' : 'Not added'}`,
    },
]

/** Hover text on the "Not signed up" badge: when the onboarding email last went out. */
const notSignedUpTitle = (instructor: Instructor) =>
    instructor.onboarding_email_last_sent_at
        ? `Onboarding email last sent ${formatShortDate(instructor.onboarding_email_last_sent_at)}`
        : undefined

const navigateToInstructor = (instructorId: number) => {
    router.visit(`/instructors/${instructorId}`)
}

const breadcrumbs = [{ title: 'Instructors' }]
</script>

<template>
    <Head title="Instructors" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <!-- Page Header and Actions -->
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex flex-col gap-2">
                    <h2 class="text-3xl font-bold">Instructors</h2>
                    <p class="text-muted-foreground">
                        Manage your driving instructors and their performance
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <Button v-if="isOwner" variant="outline" as="a" :href="exportUrl">
                        <Download class="mr-2 h-4 w-4" />
                        Export CSV
                    </Button>
                    <Button v-if="SHOW_INSTRUCTOR_CSV_IMPORT" variant="outline" as="a" href="/instructors/csv-template">
                        <Download class="mr-2 h-4 w-4" />
                        CSV Template
                    </Button>
                    <Button v-if="SHOW_INSTRUCTOR_CSV_IMPORT" variant="outline" @click="isCsvImportOpen = true">
                        <FileUp class="mr-2 h-4 w-4" />
                        Upload CSV
                    </Button>
                    <Button @click="isAddSheetOpen = true" class="cursor-pointer">
                        <Plus class="mr-2 h-4 w-4" />
                        Add Instructor
                    </Button>
                </div>
            </div>

            <!-- Search and Filters -->
            <div class="flex flex-wrap items-center gap-4">
                <div class="flex flex-1 flex-wrap items-center gap-2">
                    <div class="relative w-full max-w-md flex-1 basis-64">
                        <Search
                            class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="searchQuery"
                            type="text"
                            placeholder="Search instructors..."
                            class="pl-9"
                        />
                    </div>
                    <select
                        :value="props.filters.setup"
                        aria-label="Filter by setup"
                        :class="filterSelectClass"
                        @change="applyFilters({ setup: ($event.target as HTMLSelectElement).value as SetupFilter })"
                    >
                        <option value="">Setup: All</option>
                        <option value="incomplete">Setup: Incomplete</option>
                        <option value="complete">Setup: Complete</option>
                    </select>
                    <select
                        :value="props.filters.onboarding_email"
                        aria-label="Filter by onboarding email"
                        :class="filterSelectClass"
                        @change="applyFilters({ onboarding_email: ($event.target as HTMLSelectElement).value as OnboardingEmailFilter })"
                    >
                        <option value="">Onboarding email: All</option>
                        <option value="sent">Onboarding email: Sent</option>
                        <option value="not_sent">Onboarding email: Not sent</option>
                    </select>
                    <select
                        :value="props.filters.signed_up"
                        aria-label="Filter by sign-up"
                        :class="filterSelectClass"
                        @change="applyFilters({ signed_up: ($event.target as HTMLSelectElement).value as SignedUpFilter })"
                    >
                        <option value="">Signed up: All</option>
                        <option value="signed_up">Signed up: Yes</option>
                        <option value="not_signed_up">Signed up: No</option>
                    </select>
                    <select
                        :value="props.filters.stripe"
                        aria-label="Filter by Stripe connection"
                        :class="filterSelectClass"
                        @change="applyFilters({ stripe: ($event.target as HTMLSelectElement).value as StripeFilter })"
                    >
                        <option value="">Stripe: All</option>
                        <option value="connected">Stripe: Connected</option>
                        <option value="not_connected">Stripe: Not connected</option>
                    </select>
                    <select
                        :value="props.filters.availability"
                        aria-label="Filter by availability"
                        :class="filterSelectClass"
                        @change="applyFilters({ availability: ($event.target as HTMLSelectElement).value as AvailabilityFilter })"
                    >
                        <option value="">Availability: All</option>
                        <option value="added">Availability: Added</option>
                        <option value="not_added">Availability: Not added</option>
                    </select>
                    <select
                        :value="props.filters.low_availability"
                        aria-label="Filter by low availability"
                        :class="filterSelectClass"
                        @change="applyFilters({ low_availability: ($event.target as HTMLSelectElement).value as LowAvailabilityFilter })"
                    >
                        <option value="">Low availability: All</option>
                        <option value="low">Low availability: Yes</option>
                        <option value="not_low">Low availability: No</option>
                    </select>
                    <select
                        :value="props.filters.needs_leads"
                        aria-label="Filter by needs leads"
                        :class="filterSelectClass"
                        @change="applyFilters({ needs_leads: ($event.target as HTMLSelectElement).value as NeedsLeadsFilter })"
                    >
                        <option value="">Needs leads: All</option>
                        <option value="yes">Needs leads: Yes</option>
                        <option value="no">Needs leads: No</option>
                    </select>
                    <select
                        :value="props.filters.availability_status"
                        aria-label="Filter by Full / Available status"
                        :class="filterSelectClass"
                        @change="applyFilters({ availability_status: ($event.target as HTMLSelectElement).value as AvailabilityStatusFilter })"
                    >
                        <option value="">Capacity: All</option>
                        <option value="available">Capacity: Available</option>
                        <option value="full">Capacity: Full</option>
                    </select>
                    <Button v-if="hasActiveFilters" variant="ghost" size="sm" @click="clearFilters">
                        <X class="mr-2 h-4 w-4" />
                        Clear filters
                    </Button>
                </div>
            </div>

            <p class="-mt-2 text-sm text-muted-foreground">
                <template v-if="pagination.total > 0">
                    Showing {{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }} of {{ pagination.total }} instructors
                </template>
                <template v-else>
                    Showing 0 instructors
                </template>
            </p>

            <!-- Instructors Table -->
            <Card>
                <CardContent class="p-0">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Name</TableHead>
                                <TableHead title="Onboarding email · Signed up · Stripe · Availability">Setup</TableHead>
                                <TableHead>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-foreground"
                                        :title="`Diary slots added (open or booked) over the next ${props.lowAvailability.weeks} weeks`"
                                        @click="toggleSlotsSort"
                                    >
                                        Slots added
                                        <ArrowUp v-if="props.filters.sort_slots === 'asc'" class="h-3 w-3" />
                                        <ArrowDown v-else-if="props.filters.sort_slots === 'desc'" class="h-3 w-3" />
                                        <ArrowUpDown v-else class="h-3 w-3" />
                                    </button>
                                </TableHead>
                                <TableHead>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 whitespace-nowrap hover:text-foreground"
                                        title="Open slots ÷ total slots over the next 4 weeks. Needs leads = >10% available and 2+ open slots in the next 2 weeks."
                                        @click="toggleAvailabilitySort"
                                    >
                                        Availability (4 wks)
                                        <ArrowUp v-if="props.filters.sort_availability === 'asc'" class="h-3 w-3" />
                                        <ArrowDown v-else-if="props.filters.sort_availability === 'desc'" class="h-3 w-3" />
                                        <ArrowUpDown v-else class="h-3 w-3" />
                                    </button>
                                </TableHead>
                                <TableHead class="text-right">Pupils</TableHead>
                                <TableHead class="whitespace-nowrap">Last updated</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="instructor in props.instructors"
                                :key="instructor.id"
                                class="cursor-pointer hover:bg-muted/50"
                                @click="navigateToInstructor(instructor.id)"
                            >
                                <TableCell>
                                    <div class="flex items-center gap-3">
                                        <Avatar>
                                            <AvatarFallback>
                                                {{
                                                    getInitials(instructor.name)
                                                }}
                                            </AvatarFallback>
                                        </Avatar>
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2 font-semibold">
                                                {{ instructor.name }}
                                                <Badge
                                                    v-if="instructor.availability_status === 'full'"
                                                    variant="outline"
                                                    class="border-amber-500 bg-amber-50 text-amber-900"
                                                    :title="instructor.availability_status_notes || undefined"
                                                >
                                                    Temporarily deactivated (Full){{ instructor.availability_status_reason_label ? ` · ${instructor.availability_status_reason_label}` : '' }}
                                                </Badge>
                                                <Badge v-if="instructor.pending_deletion_on" variant="destructive">
                                                    Deleting {{ formatShortDate(instructor.pending_deletion_on) }}
                                                </Badge>
                                            </div>
                                            <div
                                                class="text-sm text-muted-foreground"
                                            >
                                                {{ instructor.email }}
                                            </div>
                                        </div>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            v-for="step in setupSteps(instructor)"
                                            :key="step.key"
                                            :title="step.title"
                                            :aria-label="step.title"
                                            class="inline-flex h-7 w-7 items-center justify-center rounded-md"
                                            :class="step.done
                                                ? 'bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-400'
                                                : 'bg-destructive/15 text-destructive'"
                                        >
                                            <component :is="step.icon" class="h-3.5 w-3.5" />
                                        </span>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="flex items-center gap-2 whitespace-nowrap" :title="slotsTitle(instructor)">
                                        <span class="font-medium tabular-nums">
                                            {{ instructor.total_available_slots }}
                                        </span>
                                        <Badge v-if="instructor.low_availability" variant="destructive">
                                            Low
                                        </Badge>
                                    </div>
                                </TableCell>
                                <TableCell>
                                    <div class="flex flex-col gap-0.5 whitespace-nowrap" :title="availabilityTitle(instructor)">
                                        <div class="flex items-center gap-2">
                                            <span class="font-medium tabular-nums">
                                                {{ instructor.availability_rate }}%
                                            </span>
                                            <Badge v-if="instructor.needs_leads" variant="default">
                                                Needs leads
                                            </Badge>
                                        </div>
                                        <span class="text-xs text-muted-foreground tabular-nums">
                                            {{ instructor.open_slots_4_weeks }} open · {{ instructor.booked_slots_4_weeks }} booked · {{ instructor.open_slots_2_weeks }} in 2w
                                        </span>
                                    </div>
                                </TableCell>
                                <TableCell class="text-right">
                                    <span class="font-medium tabular-nums">
                                        {{ instructor.pupils_count }}
                                    </span>
                                </TableCell>
                                <TableCell class="whitespace-nowrap">
                                    <span class="text-sm text-muted-foreground">
                                        {{ instructor.last_sync }}
                                    </span>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="props.instructors.length === 0">
                                <TableCell colspan="6" class="text-center">
                                    <div class="py-8 text-muted-foreground">
                                        No instructors found
                                    </div>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>

                    <div
                        v-if="pagination.last_page > 1"
                        class="flex flex-wrap items-center justify-between gap-2 border-t p-4"
                    >
                        <div class="text-sm text-muted-foreground">
                            Showing {{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }} of {{ pagination.total }}
                        </div>
                        <div class="flex items-center gap-2">
                            <Button
                                variant="outline"
                                size="sm"
                                :disabled="!pagination.prev_page_url"
                                @click="goToPage(pagination.prev_page_url)"
                            >
                                <ChevronLeft class="h-4 w-4" />
                                Previous
                            </Button>
                            <div class="text-sm">
                                Page {{ pagination.current_page }} of {{ pagination.last_page }}
                            </div>
                            <Button
                                variant="outline"
                                size="sm"
                                :disabled="!pagination.next_page_url"
                                @click="goToPage(pagination.next_page_url)"
                            >
                                Next
                                <ChevronRight class="h-4 w-4" />
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Add Instructor Sheet -->
        <AddInstructorSheet
            v-model:open="isAddSheetOpen"
            :form-options="props.formOptions"
            @instructor-created="isAddSheetOpen = false"
        />

        <!-- CSV Import Sheet -->
        <CsvImportSheet
            v-model:open="isCsvImportOpen"
            title="Import Instructors from CSV"
            description="Upload a CSV file to bulk-create instructor records. Download the template first to see the required format."
            import-url="/instructors/import-csv"
            @imported="handleCsvImported"
        />
    </AppLayout>
</template>

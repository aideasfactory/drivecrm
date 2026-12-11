<script setup lang="ts">
import { ref, watch, computed, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import axios from 'axios'
import {
    Plus,
    Trash2,
    Loader2,
    Calendar as CalendarIcon,
    Clock,
    Check,
    X,
    ChevronLeft,
    ChevronRight,
    Repeat,
    CalendarDays,
    CalendarRange,
    CalendarPlus,
    CalendarX,
    Pencil,
    BellRing,
    Move,
    Car,
    ClipboardCheck,
    User,
    Gauge,
    BookOpen,
    Flag,
    AlertTriangle,
    Save,
    PoundSterling,
    Archive,
    ExternalLink,
} from 'lucide-vue-next'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet'
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Skeleton } from '@/components/ui/skeleton'
import { Textarea } from '@/components/ui/textarea'
import { toast } from '@/components/ui/toast'
import WeeklyCalendarGrid from './Schedule/WeeklyCalendarGrid.vue'
import MonthlyCalendarGrid from './Schedule/MonthlyCalendarGrid.vue'
import AddBookingFromSlotSheet from './Schedule/AddBookingFromSlotSheet.vue'
import OfferSlotSheet from './Schedule/OfferSlotSheet.vue'
import type { CalendarEvent } from './Schedule/CalendarEventBlock.vue'
import { useCalendarNavigation } from '@/composables/useCalendarNavigation'
import { useRole } from '@/composables/useRole'
import {
    DIARY_START_MINUTES,
    DIARY_MAX_END_MINUTES,
} from '@/lib/diary-hours'
import { bankCalendarItem, cancellationReasons as cancellationReasonsRoute, updateTravelTime } from '@/actions/App/Http/Controllers/InstructorController'
import type { CalendarItemFormData, CalendarItemResponse, CancellationReasonOption, RecurrencePattern, ReflectiveLogData } from '@/types/instructor'

interface Props {
    instructorId: number
}

const props = defineProps<Props>()

const { isInstructor, isOwner } = useRole()

const HEAD_OFFICE_RESCHEDULE_ONLY_MESSAGE = 'This lesson can only be rearranged, to cancel please contact support.'

// ── Navigation ───────────────────────────────────────────
const {
    currentView,
    currentDay,
    weekDays,
    goToNextWeek,
    goToPreviousWeek,
    goToToday,
    goToNextDay,
    goToPreviousDay,
    monthDays,
    currentMonth,
    goToNextMonth,
    goToPreviousMonth,
    goToCurrentMonth,
    setView,
    rangeStartFormatted,
    rangeEndFormatted,
} = useCalendarNavigation()

const gridDays = computed(() => currentView.value === 'day' ? [currentDay.value] : weekDays.value)

// ── State ────────────────────────────────────────────────
const loading = ref(true)
const isCreateSheetOpen = ref(false)
const isEditSheetOpen = ref(false)
const isDeleteDialogOpen = ref(false)
const isEmptySlotActionsOpen = ref(false)
const isBookedSlotActionsOpen = ref(false)
const isRescheduleNoticeOpen = ref(false)
const isAddBookingSheetOpen = ref(false)
const isOfferSlotSheetOpen = ref(false)
const formLoading = ref(false)
const events = ref<CalendarEvent[]>([])
const deleteScope = ref<'single' | 'future'>('single')
/** What taking a booking out of the diary does: cancel it, or keep it in its booking to rebook later. */
const removalMode = ref<'cancel' | 'bank'>('cancel')
/** Reason picked when cancelling a booking (required for booking slots). */
const cancelReasonCode = ref('')
/** Optional details for the cancellation (required when the reason is "Other"). */
const cancelReason = ref('')
const cancellationReasons = ref<CancellationReasonOption[]>([])
const cancellationReasonsLoading = ref(false)

const cancellationReasonGroups: { key: CancellationReasonOption['cancelled_by']; label: string }[] = [
    { key: 'pupil', label: 'Pupil cancelled' },
    { key: 'instructor', label: 'Instructor cancelled' },
    { key: 'other', label: 'Other' },
]

// Map of backend items by ID for quick lookup
const itemsMap = ref<Map<number, CalendarItemResponse>>(new Map())

// ── Recurrence options ──────────────────────────────────
const recurrenceOptions: { value: RecurrencePattern; label: string }[] = [
    { value: 'none', label: 'Does not repeat' },
    { value: 'weekly', label: 'Weekly' },
    { value: 'biweekly', label: 'Every 2 weeks' },
    { value: 'monthly', label: 'Monthly' },
]

// ── Travel time options ─────────────────────────────────
const travelTimeOptions = [
    { value: 0, label: 'No travel time' },
    { value: 15, label: '15 minutes' },
    { value: 30, label: '30 minutes' },
    { value: 45, label: '45 minutes' },
    { value: 60, label: '1 hour' },
]

// ── Student list for practical test assignment ─────────
interface StudentOption {
    id: number
    name: string
}
const students = ref<StudentOption[]>([])
const studentsLoading = ref(false)
const selectedStudentId = ref<number | null>(null)

async function loadStudents() {
    studentsLoading.value = true
    try {
        const response = await axios.get(`/instructors/${props.instructorId}/pupils`, {
            params: { status: 'active' },
        })
        students.value = (response.data.pupils || []).map((p: any) => ({
            id: p.id,
            name: p.name ?? `${p.first_name ?? ''} ${p.last_name ?? ''}`.trim(),
        }))
    } catch {
        // Silently fail – dropdown will just be empty
    } finally {
        studentsLoading.value = false
    }
}

// ── Paid driving test: price from a 1-lesson package or a one-off price ──
interface TestPackageOption {
    id: number
    name: string
    total_price: string
    lessons_count: number
    active: boolean
}
const testPackages = ref<TestPackageOption[]>([])
const testPackagesLoading = ref(false)
const testPackageId = ref<number | null>(null)
const testOneOffPricePounds = ref<number | null>(null)

const testUsesOneOffPrice = computed(() => testOneOffPricePounds.value !== null && testOneOffPricePounds.value > 0)
const testChargesPupil = computed(() => !!selectedStudentId.value && (!!testPackageId.value || testUsesOneOffPrice.value))

async function loadTestPackages() {
    testPackagesLoading.value = true
    try {
        const response = await axios.get(`/instructors/${props.instructorId}/packages`)
        testPackages.value = (response.data.packages || []).filter(
            (pkg: TestPackageOption) => pkg.active && pkg.lessons_count === 1,
        )
    } catch {
        toast({ title: 'Failed to load packages', variant: 'destructive' })
    } finally {
        testPackagesLoading.value = false
    }
}

function resetTestCharge() {
    testPackageId.value = null
    testOneOffPricePounds.value = null
}

watch(testOneOffPricePounds, (value) => {
    if (value !== null && value > 0) {
        testPackageId.value = null
    }
})

watch(testPackageId, (value) => {
    if (value) {
        testOneOffPricePounds.value = null
    }
})

watch(selectedStudentId, (studentId) => {
    if (!studentId) {
        resetTestCharge()
    }
})

// ── Form state ───────────────────────────────────────────
const createForm = ref<CalendarItemFormData>({
    date: '',
    start_time: '',
    end_time: '',
    is_available: true,
    notes: '',
    unavailability_reason: '',
    recurrence_pattern: 'none',
    recurrence_end_date: '',
    travel_time_minutes: 30,
    is_practical_test: false,
})

const editForm = ref<{
    id: number
    date: string
    start_time: string
    end_time: string
    is_available: boolean
    notes: string
    unavailability_reason: string
    recurrence_pattern: RecurrencePattern
    recurrence_group_id: string | null
    item_type: string
    travel_time_minutes: number
}>({
    id: 0,
    date: '',
    start_time: '',
    end_time: '',
    is_available: true,
    notes: '',
    unavailability_reason: '',
    recurrence_pattern: 'none',
    recurrence_group_id: null,
    item_type: 'slot',
    travel_time_minutes: 0,
})

/** Whether the item being edited is part of a recurring series */
const editItemIsRecurring = computed(() => {
    return editForm.value.recurrence_pattern !== 'none' && editForm.value.recurrence_group_id !== null
})

/** Whether the item being edited is a travel-time block */
const editItemIsTravel = computed(() => {
    return editForm.value.item_type === 'travel'
})

/** Travel block options, plus the block's current length if it isn't a standard one. */
const travelBlockOptions = computed(() => {
    const current = editForm.value.travel_time_minutes
    if (travelTimeOptions.some((opt) => opt.value === current)) {
        return travelTimeOptions
    }

    return [...travelTimeOptions, { value: current, label: `${current} minutes (current)` }]
})

const travelTimeSaving = ref(false)

/** Owners: change the travel block's length, or remove it with 0. */
async function saveTravelTime(minutes: number) {
    travelTimeSaving.value = true
    try {
        await axios.put(
            updateTravelTime.url({ instructor: props.instructorId, calendarItem: editForm.value.id }),
            { travel_time_minutes: minutes },
        )

        toast({ title: minutes > 0 ? 'Travel time updated.' : 'Travel time removed.' })
        await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)

        isEditSheetOpen.value = false
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to update travel time'
        toast({ title: message, variant: 'destructive' })
    } finally {
        travelTimeSaving.value = false
    }
}

/** Whether the item being edited is a practical test slot */
const editItemIsPracticalTest = computed(() => {
    return editForm.value.item_type === 'practical_test'
})

/** Whether the item being edited is a completed lesson */
const editItemIsCompleted = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return item?.status === 'completed'
})

/** Whether the item being edited is a booked lesson */
const editItemIsBooked = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return item?.status === 'booked'
})

/** The three "active booking" statuses, all treated uniformly: the instructor
 *  can move them (date/time only) or delete them (which cancels the booking). */
const BOOKING_STATUSES = ['booked', 'reserved', 'draft']

/** Whether the item being edited is an active booking (booked / reserved /
 *  draft) — drives both the reschedule-only edit form and the cancel-with-reason
 *  delete flow. */
const editItemIsBooking = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return item ? BOOKING_STATUSES.includes(item.status as string) : false
})

/** Whether the booking being cancelled has been paid for — Head Office
 *  reviews it; nothing is refunded or paid out automatically. Never for
 *  cash lessons: nothing was paid through us. */
const editItemIsPaid = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return editItemIsBooking.value && item?.is_paid === true && item?.is_cash !== true
})

const selectedCancellationReason = computed(() =>
    cancellationReasons.value.find((reason) => reason.value === cancelReasonCode.value) ?? null,
)

/** A booking cancellation needs a reason, plus details when that reason requires them. */
const cancellationIsComplete = computed(() => {
    const reason = selectedCancellationReason.value
    return reason !== null && (!reason.details_required || cancelReason.value.trim() !== '')
})

/** Whether the booking being cancelled is still awaiting its first payment —
 *  the whole booking is cancelled, so there is no scope choice. */
const editItemAwaitingPayment = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return editItemIsBooking.value && item?.awaiting_payment === true
})

/** Whether the booking can be kept in its booking to rebook later instead of cancelled. */
const editItemCanBank = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return editItemIsBooking.value && item?.can_bank === true
})

/** Head Office booked it, so an instructor can only reschedule it; owners can still cancel. */
const editItemIsHeadOfficeRescheduleOnly = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return isInstructor.value && editItemIsBooking.value && item?.booked_by_head_office === true
})

/** The package the booking being removed belongs to. */
const editItemPackageName = computed(() => itemsMap.value.get(editForm.value.id)?.package_name ?? null)

/** Date and time of the booked lesson, for the actions dialog, e.g. "Friday 30 October 2026 · 08:00 – 10:00". */
const bookedSlotWhen = computed(() =>
    editForm.value.date
        ? `${formatDayLabel(new Date(`${editForm.value.date}T00:00:00`))} · ${editForm.value.start_time} – ${editForm.value.end_time}`
        : '',
)

/** Whether the dialog is keeping the booking to rebook later rather than cancelling it. */
const isBanking = computed(() => editItemIsBooking.value && removalMode.value === 'bank' && editItemCanBank.value)

/** Whether the item being edited is a provisional (clashing) lesson. */
const editItemIsProvisional = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return editItemIsBooking.value && item?.is_provisional === true
})

/** Whether the instructor booked the clash themselves, so they rearrange it (not the DRIVE team). */
const editItemProvisionalByInstructor = computed(() => {
    return itemsMap.value.get(editForm.value.id)?.provisional_handled_by === 'instructor'
})

/** Whether the edit form should be stripped down to reschedule-only (date/time
 *  only, no status / notes / reason). Applies to all active bookings the
 *  instructor can move but not re-purpose: booked (paid or weekly-already-paid),
 *  reserved (paying weekly) and draft (held, awaiting upfront payment). */
const editItemIsRescheduleOnly = computed(() => editItemIsBooking.value)

// ── Mileage state for completed lessons ────────────────
const mileageInput = ref<number | null>(null)
const mileageSaving = ref(false)
const editItemLessonId = ref<number | null>(null)
const editItemReflectiveLog = ref<ReflectiveLogData | null>(null)

// ── Time slot options (15-min increments, midnight-to-midnight) ───
const SLOT_DURATION_HOURS = 2
// Last 15-min start such that a 2-hour lesson still fits within HH:MM-storable end.
const MAX_START_MINUTES = DIARY_MAX_END_MINUTES - SLOT_DURATION_HOURS * 60
const startTimeOptions = computed(() => {
    const options: { value: string; label: string }[] = []
    for (let mins = DIARY_START_MINUTES; mins <= MAX_START_MINUTES; mins += 15) {
        const h = Math.floor(mins / 60)
        const m = mins % 60
        const time = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`
        options.push({ value: time, label: time })
    }
    return options
})

// ── Helpers ──────────────────────────────────────────────
/** Normalise "HH:MM:SS" or "HH:MM" → "HH:MM" */
const normaliseTime = (t: string): string => t.substring(0, 5)

const formatCurrency = (pence: number): string => {
    return new Intl.NumberFormat('en-GB', {
        style: 'currency',
        currency: 'GBP',
    }).format(pence / 100)
}

const timeToMinutes = (time: string): number => {
    const [h, m] = time.split(':').map(Number)
    return h * 60 + m
}

const minutesToTime = (minutes: number): string => {
    const h = Math.floor(minutes / 60) % 24
    const m = minutes % 60
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`
}

/** Calculate end time from start time (adds SLOT_DURATION_HOURS) */
function calcEndTime(startTime: string): string {
    const minutes = timeToMinutes(startTime)
    return minutesToTime(minutes + SLOT_DURATION_HOURS * 60)
}

// Length of the item open in the edit sheet. New slots default to 2 hours, but an
// existing item (e.g. an imported 1-hour lesson) keeps its own length when moved.
const editDurationMinutes = ref(SLOT_DURATION_HOURS * 60)

/** End time for the edited item: start + its own length, capped at the diary day end */
function calcEditEndTime(startTime: string): string {
    return minutesToTime(Math.min(timeToMinutes(startTime) + editDurationMinutes.value, DIARY_MAX_END_MINUTES))
}

/** Snap a time string to the nearest valid 15-minute start time */
function snapToStartOption(time: string): string {
    const minutes = timeToMinutes(time)
    // Round down to nearest 15-minute increment
    const snappedMinutes = Math.floor(minutes / 15) * 15
    // Clamp so a 2-hour slot's end_time stays storable as HH:MM (<= 23:59)
    const clamped = Math.max(DIARY_START_MINUTES, Math.min(snappedMinutes, MAX_START_MINUTES))
    return minutesToTime(clamped)
}

// Auto-calculate end time when start time changes
watch(() => createForm.value.start_time, (newStart) => {
    if (newStart) {
        if (createForm.value.is_practical_test) {
            // For practical tests: test is 1hr, show the full block time (prep + test + buffer)
            createForm.value.end_time = minutesToTime(timeToMinutes(newStart) + 60)
        } else {
            createForm.value.end_time = calcEndTime(newStart)
        }
    }
})

// When practical test checkbox changes, recalculate end time and reset student
watch(() => createForm.value.is_practical_test, (isPracticalTest) => {
    if (createForm.value.start_time) {
        if (isPracticalTest) {
            // Practical test: 1hr test appointment
            createForm.value.end_time = minutesToTime(timeToMinutes(createForm.value.start_time) + 60)
            createForm.value.is_available = false
            createForm.value.recurrence_pattern = 'none'
            createForm.value.recurrence_end_date = ''
            resetTestCharge()
            loadTestPackages()
        } else {
            // Regular slot: 2hr duration
            createForm.value.end_time = calcEndTime(createForm.value.start_time)
            createForm.value.is_available = true
            selectedStudentId.value = null
        }
    }
})

// When a student is selected for practical test, update notes with their name
watch(selectedStudentId, (studentId) => {
    if (studentId && createForm.value.is_practical_test) {
        const student = students.value.find(s => s.id === studentId)
        if (student) {
            createForm.value.notes = student.name
        }
    }
})

watch(() => editForm.value.start_time, (newStart) => {
    if (newStart) {
        editForm.value.end_time = calcEditEndTime(newStart)
    }
})

/** Convert backend item to grid event */
function toCalendarEvent(item: CalendarItemResponse): CalendarEvent {
    return {
        id: item.id,
        date: item.date,
        startTime: item.start_time,
        endTime: item.end_time,
        isAvailable: item.is_available,
        status: item.status,
        itemType: item.item_type ?? 'slot',
        travelTimeMinutes: item.travel_time_minutes ?? null,
        parentItemId: item.parent_item_id ?? null,
        studentName: item.student_name,
        isPaid: item.is_paid,
        isCash: item.is_cash ?? null,
        isAlternativePayment: item.is_alternative_payment ?? null,
        isProvisional: item.is_provisional ?? false,
        provisionalHandledBy: item.provisional_handled_by ?? null,
        amountPence: item.amount_pence ?? null,
        notes: item.notes,
        unavailabilityReason: item.unavailability_reason,
        recurrencePattern: item.recurrence_pattern ?? 'none',
        recurrenceGroupId: item.recurrence_group_id ?? null,
    }
}

/** Rebuild events array from itemsMap */
function rebuildEvents() {
    events.value = Array.from(itemsMap.value.values()).map(toCalendarEvent)
}

// ── Data loading ─────────────────────────────────────────
async function loadCalendarRange(startDate: string, endDate: string) {
    try {
        const response = await axios.get(
            `/instructors/${props.instructorId}/calendar`,
            { params: { start_date: startDate, end_date: endDate } },
        )

        const calendars = response.data.calendar || []
        const newItemsMap = new Map<number, CalendarItemResponse>()

        for (const cal of calendars) {
            for (const item of cal.items) {
                const calItem: CalendarItemResponse = {
                    id: item.id,
                    calendar_id: item.calendar_id ?? cal.id,
                    date: item.date ?? cal.date,
                    start_time: item.start_time,
                    end_time: item.end_time,
                    is_available: item.is_available,
                    status: item.status,
                    item_type: item.item_type ?? 'slot',
                    travel_time_minutes: item.travel_time_minutes ?? null,
                    parent_item_id: item.parent_item_id ?? null,
                    notes: item.notes ?? null,
                    unavailability_reason: item.unavailability_reason ?? null,
                    student_id: item.student_id ?? null,
                    student_name: item.student_name ?? null,
                    is_paid: item.is_paid ?? null,
                    is_cash: item.is_cash ?? null,
                    payment_method: item.payment_method ?? null,
                    is_alternative_payment: item.is_alternative_payment ?? null,
                    alternative_payment_allowed: item.alternative_payment_allowed ?? null,
                    can_confirm_alternative_payment: item.can_confirm_alternative_payment ?? null,
                    can_sign_off_with_alternative_payment: item.can_sign_off_with_alternative_payment ?? null,
                    can_mark_alternative_payment_paid: item.can_mark_alternative_payment_paid ?? null,
                    paid_by_alternative_method: item.paid_by_alternative_method ?? null,
                    is_late_cancellation: item.is_late_cancellation ?? null,
                    awaiting_payment: item.awaiting_payment ?? null,
                    is_provisional: item.is_provisional ?? false,
                    can_bank: item.can_bank ?? false,
                    booked_by_head_office: item.booked_by_head_office ?? false,
                    package_name: item.package_name ?? null,
                    provisional_handled_by: item.provisional_handled_by ?? null,
                    lesson_id: item.lesson_id ?? null,
                    order_id: item.order_id ?? null,
                    future_siblings_count: item.future_siblings_count ?? 0,
                    mileage: item.mileage ?? null,
                    amount_pence: item.amount_pence ?? null,
                    summary: item.summary ?? null,
                    reflective_log: item.reflective_log ?? null,
                    recurrence_pattern: item.recurrence_pattern ?? 'none',
                    recurrence_end_date: item.recurrence_end_date ?? null,
                    recurrence_group_id: item.recurrence_group_id ?? null,
                    has_open_offer: item.has_open_offer ?? false,
                }
                newItemsMap.set(item.id, calItem)
            }
        }

        reapplyPendingMoves(newItemsMap)
        itemsMap.value = newItemsMap
        rebuildEvents()
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to load calendar'
        toast({ title: message, variant: 'destructive' })
    } finally {
        loading.value = false
    }
}

// Reload when the active date range changes (covers both week and month nav)
watch(rangeStartFormatted, () => {
    loading.value = true
    loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
})

// Reload when switching views
watch(currentView, () => {
    loading.value = true
    loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
})

// ── View navigation helpers ─────────────────────────────
function goToPrevious() {
    if (currentView.value === 'day') {
        goToPreviousDay()
    } else if (currentView.value === 'week') {
        goToPreviousWeek()
    } else {
        goToPreviousMonth()
    }
}

function goToNext() {
    if (currentView.value === 'day') {
        goToNextDay()
    } else if (currentView.value === 'week') {
        goToNextWeek()
    } else {
        goToNextMonth()
    }
}

function goToNow() {
    if (currentView.value === 'month') {
        goToCurrentMonth()
    } else {
        goToToday()
    }
}

// ── Click on empty slot → open create sheet ──────────────
function handleSlotClick(date: string, time: string) {
    const startTime = snapToStartOption(time)

    createForm.value = {
        date,
        start_time: startTime,
        end_time: calcEndTime(startTime),
        is_available: true,
        notes: '',
        unavailability_reason: '',
        recurrence_pattern: 'none',
        recurrence_end_date: '',
        travel_time_minutes: 30,
        is_practical_test: false,
    }
    selectedStudentId.value = null
    resetTestCharge()
    isCreateSheetOpen.value = true
}

// ── Click on day in monthly view → open create sheet ─────
function handleDayClick(date: string) {
    createForm.value = {
        date,
        start_time: '08:00',
        end_time: '10:00',
        is_available: true,
        notes: '',
        unavailability_reason: '',
        travel_time_minutes: 30,
        is_practical_test: false,
    }
    selectedStudentId.value = null
    resetTestCharge()
    isCreateSheetOpen.value = true
}

// ── Create time slot ─────────────────────────────────────
async function handleCreateSubmit() {
    if (!createForm.value.date || !createForm.value.start_time || !createForm.value.end_time) {
        toast({ title: 'Please fill in all fields', variant: 'destructive' })
        return
    }

    if (createForm.value.end_time <= createForm.value.start_time) {
        toast({ title: 'End time must be after start time', variant: 'destructive' })
        return
    }

    formLoading.value = true
    try {
        const isPracticalTest = createForm.value.is_practical_test || false
        const travelMinutes = (!isPracticalTest && createForm.value.is_available) ? (createForm.value.travel_time_minutes || 0) : 0

        // For practical test: send the test appointment time (1hr slot)
        // Backend will expand to prep(1hr) + test(1hr) + buffer(30min)
        const startTime = createForm.value.start_time
        const endTime = isPracticalTest
            ? minutesToTime(timeToMinutes(startTime) + 60)
            : createForm.value.end_time

        const response = await axios.post(
            `/instructors/${props.instructorId}/calendar/items`,
            {
                date: createForm.value.date,
                start_time: startTime,
                end_time: endTime,
                is_available: isPracticalTest ? false : createForm.value.is_available,
                notes: createForm.value.notes || null,
                unavailability_reason: isPracticalTest ? null : (createForm.value.is_available ? null : createForm.value.unavailability_reason),
                recurrence_pattern: createForm.value.recurrence_pattern || 'none',
                recurrence_end_date: createForm.value.recurrence_end_date || null,
                travel_time_minutes: travelMinutes > 0 ? travelMinutes : null,
                is_practical_test: isPracticalTest,
                student_id: isPracticalTest ? selectedStudentId.value : null,
                ...(isPracticalTest && testChargesPupil.value
                    ? (testUsesOneOffPrice.value
                        ? { one_off_price_pence: Math.round((testOneOffPricePounds.value || 0) * 100) }
                        : { package_id: testPackageId.value })
                    : {}),
            },
        )

        const recurringCount = response.data.recurring_count
        const hasTravelItem = response.data.has_travel_item

        if (recurringCount && recurringCount > 1) {
            toast({ title: `${recurringCount} recurring time slots created!` })
            await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
        } else if (hasTravelItem) {
            // Reload to pick up both the slot and travel item
            toast({ title: 'Time slot with travel time added!' })
            await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
        } else if (isPracticalTest && response.data.payment_link_sent) {
            toast({ title: 'Driving test added. Payment link sent to the pupil.' })
            await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
        } else if (isPracticalTest) {
            toast({ title: 'Practical test slot added!' })
            await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
        } else {
            const newItem: CalendarItemResponse = response.data.calendar_item
            itemsMap.value.set(newItem.id, newItem)
            rebuildEvents()
            toast({ title: 'Time slot added successfully!' })
        }

        isCreateSheetOpen.value = false
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to add time slot'
        toast({ title: message, variant: 'destructive' })
    } finally {
        formLoading.value = false
    }
}

// ── Fill available slots (bulk) ──────────────────────────
const isFillSheetOpen = ref(false)
const fillLoading = ref(false)

const weekdayOptions = [
    { value: 1, label: 'Mon' },
    { value: 2, label: 'Tue' },
    { value: 3, label: 'Wed' },
    { value: 4, label: 'Thu' },
    { value: 5, label: 'Fri' },
    { value: 6, label: 'Sat' },
    { value: 7, label: 'Sun' },
]

const weeksOptions = Array.from({ length: 12 }, (_, i) => i + 1)

const fillForm = ref({
    start_date: '',
    weeks: 1,
    days: [1, 2, 3, 4, 5] as number[],
    day_start_time: '08:00',
    day_end_time: '18:00',
    travel_time_minutes: 30,
})

function openFillSheet() {
    const today = new Date()
    const yyyy = today.getFullYear()
    const mm = String(today.getMonth() + 1).padStart(2, '0')
    const dd = String(today.getDate()).padStart(2, '0')
    fillForm.value = {
        start_date: `${yyyy}-${mm}-${dd}`,
        weeks: 1,
        days: [1, 2, 3, 4, 5],
        day_start_time: '08:00',
        day_end_time: '18:00',
        travel_time_minutes: 30,
    }
    isFillSheetOpen.value = true
}

/** End-of-day options: must fit at least one 2-hour slot after the daily start */
const fillEndTimeOptions = computed(() => {
    const options: { value: string; label: string }[] = []
    const first = timeToMinutes(fillForm.value.day_start_time) + SLOT_DURATION_HOURS * 60
    for (let mins = first; mins <= DIARY_MAX_END_MINUTES; mins += 15) {
        const time = minutesToTime(mins)
        options.push({ value: time, label: time })
    }
    return options
})

// Keep the daily end time valid when the start time moves past it
watch(() => fillForm.value.day_start_time, (newStart) => {
    const minEnd = timeToMinutes(newStart) + SLOT_DURATION_HOURS * 60
    if (timeToMinutes(fillForm.value.day_end_time) < minEnd) {
        fillForm.value.day_end_time = minutesToTime(Math.min(minEnd, DIARY_MAX_END_MINUTES))
    }
})

/** The slot pattern a clash-free day would get, e.g. 08:00 – 10:00, 10:30 – 12:30 … */
const fillDayPreview = computed(() => {
    const slots: string[] = []
    const dayEnd = timeToMinutes(fillForm.value.day_end_time)
    let start = timeToMinutes(fillForm.value.day_start_time)
    while (start + SLOT_DURATION_HOURS * 60 <= dayEnd) {
        const end = start + SLOT_DURATION_HOURS * 60
        slots.push(`${minutesToTime(start)} – ${minutesToTime(end)}`)
        start = end + (fillForm.value.travel_time_minutes || 0)
    }
    return slots
})

const fillTotalDays = computed(() => fillForm.value.days.length * fillForm.value.weeks)

async function handleFillSubmit() {
    if (fillForm.value.days.length === 0) {
        toast({ title: 'Please select at least one day of the week', variant: 'destructive' })
        return
    }

    fillLoading.value = true
    try {
        const response = await axios.post(
            `/instructors/${props.instructorId}/calendar/fill-slots`,
            {
                start_date: fillForm.value.start_date,
                weeks: fillForm.value.weeks,
                days: fillForm.value.days,
                day_start_time: fillForm.value.day_start_time,
                day_end_time: fillForm.value.day_end_time,
                travel_time_minutes: fillForm.value.travel_time_minutes || null,
            },
        )

        const created = response.data.created_count
        const daysFilled = response.data.days_filled

        toast({
            title: created > 0
                ? `${created} time slot${created === 1 ? '' : 's'} added across ${daysFilled} day${daysFilled === 1 ? '' : 's'}!`
                : 'No free slots found — everything in that range clashes with existing diary items.',
        })

        await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
        isFillSheetOpen.value = false
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to fill time slots'
        toast({ title: message, variant: 'destructive' })
    } finally {
        fillLoading.value = false
    }
}

const actionSlot = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    if (!item) {
        return null
    }

    return {
        id: item.id,
        date: item.date,
        start_time: normaliseTime(item.start_time),
        end_time: normaliseTime(item.end_time),
    }
})

function isEmptyAvailabilityItem(item: CalendarItemResponse): boolean {
    const status = item.status
    return item.item_type === 'slot'
        && item.is_available
        && !item.lesson_id
        && (status === null || status === 'available' || status === '')
}

function populateEditForm(item: CalendarItemResponse) {
    const isSpecialType = item.item_type === 'travel' || item.item_type === 'practical_test'
    const startTime = isSpecialType
        ? normaliseTime(item.start_time)
        : snapToStartOption(normaliseTime(item.start_time))

    const itemDuration = timeToMinutes(normaliseTime(item.end_time)) - timeToMinutes(normaliseTime(item.start_time))
    editDurationMinutes.value = itemDuration > 0 ? itemDuration : SLOT_DURATION_HOURS * 60

    editForm.value = {
        id: item.id,
        date: item.date,
        start_time: startTime,
        end_time: isSpecialType ? normaliseTime(item.end_time) : calcEditEndTime(startTime),
        is_available: item.is_available,
        notes: item.notes ?? '',
        unavailability_reason: item.unavailability_reason ?? '',
        recurrence_pattern: item.recurrence_pattern ?? 'none',
        recurrence_group_id: item.recurrence_group_id ?? null,
        item_type: item.item_type ?? 'slot',
        travel_time_minutes: item.item_type === 'travel' ? Math.max(itemDuration, 0) : (item.travel_time_minutes ?? 0),
    }

    editItemLessonId.value = item.lesson_id ?? null
    mileageInput.value = item.mileage ?? null
    editItemReflectiveLog.value = item.reflective_log ?? null
}

// ── Click on event → action menu or edit sheet ───────────
function handleEventClick(event: CalendarEvent) {
    const item = itemsMap.value.get(event.id)
    if (!item) return

    populateEditForm(item)

    if (isEmptyAvailabilityItem(item)) {
        isEmptySlotActionsOpen.value = true
        return
    }

    if (BOOKING_STATUSES.includes(item.status as string)) {
        isBookedSlotActionsOpen.value = true
        return
    }

    isEditSheetOpen.value = true
}

function openEmptySlotEdit() {
    isEmptySlotActionsOpen.value = false
    isEditSheetOpen.value = true
}

function openEmptySlotDelete() {
    isEmptySlotActionsOpen.value = false
    openDeleteDialog()
}

function openAddBookingFromSlot() {
    isEmptySlotActionsOpen.value = false
    isAddBookingSheetOpen.value = true
}

function openOfferSlot() {
    isEmptySlotActionsOpen.value = false
    isOfferSlotSheetOpen.value = true
}

/**
 * The diary item being edited links to a named pupil's lesson, so it can be opened.
 * Drafts (awaiting first payment) are left out of the pupil's Lessons list, so there is nothing to open.
 */
const editItemCanOpenLesson = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return !!item?.lesson_id && !!item?.student_id && item.status !== 'draft'
})

const markingLessonPaid = ref(false)

const editItemCanMarkAltPaymentPaid = computed(() => {
    const item = itemsMap.value.get(editForm.value.id)
    return !!item?.lesson_id && !!item?.student_id && item.can_mark_alternative_payment_paid === true
})

async function markLessonPaidFromDiary() {
    const item = itemsMap.value.get(editForm.value.id)
    if (!item?.lesson_id || !item.student_id || markingLessonPaid.value) return

    markingLessonPaid.value = true
    try {
        const response = await axios.post(
            `/students/${item.student_id}/lessons/${item.lesson_id}/alternative-payment/mark-paid`,
        )
        toast({ title: response.data?.message || 'Lesson marked as paid.' })
        isBookedSlotActionsOpen.value = false
        await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
    } catch (error: any) {
        const message =
            error.response?.data?.errors?.lesson?.[0] ||
            error.response?.data?.message ||
            'Failed to mark lesson as paid'
        toast({ title: message, variant: 'destructive' })
    } finally {
        markingLessonPaid.value = false
    }
}

/** Open the lesson in the pupil's Lessons tab (details, summary and sign-off). */
function openLesson() {
    const item = itemsMap.value.get(editForm.value.id)
    if (!item?.lesson_id || !item.student_id) return

    isBookedSlotActionsOpen.value = false
    isEditSheetOpen.value = false
    router.visit(`/instructors/${props.instructorId}`, {
        data: { tab: 'student', student: item.student_id, subtab: 'lessons', lesson: item.lesson_id },
    })
}

function openBookedSlotMove() {
    isBookedSlotActionsOpen.value = false
    isRescheduleNoticeOpen.value = false
    isEditSheetOpen.value = true
}

function openRescheduleNotice() {
    isBookedSlotActionsOpen.value = false
    isRescheduleNoticeOpen.value = true
}

function openBookedSlotDelete() {
    isBookedSlotActionsOpen.value = false
    openDeleteDialog()
}

function openBookedSlotBank() {
    isBookedSlotActionsOpen.value = false
    openDeleteDialog('bank')
}

// ── Edit time slot ───────────────────────────────────────
async function handleEditSubmit() {
    // Bookings (booked / reserved / draft) are reschedule-only: editing them is a
    // move, not a generic update. Route through the same flow the drag uses so the
    // admin gets the "move just this one / and the future lessons" prompt and the
    // linked lesson, future siblings and travel block all follow correctly.
    if (editItemIsBooking.value) {
        const item = itemsMap.value.get(editForm.value.id)
        const dateTimeChanged = !!item && (
            item.date !== editForm.value.date
            || normaliseTime(item.start_time) !== editForm.value.start_time
            || normaliseTime(item.end_time) !== editForm.value.end_time
        )

        isEditSheetOpen.value = false

        if (dateTimeChanged) {
            await handleEventMove(
                editForm.value.id,
                editForm.value.date,
                editForm.value.start_time,
                editForm.value.end_time,
            )
        }

        return
    }

    formLoading.value = true
    try {
        const travelMinutes = editForm.value.is_available ? (editForm.value.travel_time_minutes || 0) : 0

        const response = await axios.put(
            `/instructors/${props.instructorId}/calendar/items/${editForm.value.id}`,
            {
                date: editForm.value.date,
                start_time: editForm.value.start_time,
                end_time: editForm.value.end_time,
                is_available: editForm.value.is_available,
                notes: editForm.value.notes || null,
                unavailability_reason: editForm.value.is_available ? null : editForm.value.unavailability_reason,
                travel_time_minutes: travelMinutes,
            },
        )

        // Reload full calendar to pick up any travel item changes
        toast({ title: 'Time slot updated successfully!' })
        await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)

        isEditSheetOpen.value = false
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to update time slot'
        toast({ title: message, variant: 'destructive' })
    } finally {
        formLoading.value = false
    }
}

// ── Drag-and-drop move ───────────────────────────────────
const pendingBulkMove = ref<{
    eventId: number
    oldItem: CalendarItemResponse
    newDate: string
    newStartTime: string
    newEndTime: string
    isAvailable: boolean
    siblingsCount: number
} | null>(null)

const pendingLessonMove = ref<{
    eventId: number
    oldItem: CalendarItemResponse
    newDate: string
    newStartTime: string
    newEndTime: string
} | null>(null)

/**
 * A reload can land while a move dialog is still open (e.g. the refresh after an
 * earlier move). Keep the unconfirmed move on screen and refresh what Cancel restores.
 */
function reapplyPendingMoves(map: Map<number, CalendarItemResponse>) {
    for (const pending of [pendingLessonMove.value, pendingBulkMove.value]) {
        const freshItem = pending ? map.get(pending.eventId) : undefined
        if (!pending || !freshItem) continue

        pending.oldItem = { ...freshItem }
        freshItem.date = pending.newDate
        freshItem.start_time = pending.newStartTime
        freshItem.end_time = pending.newEndTime
    }
}

function formatMoveSlot(date: string, time: string): string {
    const weekdayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
    const d = new Date(`${date}T00:00:00`)
    return `${weekdayNames[d.getDay()]} ${d.getDate()} ${shortMonthNames[d.getMonth()]} ${normaliseTime(time)}`
}

function handleEventDrag(eventId: number, newDate: string, newStartTime: string, newEndTime: string) {
    return handleEventMove(eventId, newDate, newStartTime, newEndTime, true)
}

async function handleEventMove(eventId: number, newDate: string, newStartTime: string, newEndTime: string, confirmLearnerNotice = false) {
    const item = itemsMap.value.get(eventId)
    if (!item) return

    // Don't allow dragging travel or practical test items
    if (item.item_type === 'travel' || item.item_type === 'practical_test') return

    // Optimistically update
    const oldItem = { ...item }
    item.date = newDate
    item.start_time = newStartTime
    item.end_time = newEndTime
    rebuildEvents()

    if (confirmLearnerNotice && (item.lesson_id || item.student_name)) {
        pendingLessonMove.value = {
            eventId,
            oldItem: oldItem as CalendarItemResponse,
            newDate,
            newStartTime,
            newEndTime,
        }
        return
    }

    await continueMove(eventId, oldItem as CalendarItemResponse, newDate, newStartTime, newEndTime)
}

async function confirmLessonMove() {
    const pending = pendingLessonMove.value
    if (!pending) return

    pendingLessonMove.value = null

    await continueMove(pending.eventId, pending.oldItem, pending.newDate, pending.newStartTime, pending.newEndTime)
}

function cancelLessonMove() {
    const pending = pendingLessonMove.value
    if (!pending) return

    itemsMap.value.set(pending.eventId, pending.oldItem)
    rebuildEvents()

    pendingLessonMove.value = null
}

async function continueMove(eventId: number, oldItem: CalendarItemResponse, newDate: string, newStartTime: string, newEndTime: string) {
    const item = itemsMap.value.get(eventId)
    if (!item) return

    // If this lesson has future siblings in the same booking, prompt the admin
    // before committing — they can choose to move just this one or all of them.
    if (item.lesson_id && item.future_siblings_count > 0) {
        pendingBulkMove.value = {
            eventId,
            oldItem: oldItem as CalendarItemResponse,
            newDate,
            newStartTime,
            newEndTime,
            isAvailable: item.is_available,
            siblingsCount: item.future_siblings_count,
        }
        return
    }

    await commitMove(eventId, oldItem as CalendarItemResponse, newDate, newStartTime, newEndTime, item.is_available, false)
}

async function commitMove(
    eventId: number,
    oldItem: CalendarItemResponse,
    newDate: string,
    newStartTime: string,
    newEndTime: string,
    isAvailable: boolean,
    applyToFutureInOrder: boolean,
) {
    try {
        const response = await axios.put(
            `/instructors/${props.instructorId}/calendar/items/${eventId}`,
            {
                date: newDate,
                start_time: newStartTime,
                end_time: newEndTime,
                is_available: isAvailable,
                apply_to_future_in_order: applyToFutureInOrder,
            },
        )

        const movedCount = response.data?.moved_count
        const message = applyToFutureInOrder && movedCount
            ? `${movedCount} lessons rescheduled. Student and instructor will be notified.`
            : 'Time slot moved successfully! Student will be notified.'

        toast({ title: message })
        await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
    } catch (error: any) {
        // Revert on error
        itemsMap.value.set(eventId, oldItem)
        rebuildEvents()

        const message = error.response?.data?.message || 'Failed to move time slot'
        toast({ title: message, variant: 'destructive' })
    }
}

async function confirmBulkMove(applyToFuture: boolean) {
    const pending = pendingBulkMove.value
    if (!pending) return

    pendingBulkMove.value = null

    await commitMove(
        pending.eventId,
        pending.oldItem,
        pending.newDate,
        pending.newStartTime,
        pending.newEndTime,
        pending.isAvailable,
        applyToFuture,
    )
}

function cancelBulkMove() {
    const pending = pendingBulkMove.value
    if (!pending) return

    // Revert the optimistic update
    itemsMap.value.set(pending.eventId, pending.oldItem)
    rebuildEvents()

    pendingBulkMove.value = null
}

// ── Delete time slot ─────────────────────────────────────
function openDeleteDialog(mode?: 'cancel' | 'bank' | Event) {
    if (mode !== 'bank' && editItemIsHeadOfficeRescheduleOnly.value) {
        openRescheduleNotice()
        return
    }

    isEditSheetOpen.value = false
    // Also bound straight to @click, where the first argument is the click event.
    removalMode.value = mode === 'bank' ? 'bank' : 'cancel'
    deleteScope.value = 'single'
    cancelReasonCode.value = ''
    cancelReason.value = ''
    isDeleteDialogOpen.value = true

    if (editItemIsBooking.value && cancellationReasons.value.length === 0) {
        loadCancellationReasons()
    }
}

async function loadCancellationReasons() {
    cancellationReasonsLoading.value = true
    try {
        const response = await axios.get(cancellationReasonsRoute.url(props.instructorId))
        cancellationReasons.value = Array.isArray(response.data?.data) ? response.data.data : []
    } catch {
        toast({ title: 'Failed to load cancellation reasons', variant: 'destructive' })
    } finally {
        cancellationReasonsLoading.value = false
    }
}

async function handleDelete() {
    const isBooking = editItemIsBooking.value

    // A booking cancellation must explain why.
    if (isBooking && !cancellationIsComplete.value) {
        toast({ title: 'Please choose a reason (and add details for "Other").', variant: 'destructive' })
        return
    }

    if (isBanking.value) {
        await handleBank()
        return
    }

    formLoading.value = true
    try {
        // For bookings "future" means this + all future lessons in the booking;
        // for availability slots it keeps its recurrence meaning.
        const scopeParam = deleteScope.value === 'future' && (isBooking || editItemIsRecurring.value) ? 'future' : 'single'

        await axios.delete(
            `/instructors/${props.instructorId}/calendar/items/${editForm.value.id}`,
            {
                params: { scope: scopeParam },
                data: isBooking
                    ? {
                        scope: scopeParam,
                        reason_code: cancelReasonCode.value,
                        reason: cancelReason.value.trim(),
                    }
                    : undefined,
            },
        )

        // Always reload to pick up travel item deletions
        if (isBooking) {
            toast({
                title: editItemIsPaid.value
                    ? 'Booking cancelled. The student and Head Office have been notified.'
                    : 'Booking cancelled. The student has been notified.',
            })
        } else {
            toast({ title: scopeParam === 'future' ? 'Recurring time slots removed successfully!' : 'Time slot removed successfully!' })
        }
        await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)

        isDeleteDialogOpen.value = false
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to delete time slot'
        toast({ title: message, variant: 'destructive' })
    } finally {
        formLoading.value = false
    }
}

/** Take the booking out of the diary but keep it in its booking to rebook later. */
async function handleBank() {
    formLoading.value = true
    try {
        const response = await axios.post(
            bankCalendarItem.url({ instructor: props.instructorId, calendarItem: editForm.value.id }),
            {
                scope: deleteScope.value,
                reason_code: cancelReasonCode.value,
                reason: cancelReason.value.trim(),
            },
        )

        toast({ title: response.data?.message ?? 'Lesson kept in the booking to rebook later.' })
        await loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)

        isDeleteDialogOpen.value = false
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to take the lesson out of the diary'
        toast({ title: message, variant: 'destructive' })
    } finally {
        formLoading.value = false
    }
}

// ── Navigation label ────────────────────────────────────
const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
const shortMonthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']

function formatDayLabel(date: Date): string {
    const weekdayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']
    return `${weekdayNames[date.getDay()]} ${date.getDate()} ${monthNames[date.getMonth()]} ${date.getFullYear()}`
}

function formatWeekLabel(days: Date[]): string {
    if (days.length === 0) return ''
    const first = days[0]
    const last = days[days.length - 1]

    if (first.getMonth() === last.getMonth()) {
        return `${first.getDate()} - ${last.getDate()} ${shortMonthNames[first.getMonth()]} ${first.getFullYear()}`
    }
    return `${first.getDate()} ${shortMonthNames[first.getMonth()]} - ${last.getDate()} ${shortMonthNames[last.getMonth()]} ${first.getFullYear()}`
}

function formatMonthLabel(date: Date): string {
    return `${monthNames[date.getMonth()]} ${date.getFullYear()}`
}

const viewLabel = computed(() => {
    if (currentView.value === 'day') {
        return formatDayLabel(currentDay.value)
    }

    if (currentView.value === 'week') {
        return formatWeekLabel(weekDays.value)
    }

    return formatMonthLabel(currentMonth.value)
})

// ── Save mileage for completed lesson ───────────────────
async function handleSaveMileage() {
    if (!editItemLessonId.value) return

    mileageSaving.value = true
    try {
        await axios.patch(
            `/instructors/${props.instructorId}/lessons/${editItemLessonId.value}/mileage`,
            { mileage: mileageInput.value },
        )

        // Update the local item data
        const item = itemsMap.value.get(editForm.value.id)
        if (item) {
            item.mileage = mileageInput.value
        }

        toast({ title: 'Mileage saved successfully!' })
    } catch (error: any) {
        const message = error.response?.data?.message || 'Failed to save mileage'
        toast({ title: message, variant: 'destructive' })
    } finally {
        mileageSaving.value = false
    }
}

// ── Mount ────────────────────────────────────────────────
onMounted(() => {
    loading.value = true
    loadCalendarRange(rangeStartFormatted.value, rangeEndFormatted.value)
    loadStudents()
})
</script>

<template>
    <div class="flex flex-col gap-6">

        <!-- Navigation + Calendar Grid -->
        <Card class="!pb-6 !pt-0">
            <!-- Navigation Bar -->
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border px-4 py-3">
                <div class="flex items-center gap-2">
                    <Button variant="outline" size="icon" @click="goToPrevious">
                        <ChevronLeft class="h-4 w-4" />
                    </Button>
                    <Button variant="outline" size="sm" @click="goToNow">
                        Today
                    </Button>
                    <Button variant="outline" size="icon" @click="goToNext">
                        <ChevronRight class="h-4 w-4" />
                    </Button>
                    <Button variant="outline" size="sm" @click="openFillSheet">
                        <CalendarPlus class="mr-1.5 h-4 w-4" />
                        Fill Slots
                    </Button>
                </div>

                <span class="text-sm font-medium text-foreground">
                    {{ viewLabel }}
                </span>

                <!-- View Toggle -->
                <div class="flex items-center gap-1 rounded-md border border-border p-0.5">
                    <Button
                        variant="ghost"
                        size="sm"
                        :class="currentView === 'day' ? 'bg-muted' : ''"
                        @click="setView('day')"
                    >
                        <CalendarIcon class="mr-1.5 h-4 w-4" />
                        Daily
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        :class="currentView === 'week' ? 'bg-muted' : ''"
                        @click="setView('week')"
                    >
                        <CalendarDays class="mr-1.5 h-4 w-4" />
                        Weekly
                    </Button>
                    <Button
                        variant="ghost"
                        size="sm"
                        :class="currentView === 'month' ? 'bg-muted' : ''"
                        @click="setView('month')"
                    >
                        <CalendarRange class="mr-1.5 h-4 w-4" />
                        Monthly
                    </Button>
                </div>
            </div>

            <!-- Calendar Grid -->
            <CardContent class="p-0">
                <div v-if="loading" class="space-y-4 p-6">
                    <Skeleton class="h-8 w-full" />
                    <Skeleton class="h-[500px] w-full" />
                </div>

                <!-- Today / Weekly diary grid -->
                <div v-else-if="currentView === 'day' || currentView === 'week'" class="overflow-x-auto">
                    <div :class="currentView === 'week' ? 'min-w-[700px]' : ''">
                        <WeeklyCalendarGrid
                            :key="currentView"
                            :week-days="gridDays"
                            :events="events"
                            @click-slot="handleSlotClick"
                            @event-click="handleEventClick"
                            @event-move="handleEventDrag"
                        />
                    </div>
                </div>

                <!-- Monthly View -->
                <div v-else>
                    <MonthlyCalendarGrid
                        :month-days="monthDays"
                        :current-month="currentMonth"
                        :events="events"
                        @click-day="handleDayClick"
                        @event-click="handleEventClick"
                    />
                </div>
            </CardContent>
        </Card>

        <!-- Create Time Slot Sheet -->
        <Sheet v-model:open="isCreateSheetOpen">
            <SheetContent side="right">
                <SheetHeader>
                    <SheetTitle class="flex items-center gap-2">
                        <Clock class="h-5 w-5" />
                        Add Time Slot
                    </SheetTitle>
                </SheetHeader>

                <form @submit.prevent="handleCreateSubmit" class="mt-6 flex-1 space-y-6 overflow-y-auto px-6 py-4">
                    <div class="space-y-2">
                        <Label for="create-date">Date</Label>
                        <Input
                            id="create-date"
                            v-model="createForm.date"
                            type="date"
                            required
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="create-start">Start Time</Label>
                        <select
                            id="create-start"
                            v-model="createForm.start_time"
                            required
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option value="" disabled>Select start time</option>
                            <option
                                v-for="opt in startTimeOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <Label>End Time</Label>
                        <div class="flex h-10 w-full items-center rounded-md border border-input bg-muted/50 px-3 text-sm text-muted-foreground">
                            {{ createForm.end_time || '—' }}
                        </div>
                    </div>

                    <!-- Practical Test Checkbox -->
                    <div class="space-y-2">
                        <label class="flex cursor-pointer items-center gap-2">
                            <input
                                type="checkbox"
                                v-model="createForm.is_practical_test"
                                class="h-4 w-4 rounded border-input text-teal-600 focus:ring-teal-500"
                            />
                            <span class="flex items-center gap-1.5 text-sm font-medium">
                                <ClipboardCheck class="h-4 w-4 text-teal-600" />
                                Practical Test
                            </span>
                        </label>
                        <p v-if="createForm.is_practical_test && createForm.start_time" class="rounded-md border border-teal-200 bg-teal-50 p-3 text-xs text-teal-800 dark:border-teal-800 dark:bg-teal-900/20 dark:text-teal-300">
                            This will block a <strong>2.5 hour</strong> window:<br />
                            <span class="mt-1 inline-block">
                                {{ minutesToTime(timeToMinutes(createForm.start_time) - 60) }} - {{ createForm.start_time }} <span class="text-teal-600 dark:text-teal-400">(1hr prep)</span><br />
                                {{ createForm.start_time }} - {{ createForm.end_time }} <span class="text-teal-600 dark:text-teal-400">(1hr test)</span><br />
                                {{ createForm.end_time }} - {{ minutesToTime(timeToMinutes(createForm.end_time) + 30) }} <span class="text-teal-600 dark:text-teal-400">(30min buffer)</span>
                            </span>
                        </p>
                    </div>

                    <!-- Assign Student (only shown for practical tests) -->
                    <div v-if="createForm.is_practical_test" class="space-y-2">
                        <Label for="create-student">
                            <span class="flex items-center gap-1.5">
                                <User class="h-4 w-4" />
                                Assign Student
                            </span>
                        </Label>
                        <select
                            id="create-student"
                            v-model.number="selectedStudentId"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option :value="null">— No student assigned —</option>
                            <option
                                v-for="student in students"
                                :key="student.id"
                                :value="student.id"
                            >
                                {{ student.name }}
                            </option>
                        </select>
                        <p class="text-xs text-muted-foreground">
                            Student name will be added to the notes field.
                        </p>
                    </div>

                    <!-- Charge the pupil (practical tests with a student only) -->
                    <div v-if="createForm.is_practical_test && selectedStudentId" class="space-y-3 rounded-md border p-3">
                        <div>
                            <p class="flex items-center gap-1.5 text-sm font-medium">
                                <PoundSterling class="h-4 w-4" />
                                Charge the pupil (optional)
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Pick a single-lesson package or enter a one-off price. The pupil is emailed a payment link to
                                pay in full (plus booking and digital fees). Leave both empty to add the test without a charge.
                            </p>
                        </div>

                        <div class="space-y-2">
                            <Label for="create-test-package">Existing package</Label>
                            <select
                                id="create-test-package"
                                v-model="testPackageId"
                                :disabled="testPackagesLoading || testUsesOneOffPrice"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option :value="null">
                                    {{ testPackages.length || testPackagesLoading ? 'Select a package...' : 'No single-lesson packages' }}
                                </option>
                                <option v-for="pkg in testPackages" :key="pkg.id" :value="pkg.id">
                                    {{ pkg.name }} — {{ pkg.total_price }} incl. fees
                                </option>
                            </select>
                        </div>

                        <div class="space-y-2">
                            <Label for="create-test-one-off">Or one-off price (£)</Label>
                            <Input
                                id="create-test-one-off"
                                v-model.number="testOneOffPricePounds"
                                type="number"
                                min="0.01"
                                step="0.01"
                                placeholder="e.g. 75.00"
                                :disabled="!!testPackageId"
                            />
                        </div>
                    </div>

                    <!-- Travel Time (only shown when available and not practical test) -->
                    <div v-if="createForm.is_available && !createForm.is_practical_test" class="space-y-2">
                        <Label for="create-travel">
                            <span class="flex items-center gap-1.5">
                                <Car class="h-4 w-4" />
                                Travel Time After Lesson
                            </span>
                        </Label>
                        <select
                            id="create-travel"
                            v-model.number="createForm.travel_time_minutes"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option
                                v-for="opt in travelTimeOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <p v-if="createForm.travel_time_minutes && createForm.travel_time_minutes > 0 && createForm.end_time" class="text-xs text-muted-foreground">
                            Travel block: {{ createForm.end_time }} - {{ minutesToTime(timeToMinutes(createForm.end_time) + (createForm.travel_time_minutes || 0)) }}
                        </p>
                    </div>

                    <!-- Recurrence Pattern (hidden for practical tests) -->
                    <div v-if="!createForm.is_practical_test" class="space-y-2">
                        <Label for="create-recurrence">
                            <span class="flex items-center gap-1.5">
                                <Repeat class="h-4 w-4" />
                                Repeat
                            </span>
                        </Label>
                        <select
                            id="create-recurrence"
                            v-model="createForm.recurrence_pattern"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option
                                v-for="opt in recurrenceOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <!-- Recurrence End Date (shown only when repeating) -->
                    <div v-if="createForm.recurrence_pattern && createForm.recurrence_pattern !== 'none'" class="space-y-2">
                        <Label for="create-recurrence-end">Repeat Until</Label>
                        <Input
                            id="create-recurrence-end"
                            v-model="createForm.recurrence_end_date"
                            type="date"
                            placeholder="Leave empty for 6 months"
                        />
                        <p class="text-xs text-muted-foreground">
                            Leave empty to repeat for 6 months
                        </p>
                    </div>

                    <!-- Status Toggle (hidden for practical tests - always unavailable) -->
                    <div v-if="!createForm.is_practical_test" class="space-y-2">
                        <Label>Status</Label>
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                :variant="createForm.is_available ? 'default' : 'outline'"
                                class="flex-1"
                                @click="createForm.is_available = true"
                            >
                                <Check class="mr-2 h-4 w-4" />
                                Available
                            </Button>
                            <Button
                                type="button"
                                :variant="!createForm.is_available ? 'destructive' : 'outline'"
                                class="flex-1"
                                @click="createForm.is_available = false"
                            >
                                <X class="mr-2 h-4 w-4" />
                                Unavailable
                            </Button>
                        </div>
                    </div>

                    <!-- Notes Field (hidden for practical tests since student dropdown populates it) -->
                    <div v-if="!createForm.is_practical_test" class="space-y-2">
                        <Label for="create-notes">Notes</Label>
                        <textarea
                            id="create-notes"
                            v-model="createForm.notes"
                            placeholder="Add any notes about this time slot (optional)"
                            class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            maxlength="1000"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ createForm.notes?.length || 0 }}/1000 characters
                        </p>
                    </div>

                    <!-- Unavailability Reason Field (shown only when unavailable and NOT a practical test) -->
                    <div v-if="!createForm.is_available && !createForm.is_practical_test" class="space-y-2">
                        <Label for="create-unavailability-reason">Unavailability Reason</Label>
                        <textarea
                            id="create-unavailability-reason"
                            v-model="createForm.unavailability_reason"
                            placeholder="Why is this slot unavailable? (optional)"
                            class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            maxlength="500"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ createForm.unavailability_reason?.length || 0 }}/500 characters
                        </p>
                    </div>

                    <Button
                        type="submit"
                        :disabled="formLoading"
                        class="w-full min-w-[120px]"
                    >
                        <Loader2 v-if="formLoading" class="mr-2 h-4 w-4 animate-spin" />
                        <Plus v-else class="mr-2 h-4 w-4" />
                        {{ createForm.is_practical_test ? (testChargesPupil ? 'Add Test & Send Payment Link' : 'Add Practical Test') : (createForm.recurrence_pattern && createForm.recurrence_pattern !== 'none' ? 'Add Recurring Slots' : 'Add Time Slot') }}
                    </Button>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Fill Available Slots Sheet -->
        <Sheet v-model:open="isFillSheetOpen">
            <SheetContent side="right">
                <SheetHeader>
                    <SheetTitle class="flex items-center gap-2">
                        <CalendarPlus class="h-5 w-5" />
                        Fill Available Time Slots
                    </SheetTitle>
                </SheetHeader>

                <form @submit.prevent="handleFillSubmit" class="mt-6 flex-1 space-y-6 overflow-y-auto px-6 py-4">
                    <p class="text-sm text-muted-foreground">
                        Bulk-add available 2-hour lesson slots across the days you pick.
                        Anything that clashes with existing diary items is skipped automatically.
                    </p>

                    <div class="space-y-2">
                        <Label for="fill-start-date">Start Date</Label>
                        <Input
                            id="fill-start-date"
                            v-model="fillForm.start_date"
                            type="date"
                            required
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="fill-weeks">
                            <span class="flex items-center gap-1.5">
                                <Repeat class="h-4 w-4" />
                                Number of Weeks
                            </span>
                        </Label>
                        <select
                            id="fill-weeks"
                            v-model.number="fillForm.weeks"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option v-for="weekCount in weeksOptions" :key="weekCount" :value="weekCount">
                                {{ weekCount }} {{ weekCount === 1 ? 'week' : 'weeks' }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <Label>Days of the Week</Label>
                        <div class="grid grid-cols-4 gap-2">
                            <label
                                v-for="day in weekdayOptions"
                                :key="day.value"
                                class="flex cursor-pointer items-center gap-2 rounded-md border border-input px-3 py-2 text-sm"
                                :class="fillForm.days.includes(day.value) ? 'border-primary bg-primary/5 font-medium' : 'text-muted-foreground'"
                            >
                                <input
                                    type="checkbox"
                                    :value="day.value"
                                    v-model="fillForm.days"
                                    class="h-4 w-4 rounded border-input"
                                />
                                {{ day.label }}
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <Label for="fill-day-start">Daily Start Time</Label>
                            <select
                                id="fill-day-start"
                                v-model="fillForm.day_start_time"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option v-for="opt in startTimeOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <Label for="fill-day-end">Fill Until</Label>
                            <select
                                id="fill-day-end"
                                v-model="fillForm.day_end_time"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option v-for="opt in fillEndTimeOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <Label for="fill-travel">
                            <span class="flex items-center gap-1.5">
                                <Car class="h-4 w-4" />
                                Travel Time After Each Lesson
                            </span>
                        </Label>
                        <select
                            id="fill-travel"
                            v-model.number="fillForm.travel_time_minutes"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option v-for="opt in travelTimeOptions" :key="opt.value" :value="opt.value">
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div v-if="fillDayPreview.length > 0" class="rounded-md border bg-muted/50 p-3 text-xs">
                        <p class="font-medium">
                            Up to {{ fillDayPreview.length }} slot{{ fillDayPreview.length === 1 ? '' : 's' }} per day,
                            across {{ fillTotalDays }} day{{ fillTotalDays === 1 ? '' : 's' }}:
                        </p>
                        <p class="mt-1 text-muted-foreground">
                            {{ fillDayPreview.join(', ') }}
                        </p>
                        <p class="mt-2 text-muted-foreground">
                            Days with existing bookings may get fewer slots — clashes are skipped.
                        </p>
                    </div>

                    <Button
                        type="submit"
                        :disabled="fillLoading || fillForm.days.length === 0"
                        class="w-full min-w-[120px]"
                    >
                        <Loader2 v-if="fillLoading" class="mr-2 h-4 w-4 animate-spin" />
                        <CalendarPlus v-else class="mr-2 h-4 w-4" />
                        Fill Available Slots
                    </Button>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Edit Time Slot Sheet -->
        <Sheet v-model:open="isEditSheetOpen">
            <SheetContent side="right">
                <SheetHeader>
                    <SheetTitle class="flex items-center gap-2">
                        <Car v-if="editItemIsTravel" class="h-5 w-5" />
                        <ClipboardCheck v-else-if="editItemIsPracticalTest" class="h-5 w-5 text-teal-600" />
                        <Flag v-else-if="editItemIsCompleted" class="h-5 w-5 text-green-600" />
                        <Clock v-else class="h-5 w-5" />
                        {{ editItemIsTravel ? 'Travel Time' : editItemIsPracticalTest ? 'Practical Test' : editItemIsCompleted ? 'Completed Lesson' : 'Edit Time Slot' }}
                        <span v-if="editItemIsRecurring" class="ml-auto flex items-center gap-1 text-xs font-normal text-muted-foreground">
                            <Repeat class="h-3.5 w-3.5" />
                            Recurring
                        </span>
                    </SheetTitle>
                </SheetHeader>

                <!-- Travel item view (read-only info) -->
                <div v-if="editItemIsTravel" class="mt-6 space-y-4 px-6 py-4">
                    <div class="rounded-md border border-purple-200 bg-purple-50 p-4 dark:border-purple-800 dark:bg-purple-900/20">
                        <p class="text-sm font-medium text-purple-800 dark:text-purple-300">
                            This is a travel-time block created automatically after a lesson slot.
                        </p>
                        <p class="mt-1 text-xs text-purple-600 dark:text-purple-400">
                            {{ isOwner
                                ? 'Travel time blocks cannot be booked. Changing the travel time does not affect the lesson or the pupil.'
                                : 'Travel time blocks cannot be booked and are managed through the parent lesson slot.' }}
                        </p>
                    </div>
                    <div class="space-y-2">
                        <p class="text-sm text-muted-foreground">
                            <strong>Date:</strong> {{ editForm.date }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            <strong>Time:</strong> {{ editForm.start_time }} - {{ editForm.end_time }}
                        </p>
                    </div>
                    <div v-if="isOwner" class="space-y-2">
                        <Label for="travel-block-minutes">
                            <span class="flex items-center gap-1.5">
                                <Car class="h-4 w-4" />
                                Travel Time
                            </span>
                        </Label>
                        <select
                            id="travel-block-minutes"
                            v-model.number="editForm.travel_time_minutes"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option
                                v-for="opt in travelBlockOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <p v-if="editForm.travel_time_minutes > 0" class="text-xs text-muted-foreground">
                            Travel block: {{ editForm.start_time }} - {{ minutesToTime(timeToMinutes(editForm.start_time) + editForm.travel_time_minutes) }}
                        </p>
                    </div>
                    <div v-if="isOwner" class="flex gap-2">
                        <Button
                            variant="destructive"
                            class="flex-1"
                            :disabled="travelTimeSaving"
                            @click="saveTravelTime(0)"
                        >
                            <Trash2 class="mr-2 h-4 w-4" />
                            Remove
                        </Button>
                        <Button
                            class="flex-1"
                            :disabled="travelTimeSaving"
                            @click="saveTravelTime(editForm.travel_time_minutes)"
                        >
                            <Loader2 v-if="travelTimeSaving" class="mr-2 h-4 w-4 animate-spin" />
                            <Save v-else class="mr-2 h-4 w-4" />
                            Save
                        </Button>
                    </div>
                    <Button
                        variant="outline"
                        class="w-full"
                        @click="isEditSheetOpen = false"
                    >
                        Close
                    </Button>
                </div>

                <!-- Practical test item view (read-only info with delete) -->
                <div v-else-if="editItemIsPracticalTest" class="mt-6 space-y-4 px-6 py-4">
                    <div class="rounded-md border border-teal-200 bg-teal-50 p-4 dark:border-teal-800 dark:bg-teal-900/20">
                        <p class="text-sm font-medium text-teal-800 dark:text-teal-300">
                            This is a practical test slot (1hr prep + 1hr test + 30min buffer).
                        </p>
                        <p class="mt-1 text-xs text-teal-600 dark:text-teal-400">
                            Practical test slots are unavailable for normal bookings.
                        </p>
                    </div>
                    <div class="space-y-2">
                        <p v-if="editForm.notes" class="text-sm">
                            <strong class="flex items-center gap-1.5"><User class="h-4 w-4" /> Student:</strong>
                            <span class="ml-1">{{ editForm.notes }}</span>
                        </p>
                        <p class="text-sm text-muted-foreground">
                            <strong>Date:</strong> {{ editForm.date }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            <strong>Full Block:</strong> {{ editForm.start_time }} - {{ editForm.end_time }}
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <Button
                            variant="outline"
                            class="flex-1"
                            @click="isEditSheetOpen = false"
                        >
                            Close
                        </Button>
                        <Button
                            variant="destructive"
                            class="min-w-[100px]"
                            @click="openDeleteDialog"
                        >
                            <Trash2 class="mr-2 h-4 w-4" />
                            Delete
                        </Button>
                    </div>
                </div>

                <!-- Completed lesson view (read-only details + mileage) -->
                <div v-else-if="editItemIsCompleted" class="mt-6 space-y-4 overflow-y-auto px-6 py-4">
                    <div class="rounded-md border border-green-200 bg-green-50 p-4 dark:border-green-800 dark:bg-green-900/20">
                        <p class="text-sm font-medium text-green-800 dark:text-green-300">
                            This lesson has been completed.
                        </p>
                    </div>

                    <!-- Student Details -->
                    <div v-if="itemsMap.get(editForm.id)?.student_name" class="space-y-1">
                        <p class="text-sm font-medium flex items-center gap-1.5">
                            <User class="h-4 w-4" /> Student
                        </p>
                        <p class="text-sm text-muted-foreground">{{ itemsMap.get(editForm.id)?.student_name }}</p>
                    </div>

                    <!-- Date & Time -->
                    <div class="space-y-1">
                        <p class="text-sm text-muted-foreground">
                            <strong>Date:</strong> {{ editForm.date }}
                        </p>
                        <p class="text-sm text-muted-foreground">
                            <strong>Time:</strong> {{ editForm.start_time }} - {{ editForm.end_time }}
                        </p>
                    </div>

                    <!-- Lesson Cost -->
                    <div v-if="itemsMap.get(editForm.id)?.amount_pence != null" class="space-y-1">
                        <p class="text-sm font-medium flex items-center gap-1.5">
                            <PoundSterling class="h-4 w-4" /> Lesson Cost
                        </p>
                        <p class="text-sm text-muted-foreground">{{ formatCurrency(itemsMap.get(editForm.id)!.amount_pence!) }}</p>
                    </div>

                    <!-- Summary (instructor sign-off notes) -->
                    <div v-if="itemsMap.get(editForm.id)?.summary" class="space-y-1">
                        <p class="text-sm font-medium flex items-center gap-1.5">
                            <BookOpen class="h-4 w-4" /> Lesson Summary
                        </p>
                        <p class="text-sm text-muted-foreground">{{ itemsMap.get(editForm.id)?.summary }}</p>
                    </div>

                    <!-- Reflective Log (hidden for now) -->
                    <!-- <div v-if="editItemReflectiveLog" class="space-y-3">
                        <p class="text-sm font-medium flex items-center gap-1.5">
                            <BookOpen class="h-4 w-4" /> Reflective Log
                        </p>
                        <div class="space-y-2 rounded-md border border-border bg-muted/30 p-3">
                            <div v-if="editItemReflectiveLog.what_i_learned">
                                <p class="text-xs font-medium text-muted-foreground">What I Learned</p>
                                <p class="text-sm">{{ editItemReflectiveLog.what_i_learned }}</p>
                            </div>
                            <div v-if="editItemReflectiveLog.what_went_well">
                                <p class="text-xs font-medium text-muted-foreground">What Went Well</p>
                                <p class="text-sm">{{ editItemReflectiveLog.what_went_well }}</p>
                            </div>
                            <div v-if="editItemReflectiveLog.what_to_improve">
                                <p class="text-xs font-medium text-muted-foreground">What To Improve</p>
                                <p class="text-sm">{{ editItemReflectiveLog.what_to_improve }}</p>
                            </div>
                            <div v-if="editItemReflectiveLog.additional_notes">
                                <p class="text-xs font-medium text-muted-foreground">Additional Notes</p>
                                <p class="text-sm">{{ editItemReflectiveLog.additional_notes }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-else class="rounded-md border border-dashed border-border p-3 text-center">
                        <p class="text-xs text-muted-foreground">No reflective log recorded for this lesson.</p>
                    </div> -->

                    <!-- Mileage Input -->
                    <div class="space-y-2">
                        <Label for="edit-mileage">
                            <span class="flex items-center gap-1.5">
                                <Gauge class="h-4 w-4" />
                                Mileage
                            </span>
                        </Label>
                        <div class="flex gap-2">
                            <Input
                                id="edit-mileage"
                                v-model.number="mileageInput"
                                type="number"
                                placeholder="Enter miles driven"
                                min="0"
                                max="9999"
                                class="flex-1"
                            />
                            <Button
                                :disabled="mileageSaving"
                                class="min-w-[100px]"
                                @click="handleSaveMileage"
                            >
                                <Loader2 v-if="mileageSaving" class="mr-2 h-4 w-4 animate-spin" />
                                <Save v-else class="mr-2 h-4 w-4" />
                                Save
                            </Button>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Record the miles driven during this lesson.
                        </p>
                    </div>

                    <Button
                        v-if="editItemCanOpenLesson"
                        variant="outline"
                        class="w-full"
                        @click="openLesson"
                    >
                        <ExternalLink class="mr-2 h-4 w-4" />
                        Open lesson
                    </Button>

                    <Button
                        variant="outline"
                        class="w-full"
                        @click="isEditSheetOpen = false"
                    >
                        Close
                    </Button>
                </div>

                <!-- Regular slot edit form -->
                <form v-else @submit.prevent="handleEditSubmit" class="mt-6 flex-1 space-y-6 overflow-y-auto px-6 py-4">
                    <Alert v-if="editItemIsProvisional" variant="destructive">
                        <AlertTriangle class="h-4 w-4" />
                        <AlertTitle>
                            {{
                                editItemProvisionalByInstructor
                                    ? 'Double booked – please rearrange with the pupil'
                                    : 'Provisional booking – DRIVE team speaking to customer'
                            }}
                        </AlertTitle>
                        <AlertDescription>
                            This lesson was booked onto a time that was already taken.
                            <template v-if="editItemProvisionalByInstructor">
                                Please contact the pupil and move it to a new date or time.
                            </template>
                            Moving it to a new date or time confirms it and takes it off the Clashes report.
                        </AlertDescription>
                    </Alert>

                    <div class="space-y-2">
                        <Label for="edit-date">Date</Label>
                        <Input
                            id="edit-date"
                            v-model="editForm.date"
                            type="date"
                            required
                        />
                    </div>

                    <div class="space-y-2">
                        <Label for="edit-start">Start Time</Label>
                        <select
                            id="edit-start"
                            v-model="editForm.start_time"
                            required
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option value="" disabled>Select start time</option>
                            <option
                                v-for="opt in startTimeOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <Label>End Time</Label>
                        <div class="flex h-10 w-full items-center rounded-md border border-input bg-muted/50 px-3 text-sm text-muted-foreground">
                            {{ editForm.end_time || '—' }}
                        </div>
                    </div>

                    <!-- Travel Time (only shown when available; hidden for booked + paid lessons) -->
                    <div v-if="editForm.is_available && !editItemIsRescheduleOnly" class="space-y-2">
                        <Label for="edit-travel">
                            <span class="flex items-center gap-1.5">
                                <Car class="h-4 w-4" />
                                Travel Time After Lesson
                            </span>
                        </Label>
                        <select
                            id="edit-travel"
                            v-model.number="editForm.travel_time_minutes"
                            class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                        >
                            <option
                                v-for="opt in travelTimeOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <p v-if="editForm.travel_time_minutes && editForm.travel_time_minutes > 0 && editForm.end_time" class="text-xs text-muted-foreground">
                            Travel block: {{ editForm.end_time }} - {{ minutesToTime(timeToMinutes(editForm.end_time) + (editForm.travel_time_minutes || 0)) }}
                        </p>
                    </div>

                    <!-- Status Toggle (hidden for booked + paid lessons — reschedule only) -->
                    <div v-if="!editItemIsRescheduleOnly" class="space-y-2">
                        <Label>Status</Label>
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                :variant="editForm.is_available ? 'default' : 'outline'"
                                class="flex-1"
                                @click="editForm.is_available = true"
                            >
                                <Check class="mr-2 h-4 w-4" />
                                Available
                            </Button>
                            <Button
                                type="button"
                                :variant="!editForm.is_available ? 'destructive' : 'outline'"
                                class="flex-1"
                                @click="editForm.is_available = false"
                            >
                                <X class="mr-2 h-4 w-4" />
                                Unavailable
                            </Button>
                        </div>
                    </div>

                    <!-- Notes Field (hidden for booked + paid lessons) -->
                    <div v-if="!editItemIsRescheduleOnly" class="space-y-2">
                        <Label for="edit-notes">Notes</Label>
                        <textarea
                            id="edit-notes"
                            v-model="editForm.notes"
                            placeholder="Add any notes about this time slot (optional)"
                            class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            maxlength="1000"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ editForm.notes?.length || 0 }}/1000 characters
                        </p>
                    </div>

                    <!-- Unavailability Reason Field (shown only when unavailable; hidden for booked + paid lessons) -->
                    <div v-if="!editForm.is_available && !editItemIsRescheduleOnly" class="space-y-2">
                        <Label for="edit-unavailability-reason">Unavailability Reason</Label>
                        <textarea
                            id="edit-unavailability-reason"
                            v-model="editForm.unavailability_reason"
                            placeholder="Why is this slot unavailable? (optional)"
                            class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            maxlength="500"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ editForm.unavailability_reason?.length || 0 }}/500 characters
                        </p>
                    </div>

                    <!-- Info about editing recurring items -->
                    <p v-if="editItemIsRecurring" class="text-xs text-muted-foreground">
                        Changes apply to this occurrence only. To remove the entire series, use Delete.
                    </p>

                    <div class="flex gap-2">
                        <Button
                            type="submit"
                            :disabled="formLoading"
                            class="min-w-[120px] flex-1"
                        >
                            <Loader2 v-if="formLoading" class="mr-2 h-4 w-4 animate-spin" />
                            <Check v-else class="mr-2 h-4 w-4" />
                            Save Changes
                        </Button>

                        <Button
                            v-if="!editItemIsBooking"
                            type="button"
                            variant="destructive"
                            :disabled="formLoading"
                            class="min-w-[100px]"
                            @click="openDeleteDialog"
                        >
                            <Trash2 class="mr-2 h-4 w-4" />
                            Delete
                        </Button>
                    </div>
                </form>
            </SheetContent>
        </Sheet>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent
                :class="editItemIsBooking ? 'max-h-[90vh] overflow-y-auto sm:max-w-4xl' : ''"
                @open-auto-focus.prevent
            >
                <DialogHeader>
                    <DialogTitle>
                        {{ isBanking ? 'Rebook Later (Keep in Package)' : editItemIsBooking ? 'Cancel Lesson' : 'Remove Time Slot' }}
                    </DialogTitle>
                    <DialogDescription>
                        <template v-if="editItemIsBooking">
                            <span v-if="itemsMap.get(editForm.id)?.student_name" class="font-medium text-foreground">
                                {{ itemsMap.get(editForm.id)?.student_name }} ·
                            </span>
                            {{ bookedSlotWhen }}<template v-if="editItemPackageName"> · {{ editItemPackageName }}</template>
                        </template>
                        <template v-else>
                            Are you sure you want to remove this time slot? This action cannot be undone.
                        </template>
                    </DialogDescription>
                </DialogHeader>

                <div v-if="!editItemIsBooking" class="py-4 space-y-2">
                    <p class="text-sm text-muted-foreground">
                        <strong>Date:</strong> {{ editForm.date }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        <strong>Time:</strong> {{ editForm.start_time }} - {{ editForm.end_time }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        <strong>Status:</strong> {{ editForm.is_available ? 'Available' : 'Unavailable' }}
                    </p>
                    <p v-if="editForm.notes" class="text-sm text-muted-foreground">
                        <strong>Notes:</strong> {{ editForm.notes }}
                    </p>
                    <p v-if="!editForm.is_available && editForm.unavailability_reason" class="text-sm text-muted-foreground">
                        <strong>Reason:</strong> {{ editForm.unavailability_reason }}
                    </p>
                </div>

                <!-- Booking: what happens (left) + reason and scope (right) -->
                <div v-if="editItemIsBooking" class="grid gap-6 border-t border-border pt-4 md:grid-cols-2">
                    <div class="space-y-4">
                        <Alert v-if="isBanking">
                            <Archive class="h-4 w-4" />
                            <AlertTitle>The pupil keeps this lesson</AlertTitle>
                            <AlertDescription>
                                <ul class="mt-1 list-disc space-y-1 pl-4">
                                    <li>
                                        It comes out of the diary but stays in the pupil's
                                        <strong v-if="editItemPackageName">{{ editItemPackageName }}</strong><template v-else>package</template>
                                        booking at the price they paid. Nothing is refunded or charged again.
                                    </li>
                                    <li>It isn't invoiced or chased while it has no date, and can't be signed off until it's rebooked.</li>
                                    <li>Rebook it from the pupil's Lessons tab once you've agreed a new date.</li>
                                    <li>It must be rebooked within 12 months, or it's cancelled and the pupil is refunded.</li>
                                    <li>The pupil is emailed.</li>
                                </ul>
                            </AlertDescription>
                        </Alert>

                        <template v-else>
                            <Alert variant="destructive">
                                <AlertTriangle class="h-4 w-4" />
                                <AlertTitle>What cancelling does</AlertTitle>
                                <AlertDescription>
                                    <ul class="mt-1 list-disc space-y-1 pl-4">
                                        <li v-if="editItemPackageName">
                                            The lesson leaves the pupil's <strong>{{ editItemPackageName }}</strong> booking for
                                            good. Any package or introductory rate on it is lost: a replacement would be a new
                                            booking at the current price.
                                        </li>
                                        <li v-if="editItemIsPaid">
                                            It has been paid for, so Head Office is told to refund the pupil (everything except
                                            the booking fee).
                                        </li>
                                        <li v-else-if="!editItemAwaitingPayment">
                                            It hasn't been paid for, so it is simply cancelled and the pupil won't be charged.
                                        </li>
                                        <li>Nothing is paid to the instructor for a cancelled lesson.</li>
                                        <li>The slot is freed and the pupil is emailed. This can't be undone.</li>
                                    </ul>
                                </AlertDescription>
                            </Alert>

                            <div
                                v-if="editItemCanBank"
                                class="flex items-start justify-between gap-3 rounded-md border border-primary/40 bg-primary/5 p-3"
                            >
                                <div class="text-sm">
                                    <div class="font-medium">Just need to change the date?</div>
                                    <div class="text-muted-foreground">
                                        Keep the lesson in the booking and rebook it later instead.
                                    </div>
                                </div>
                                <Button variant="outline" size="sm" class="shrink-0" @click="removalMode = 'bank'">
                                    <Archive class="mr-2 h-4 w-4" />
                                    Rebook later
                                </Button>
                            </div>
                        </template>

                        <Alert v-if="editItemAwaitingPayment" variant="destructive">
                            <AlertTriangle class="h-4 w-4" />
                            <AlertTitle>The whole booking will be cancelled</AlertTitle>
                            <AlertDescription>
                                This booking hasn't been paid yet, so every lesson in it will be cancelled and its
                                payment link will stop working.
                            </AlertDescription>
                        </Alert>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-2">
                            <Label for="cancel-reason-code">
                                {{ isBanking ? 'Reason for moving it out of the diary' : 'Reason for cancelling' }}
                                <span class="text-destructive">*</span>
                            </Label>
                            <select
                                id="cancel-reason-code"
                                v-model="cancelReasonCode"
                                :disabled="cancellationReasonsLoading"
                                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                            >
                                <option value="" disabled>{{ cancellationReasonsLoading ? 'Loading reasons...' : 'Choose a reason...' }}</option>
                                <optgroup v-for="group in cancellationReasonGroups" :key="group.key" :label="group.label">
                                    <option
                                        v-for="reason in cancellationReasons.filter((option) => option.cancelled_by === group.key)"
                                        :key="reason.value"
                                        :value="reason.value"
                                    >
                                        {{ reason.label }}
                                    </option>
                                </optgroup>
                            </select>
                        </div>

                        <div class="space-y-2">
                            <Label for="cancel-reason">
                                Details
                                <span v-if="selectedCancellationReason?.details_required" class="text-destructive">*</span>
                                <span v-else class="text-muted-foreground">(optional)</span>
                            </Label>
                            <Textarea
                                id="cancel-reason"
                                v-model="cancelReason"
                                placeholder="Anything Head Office should know (the student will see this too)"
                                class="min-h-[72px]"
                                maxlength="1000"
                            />
                            <p class="text-xs text-muted-foreground">
                                {{ cancelReason.length }}/1000 characters
                            </p>
                        </div>

                        <div v-if="!editItemAwaitingPayment" class="space-y-2">
                            <Label class="text-sm font-medium">{{ isBanking ? 'Which lessons' : 'Cancellation scope' }}</Label>
                            <label class="flex cursor-pointer items-center gap-3 rounded-md border border-input px-3 py-2.5 transition-colors hover:bg-muted/50" :class="{ 'border-primary bg-primary/5': deleteScope === 'single' }">
                                <input type="radio" v-model="deleteScope" value="single" class="accent-primary" />
                                <div>
                                    <div class="text-sm font-medium">This lesson only</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ isBanking ? 'Keep just this lesson to rebook later' : 'Cancel just this lesson' }}
                                    </div>
                                </div>
                            </label>
                            <label class="flex cursor-pointer items-center gap-3 rounded-md border border-input px-3 py-2.5 transition-colors hover:bg-muted/50" :class="{ 'border-primary bg-primary/5': deleteScope === 'future' }">
                                <input type="radio" v-model="deleteScope" value="future" class="accent-primary" />
                                <div>
                                    <div class="text-sm font-medium">This and all future lessons in this booking</div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ isBanking
                                            ? 'Every upcoming lesson in the booking is kept to rebook'
                                            : 'Cancel this lesson and every upcoming lesson in the same booking' }}
                                    </div>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Recurring delete scope selector (availability slots only) -->
                <div v-else-if="editItemIsRecurring" class="space-y-3 border-t border-border pt-4">
                    <Label class="text-sm font-medium">Delete scope</Label>
                    <div class="space-y-2">
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-input px-3 py-2.5 transition-colors hover:bg-muted/50" :class="{ 'border-primary bg-primary/5': deleteScope === 'single' }">
                            <input type="radio" v-model="deleteScope" value="single" class="accent-primary" />
                            <div>
                                <div class="text-sm font-medium">This event only</div>
                                <div class="text-xs text-muted-foreground">Remove just this occurrence</div>
                            </div>
                        </label>
                        <label class="flex cursor-pointer items-center gap-3 rounded-md border border-input px-3 py-2.5 transition-colors hover:bg-muted/50" :class="{ 'border-primary bg-primary/5': deleteScope === 'future' }">
                            <input type="radio" v-model="deleteScope" value="future" class="accent-primary" />
                            <div>
                                <div class="text-sm font-medium">This and all future events</div>
                                <div class="text-xs text-muted-foreground">Remove this and all later occurrences in the series</div>
                            </div>
                        </label>
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        variant="outline"
                        @click="isDeleteDialogOpen = false"
                        :disabled="formLoading"
                        class="min-w-[80px]"
                    >
                        Keep
                    </Button>
                    <Button
                        v-if="isBanking && !editItemIsHeadOfficeRescheduleOnly"
                        variant="ghost"
                        @click="removalMode = 'cancel'"
                        :disabled="formLoading"
                    >
                        <CalendarX class="mr-2 h-4 w-4" />
                        Cancel it instead
                    </Button>
                    <Button
                        v-if="isBanking"
                        @click="handleDelete"
                        :disabled="formLoading || !cancellationIsComplete"
                        class="min-w-[180px]"
                    >
                        <Loader2 v-if="formLoading" class="mr-2 h-4 w-4 animate-spin" />
                        <Archive v-else class="mr-2 h-4 w-4" />
                        {{ formLoading ? 'Saving...' : 'Keep to rebook later' }}
                    </Button>
                    <Button
                        v-else
                        variant="destructive"
                        @click="handleDelete"
                        :disabled="formLoading || (editItemIsBooking && !cancellationIsComplete)"
                        class="min-w-[100px]"
                    >
                        <Loader2 v-if="formLoading" class="mr-2 h-4 w-4 animate-spin" />
                        <Trash2 v-else class="mr-2 h-4 w-4" />
                        {{ formLoading ? (editItemIsBooking ? 'Cancelling...' : 'Removing...') : (editItemIsBooking ? 'Cancel Lesson' : 'Remove') }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog
            :open="pendingLessonMove !== null"
            @update:open="(open) => { if (!open) cancelLessonMove() }"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Move lesson?</DialogTitle>
                    <DialogDescription v-if="pendingLessonMove">
                        Move {{ pendingLessonMove.oldItem.student_name ?? 'the learner' }}'s lesson from
                        {{ formatMoveSlot(pendingLessonMove.oldItem.date, pendingLessonMove.oldItem.start_time) }} to
                        {{ formatMoveSlot(pendingLessonMove.newDate, pendingLessonMove.newStartTime) }}?
                        The learner will be notified.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="flex-col gap-2 sm:flex-row sm:justify-end">
                    <Button variant="outline" @click="cancelLessonMove">
                        Cancel
                    </Button>
                    <Button @click="confirmLessonMove">
                        Confirm
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <!-- Bulk reschedule prompt: shown when admin drags a lesson that has future siblings in the same order -->
        <Dialog
            :open="pendingBulkMove !== null"
            @update:open="(open) => { if (!open) cancelBulkMove() }"
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Move future lessons too?</DialogTitle>
                    <DialogDescription>
                        This lesson is part of a booking with
                        {{ pendingBulkMove?.siblingsCount }}
                        more upcoming
                        {{ pendingBulkMove?.siblingsCount === 1 ? 'lesson' : 'lessons' }}.
                        Do you want to move just this one, or shift the rest of the booking to the same day and time?
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="flex-col gap-2 sm:flex-row sm:justify-end">
                    <Button variant="outline" @click="confirmBulkMove(false)">
                        Just this lesson
                    </Button>
                    <Button @click="confirmBulkMove(true)">
                        This and {{ pendingBulkMove?.siblingsCount }} future
                        {{ pendingBulkMove?.siblingsCount === 1 ? 'lesson' : 'lessons' }}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="isEmptySlotActionsOpen">
            <DialogContent class="sm:max-w-sm">
                <DialogHeader>
                    <DialogTitle>Diary slot</DialogTitle>
                    <DialogDescription>
                        {{ editForm.date }} · {{ editForm.start_time }} – {{ editForm.end_time }}
                    </DialogDescription>
                </DialogHeader>
                <div class="flex flex-col gap-2">
                    <Button class="w-full justify-start" @click="openEmptySlotEdit">
                        <Pencil class="mr-2 h-4 w-4" />
                        Edit
                    </Button>
                    <Button variant="destructive" class="w-full justify-start" @click="openEmptySlotDelete">
                        <Trash2 class="mr-2 h-4 w-4" />
                        Delete
                    </Button>
                    <Button variant="outline" class="w-full justify-start" @click="openAddBookingFromSlot">
                        <CalendarPlus class="mr-2 h-4 w-4" />
                        Add Booking
                    </Button>
                    <Button variant="outline" class="w-full justify-start" @click="openOfferSlot">
                        <BellRing class="mr-2 h-4 w-4" />
                        Offer Slot
                    </Button>
                    <Button variant="ghost" class="w-full" @click="isEmptySlotActionsOpen = false">
                        <X class="mr-2 h-4 w-4" />
                        Close
                    </Button>
                </div>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="isBookedSlotActionsOpen">
            <DialogContent class="sm:max-w-md" @open-auto-focus.prevent>
                <DialogHeader>
                    <DialogTitle>{{ itemsMap.get(editForm.id)?.student_name ?? 'Booked lesson' }}</DialogTitle>
                    <DialogDescription>
                        {{ bookedSlotWhen }}<template v-if="editItemPackageName"> · {{ editItemPackageName }}</template>
                    </DialogDescription>
                </DialogHeader>
                <div class="flex flex-col gap-2">
                    <Button
                        v-if="editItemCanOpenLesson"
                        class="h-auto w-full items-start justify-start gap-3 whitespace-normal px-4 py-3 text-left"
                        @click="openLesson"
                    >
                        <ExternalLink class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="block font-medium">Open lesson</span>
                            <span class="block text-xs font-normal opacity-80">Lesson details, summary and sign-off</span>
                        </span>
                    </Button>
                    <Button
                        v-if="editItemCanMarkAltPaymentPaid"
                        variant="outline"
                        class="h-auto w-full items-start justify-start gap-3 whitespace-normal px-4 py-3 text-left"
                        :disabled="markingLessonPaid"
                        @click="markLessonPaidFromDiary"
                    >
                        <PoundSterling class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="block font-medium">{{ markingLessonPaid ? 'Marking as paid…' : 'Mark as paid' }}</span>
                            <span class="block text-xs font-normal text-muted-foreground">Record alternative payment as received</span>
                        </span>
                    </Button>
                    <Button
                        v-if="editItemIsHeadOfficeRescheduleOnly"
                        variant="outline"
                        class="h-auto w-full items-start justify-start gap-3 whitespace-normal px-4 py-3 text-left"
                        @click="openRescheduleNotice"
                    >
                        <Move class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="block font-medium">Reschedule</span>
                            <span class="block text-xs font-normal text-muted-foreground">Booked by Head Office. Move it to a new date and time agreed with the pupil</span>
                        </span>
                    </Button>
                    <Button
                        v-else
                        variant="outline"
                        class="h-auto w-full items-start justify-start gap-3 whitespace-normal px-4 py-3 text-left"
                        @click="openBookedSlotMove"
                    >
                        <Move class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="block font-medium">Move to another date</span>
                            <span class="block text-xs font-normal text-muted-foreground">You've agreed a new date and time with the pupil</span>
                        </span>
                    </Button>
                    <Button
                        v-if="editItemCanBank"
                        variant="outline"
                        class="h-auto w-full items-start justify-start gap-3 whitespace-normal px-4 py-3 text-left"
                        @click="openBookedSlotBank"
                    >
                        <Archive class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="block font-medium">Rebook later (keep in package)</span>
                            <span class="block text-xs font-normal text-muted-foreground">No new date yet. The pupil keeps the lesson at the price they paid</span>
                        </span>
                    </Button>
                    <Button
                        v-if="!editItemIsHeadOfficeRescheduleOnly"
                        variant="outline"
                        class="h-auto w-full items-start justify-start gap-3 whitespace-normal px-4 py-3 text-left text-destructive hover:bg-destructive/10 hover:text-destructive"
                        @click="openBookedSlotDelete"
                    >
                        <CalendarX class="mt-0.5 h-4 w-4 shrink-0" />
                        <span>
                            <span class="block font-medium">Cancel lesson</span>
                            <span class="block text-xs font-normal text-muted-foreground">Removes it from the package for good</span>
                        </span>
                    </Button>
                </div>
            </DialogContent>
        </Dialog>

        <Dialog v-model:open="isRescheduleNoticeOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Reschedule lesson</DialogTitle>
                    <DialogDescription>{{ bookedSlotWhen }}</DialogDescription>
                </DialogHeader>
                <Alert>
                    <AlertTriangle class="h-4 w-4" />
                    <AlertDescription>{{ HEAD_OFFICE_RESCHEDULE_ONLY_MESSAGE }}</AlertDescription>
                </Alert>
                <DialogFooter>
                    <Button variant="outline" @click="isRescheduleNoticeOpen = false">Close</Button>
                    <Button @click="openBookedSlotMove">
                        <Move class="mr-2 h-4 w-4" />
                        Reschedule
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>

        <AddBookingFromSlotSheet
            v-model:open="isAddBookingSheetOpen"
            :instructor-id="instructorId"
            :students="students"
            :slot="actionSlot"
            @booked="loadCalendarRange(rangeStartFormatted, rangeEndFormatted)"
        />

        <OfferSlotSheet
            v-model:open="isOfferSlotSheetOpen"
            :instructor-id="instructorId"
            :slot="actionSlot"
            @offered="loadCalendarRange(rangeStartFormatted, rangeEndFormatted)"
        />
    </div>
</template>

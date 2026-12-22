<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import axios from 'axios'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Skeleton } from '@/components/ui/skeleton'
import { toast } from '@/components/ui/sonner'
import { CalendarCheck, CalendarPlus, Loader2 } from 'lucide-vue-next'
import type { TransferLessonRow } from '@/components/StudentTransfers/TransferCheck.vue'

interface FreeSlot {
    id: number
    date: string
    start_time: string
    end_time: string
}

interface FreeSlotsResponse {
    instructor: { id: number; name: string }
    slots: FreeSlot[]
    lessons: TransferLessonRow[]
}

const props = defineProps<{
    instructorId: number
    instructorName: string
    studentId: number | null
    /** False before the pupil is moved: slots are shown to look at only. */
    bookable: boolean
}>()

const slots = ref<FreeSlot[]>([])
const lessons = ref<TransferLessonRow[]>([])
const loading = ref(true)
const loadError = ref<string | null>(null)
const bookingSlotId = ref<number | null>(null)
let requestId = 0

const loadSlots = async (showSkeleton = true) => {
    const thisRequest = ++requestId
    if (showSkeleton) loading.value = true
    loadError.value = null

    try {
        const response = await axios.get<FreeSlotsResponse>('/student-transfers/free-slots', {
            params: { instructor_id: props.instructorId, student_id: props.studentId },
        })
        if (thisRequest !== requestId) return
        slots.value = response.data.slots
        lessons.value = response.data.lessons
    } catch (error) {
        if (thisRequest !== requestId) return
        loadError.value = axios.isAxiosError(error)
            ? (error.response?.data?.message ?? 'Could not load free slots.')
            : 'Could not load free slots.'
    } finally {
        if (thisRequest === requestId) loading.value = false
    }
}

onMounted(() => loadSlots())
watch(() => [props.instructorId, props.studentId, props.bookable], () => loadSlots())

const nextLesson = computed(() => lessons.value[0] ?? null)
const canBook = computed(() => props.bookable && nextLesson.value !== null)

const bookSlot = async (slot: FreeSlot) => {
    if (!nextLesson.value || bookingSlotId.value !== null) return

    bookingSlotId.value = slot.id

    try {
        const response = await axios.post<{ message: string }>('/student-transfers/book-slot', {
            lesson_id: nextLesson.value.id,
            calendar_item_id: slot.id,
        })
        toast.success(response.data.message)
    } catch (error) {
        const errors = axios.isAxiosError(error) ? error.response?.data?.errors : null
        const firstError = errors ? Object.values(errors).flat()[0] : null
        toast.error(
            typeof firstError === 'string'
                ? firstError
                : axios.isAxiosError(error)
                  ? (error.response?.data?.message ?? 'Could not book this slot.')
                  : 'Could not book this slot.',
        )
    } finally {
        bookingSlotId.value = null
        await loadSlots(false)
    }
}

const plural = (count: number, singular: string, pluralForm = `${singular}s`) =>
    `${count} ${count === 1 ? singular : pluralForm}`

const LESSON_MINUTES = 120

const toMinutes = (time: string) => {
    const [hours, minutes] = time.split(':').map(Number)
    return hours * 60 + minutes
}

const isLongerThanLesson = (slot: FreeSlot) =>
    toMinutes(slot.end_time) - toMinutes(slot.start_time) > LESSON_MINUTES

const lessonEndTime = (slot: FreeSlot) => {
    const end = toMinutes(slot.start_time) + LESSON_MINUTES
    return `${String(Math.floor(end / 60)).padStart(2, '0')}:${String(end % 60).padStart(2, '0')}`
}

const toDate = (isoDate: string) => new Date(`${isoDate}T00:00:00`)

const formatDay = (isoDate: string) =>
    toDate(isoDate).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' })

/** Slots in rolling 7-day weeks from today, matching "the next 4 weeks". */
const weeks = computed(() => {
    const today = new Date()
    today.setHours(0, 0, 0, 0)
    const groups = new Map<number, { label: string; slots: FreeSlot[] }>()

    for (const slot of slots.value) {
        const days = Math.round((toDate(slot.date).getTime() - today.getTime()) / 86_400_000)
        const week = Math.max(0, Math.floor(days / 7))

        if (!groups.has(week)) {
            const start = new Date(today)
            start.setDate(today.getDate() + week * 7)
            const end = new Date(start)
            end.setDate(start.getDate() + 6)
            const format = (date: Date) =>
                date.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' })
            groups.set(week, { label: `${format(start)} – ${format(end)}`, slots: [] })
        }

        groups.get(week)!.slots.push(slot)
    }

    return [...groups.values()]
})
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-1">
            <h4 class="flex items-center gap-2 font-medium">
                <CalendarCheck class="h-4 w-4 text-muted-foreground" />
                {{ instructorName }}'s free slots, next 4 weeks
            </h4>
            <p class="text-sm text-muted-foreground">
                Open 2-hour slots in their diary.
                <template v-if="!bookable">Move the pupil first to book any of these.</template>
            </p>
        </div>

        <div v-if="loading" class="flex flex-col gap-2">
            <Skeleton class="h-5 w-40" />
            <Skeleton class="h-12 w-full" />
            <Skeleton class="h-12 w-full" />
            <Skeleton class="h-12 w-full" />
        </div>

        <p v-else-if="loadError" class="text-sm text-destructive">{{ loadError }}</p>

        <template v-else>
            <div v-if="bookable" class="rounded-md border p-3 text-sm">
                <template v-if="nextLesson">
                    <span class="font-medium">
                        {{ plural(lessons.length, 'unscheduled lesson') }} to book.
                    </span>
                    Each "Book this slot" books the next one
                    <template v-if="nextLesson.package_name">
                        ({{ nextLesson.package_name }})
                    </template>
                    using their existing booking. They aren't charged again.
                </template>
                <template v-else>
                    No unscheduled lessons left to book. To book a new package, use
                    Book lesson on the pupil's page.
                </template>
            </div>

            <p v-if="slots.length === 0" class="text-sm text-muted-foreground">
                {{ instructorName }} has no free 2-hour slots in the next 4 weeks.
            </p>

            <section v-for="week in weeks" :key="week.label" class="flex flex-col gap-2">
                <h5 class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                    {{ week.label }}
                </h5>
                <div
                    v-for="slot in week.slots"
                    :key="slot.id"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-md border p-3"
                >
                    <div class="flex items-center gap-2 text-sm">
                        <span class="font-medium">{{ formatDay(slot.date) }}</span>
                        <span class="text-muted-foreground">
                            {{ slot.start_time }} – {{ slot.end_time }}
                        </span>
                        <Badge v-if="canBook && isLongerThanLesson(slot)" variant="outline">
                            Books {{ slot.start_time }} – {{ lessonEndTime(slot) }}, the rest stays free
                        </Badge>
                    </div>
                    <Button
                        v-if="canBook"
                        type="button"
                        size="sm"
                        class="min-w-[140px] cursor-pointer"
                        :disabled="bookingSlotId !== null"
                        @click="bookSlot(slot)"
                    >
                        <Loader2 v-if="bookingSlotId === slot.id" class="mr-2 h-4 w-4 animate-spin" />
                        <CalendarPlus v-else class="mr-2 h-4 w-4" />
                        Book this slot
                    </Button>
                </div>
            </section>
        </template>
    </div>
</template>

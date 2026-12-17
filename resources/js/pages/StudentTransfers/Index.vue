<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import axios from 'axios'
import { Head, router } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import { Card, CardContent } from '@/components/ui/card'
import { Label } from '@/components/ui/label'
import { Button } from '@/components/ui/button'
import { Textarea } from '@/components/ui/textarea'
import { toast } from '@/components/ui/sonner'
import TransferSearchSelect, {
    type TransferSearchOption,
} from '@/components/StudentTransfers/TransferSearchSelect.vue'
import TransferCheck, {
    type LessonDecision,
    type TransferPreview,
} from '@/components/StudentTransfers/TransferCheck.vue'
import TransferFreeSlots from '@/components/StudentTransfers/TransferFreeSlots.vue'
import { Skeleton } from '@/components/ui/skeleton'
import { ArrowRightLeft, CheckCircle2, Loader2, X } from 'lucide-vue-next'

interface StudentOption extends TransferSearchOption {
    current_instructor_id: number | null
    current_instructor_name: string | null
}

interface ReasonOption {
    value: string
    label: string
}

interface Props {
    hasStudents: boolean
    hasInstructors: boolean
    reasons: ReasonOption[]
}

const props = defineProps<Props>()

const selectedStudent = ref<StudentOption | null>(null)
const selectedInstructor = ref<TransferSearchOption | null>(null)
const selectedReason = ref<string>('')
const notes = ref('')
const submitting = ref(false)
const lastTransferMessage = ref<string | null>(null)
const movedPupil = ref<{
    studentId: number
    studentName: string
    instructorId: number
    instructorName: string
} | null>(null)

const preview = ref<TransferPreview | null>(null)
const previewLoading = ref(false)
const previewError = ref<string | null>(null)
const lessonDecisions = ref<Record<number, LessonDecision>>({})
let previewRequestId = 0

const loadPreview = async (keepDecisions = false) => {
    const previousDecisions = keepDecisions ? lessonDecisions.value : {}
    preview.value = null
    previewError.value = null
    lessonDecisions.value = {}

    if (!selectedStudent.value || !selectedInstructor.value) return

    const requestId = ++previewRequestId
    previewLoading.value = true

    try {
        const response = await axios.get<TransferPreview>('/student-transfers/preview', {
            params: {
                student_id: selectedStudent.value.id,
                destination_instructor_id: selectedInstructor.value.id,
            },
        })
        if (requestId !== previewRequestId) return
        preview.value = response.data
        lessonDecisions.value = Object.fromEntries(
            response.data.past_unsigned
                .filter((lesson) => previousDecisions[lesson.id])
                .map((lesson) => [lesson.id, previousDecisions[lesson.id]]),
        )
    } catch (error) {
        if (requestId !== previewRequestId) return
        previewError.value = axios.isAxiosError(error)
            ? (error.response?.data?.message ?? 'Could not check this transfer.')
            : 'Could not check this transfer.'
    } finally {
        if (requestId === previewRequestId) previewLoading.value = false
    }
}

watch(
    () => [selectedStudent.value?.id, selectedInstructor.value?.id],
    () => loadPreview(),
)

const decideLesson = (lessonId: number, decision: LessonDecision) => {
    lessonDecisions.value = { ...lessonDecisions.value, [lessonId]: decision }
}

const allPastLessonsDecided = computed(
    () =>
        preview.value !== null &&
        preview.value.past_unsigned.every((lesson) => lessonDecisions.value[lesson.id]),
)

const canSubmit = computed(
    () =>
        selectedStudent.value !== null &&
        selectedInstructor.value !== null &&
        selectedReason.value !== '' &&
        allPastLessonsDecided.value &&
        !submitting.value,
)

const handleStudentSelected = (option: TransferSearchOption | null) => {
    selectedStudent.value = option as StudentOption | null

    if (
        option &&
        selectedInstructor.value &&
        selectedInstructor.value.id ===
            (option as StudentOption).current_instructor_id
    ) {
        selectedInstructor.value = null
    }
}

const handleSubmit = () => {
    if (!canSubmit.value) return

    submitting.value = true
    const pupil = {
        studentId: selectedStudent.value!.id,
        studentName: selectedStudent.value!.name,
        instructorId: selectedInstructor.value!.id,
        instructorName: selectedInstructor.value!.name,
    }

    router.post(
        '/student-transfers',
        {
            student_id: selectedStudent.value!.id,
            destination_instructor_id: selectedInstructor.value!.id,
            reason: selectedReason.value,
            notes: notes.value.trim() || null,
            lesson_decisions: lessonDecisions.value,
        },
        {
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = (page.props.flash as { success?: string }) ?? {}
                const message = flash.success ?? 'Transfer complete.'
                toast.success(message)
                lastTransferMessage.value = message
                movedPupil.value = pupil
                selectedStudent.value = null
                selectedInstructor.value = null
                selectedReason.value = ''
                notes.value = ''
            },
            onError: (errors) => {
                const firstError = Object.values(errors)[0]
                toast.error(
                    typeof firstError === 'string'
                        ? firstError
                        : 'Failed to transfer student',
                )
                loadPreview(true)
            },
            onFinish: () => {
                submitting.value = false
            },
        },
    )
}

const breadcrumbs = [{ title: 'Transfer Student' }]
</script>

<template>
    <Head title="Transfer Student" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex flex-col gap-6 p-6">
            <div class="flex flex-col gap-2">
                <h2 class="text-3xl font-bold flex items-center gap-3">
                    <ArrowRightLeft class="h-8 w-8" />
                    Transfer Student
                </h2>
                <p class="text-muted-foreground max-w-2xl">
                    Move a pupil from one instructor to another. Once you pick the pupil
                    and the new instructor, the Pupil Transfer Check shows what will
                    happen: past lessons not yet signed off need an answer, future lessons
                    move into the new diary or become unscheduled if they clash, and
                    unpaid bookings are cancelled.
                </p>
            </div>

            <div
                v-if="lastTransferMessage"
                class="flex max-w-2xl items-start gap-3 rounded-md border border-green-200 bg-green-50 p-4 text-green-900 dark:border-green-900/50 dark:bg-green-950/40 dark:text-green-100"
            >
                <CheckCircle2 class="mt-0.5 h-5 w-5 flex-shrink-0" />
                <div class="flex-1">
                    <p class="font-semibold">Transfer complete</p>
                    <p class="mt-1 text-sm">{{ lastTransferMessage }}</p>
                </div>
                <button
                    type="button"
                    @click="lastTransferMessage = null; movedPupil = null"
                    class="cursor-pointer rounded-md p-1 text-green-700 hover:bg-green-100 dark:text-green-300 dark:hover:bg-green-900/40"
                    aria-label="Dismiss"
                >
                    <X class="h-4 w-4" />
                </button>
            </div>

            <Card v-if="movedPupil" class="max-w-2xl">
                <CardContent class="flex flex-col gap-2 pt-6">
                    <p class="text-sm text-muted-foreground">
                        Book {{ movedPupil.studentName }}'s unscheduled lessons with
                        {{ movedPupil.instructorName }}. The pupil and the instructor are
                        emailed for each booking.
                    </p>
                    <TransferFreeSlots
                        :instructor-id="movedPupil.instructorId"
                        :instructor-name="movedPupil.instructorName"
                        :student-id="movedPupil.studentId"
                        :bookable="true"
                    />
                </CardContent>
            </Card>

            <Card class="max-w-2xl">
                <CardContent class="pt-6">
                    <form
                        @submit.prevent="handleSubmit"
                        class="flex flex-col gap-5"
                    >
                        <div class="flex flex-col gap-2">
                            <Label for="student">Student</Label>
                            <TransferSearchSelect
                                input-id="student"
                                endpoint="/student-transfers/search-students"
                                results-key="students"
                                placeholder="Search by name, email or phone..."
                                :model-value="selectedStudent"
                                @update:model-value="handleStudentSelected"
                            />
                            <p
                                v-if="selectedStudent"
                                class="text-xs text-muted-foreground"
                            >
                                Current instructor:
                                <span class="font-medium text-foreground">
                                    {{ selectedStudent.current_instructor_name ?? 'None' }}
                                </span>
                            </p>
                            <p
                                v-else
                                class="text-xs text-muted-foreground"
                            >
                                Only students with a current instructor can be found.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="destination">Transfer to instructor</Label>
                            <TransferSearchSelect
                                input-id="destination"
                                endpoint="/student-transfers/search-instructors"
                                results-key="instructors"
                                placeholder="Search by name, email or phone..."
                                v-model="selectedInstructor"
                                :exclude-id="selectedStudent?.current_instructor_id"
                            />
                            <p class="text-xs text-muted-foreground">
                                Only instructors who have completed Stripe onboarding
                                can be found.
                            </p>
                        </div>

                        <div
                            v-if="selectedStudent && selectedInstructor"
                            class="rounded-md border p-4"
                        >
                            <div v-if="previewLoading" class="flex flex-col gap-3">
                                <Skeleton class="h-6 w-48" />
                                <Skeleton class="h-4 w-full" />
                                <Skeleton class="h-16 w-full" />
                                <Skeleton class="h-16 w-full" />
                            </div>
                            <p v-else-if="previewError" class="text-sm text-destructive">
                                {{ previewError }}
                            </p>
                            <TransferCheck
                                v-else-if="preview"
                                :preview="preview"
                                :decisions="lessonDecisions"
                                @decide="decideLesson"
                            />
                        </div>

                        <div
                            v-if="selectedStudent && selectedInstructor"
                            class="rounded-md border p-4"
                        >
                            <TransferFreeSlots
                                :instructor-id="selectedInstructor.id"
                                :instructor-name="selectedInstructor.name"
                                :student-id="selectedStudent.id"
                                :bookable="false"
                            />
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="reason">Reason for transfer</Label>
                            <select
                                id="reason"
                                v-model="selectedReason"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                            >
                                <option value="" disabled>
                                    Select a reason...
                                </option>
                                <option
                                    v-for="reason in props.reasons"
                                    :key="reason.value"
                                    :value="reason.value"
                                >
                                    {{ reason.label }}
                                </option>
                            </select>
                            <p class="text-xs text-muted-foreground">
                                Recorded in the audit trail along with the staff
                                member who actioned the transfer.
                            </p>
                        </div>

                        <div class="flex flex-col gap-2">
                            <Label for="notes">Why? (optional)</Label>
                            <Textarea
                                id="notes"
                                v-model="notes"
                                rows="3"
                                maxlength="1000"
                                placeholder="Add any extra detail about why this transfer is happening..."
                            />
                        </div>

                        <div class="flex items-center gap-3">
                            <Button
                                type="submit"
                                :disabled="!canSubmit"
                                class="cursor-pointer min-w-[160px]"
                            >
                                <Loader2
                                    v-if="submitting"
                                    class="mr-2 h-4 w-4 animate-spin"
                                />
                                <ArrowRightLeft v-else class="mr-2 h-4 w-4" />
                                {{ submitting ? 'Moving pupil...' : 'Move pupil' }}
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>


            <div
                v-if="!props.hasStudents"
                class="rounded-md border border-dashed p-8 text-center max-w-2xl"
            >
                <p class="text-muted-foreground">
                    No students with a current instructor are available to transfer.
                </p>
            </div>

            <div
                v-else-if="!props.hasInstructors"
                class="rounded-md border border-dashed p-8 text-center max-w-2xl"
            >
                <p class="text-muted-foreground">
                    No instructors are currently set up to receive transfers. An
                    instructor must complete Stripe onboarding before students can be
                    transferred to them.
                </p>
            </div>
        </div>
    </AppLayout>
</template>

<template>
  <div class="onboarding-theme flex min-h-screen flex-col">
    <OnboardingHeader :current-step="4" :total-steps="6" :max-step-reached="maxStepReached" />

    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Sidebar -->
        <div class="lg:col-span-1 space-y-6 order-2 lg:order-1">
          <!-- Instructor Card -->
          <Card>
            <CardHeader>
              <div class="flex items-center justify-between">
                <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Your instructor</CardTitle>
                <Button
                  v-if="!showInstructorDropdown && selectedInstructor"
                  @click="showInstructorDropdown = true"
                  variant="ghost"
                  size="sm"
                >
                  <RefreshCw class="mr-1 h-4 w-4" />
                  Change
                </Button>
              </div>
            </CardHeader>

            <CardContent v-if="!showInstructorDropdown" class="space-y-4">
              <div v-if="selectedInstructor" class="space-y-4">
                <div class="flex items-start space-x-4">
                  <Avatar class="h-16 w-16">
                    <AvatarImage v-if="selectedInstructor.avatar" :src="selectedInstructor.avatar" :alt="selectedInstructor.name" />
                    <AvatarFallback class="text-lg font-bold bg-primary/10 text-primary">{{ getInitials(selectedInstructor.name) }}</AvatarFallback>
                  </Avatar>
                  <div class="flex-1">
                    <h4 class="font-bold text-base mb-1">{{ selectedInstructor.name }}</h4>
                    <div class="flex items-center space-x-1 mb-2">
                      <div class="flex">
                        <Star
                          v-for="i in 5"
                          :key="i"
                          :class="['h-3 w-3', i <= Math.floor(selectedInstructor.rating) ? 'fill-yellow-400 text-yellow-400' : 'text-muted-foreground']"
                        />
                      </div>
                      <span class="text-xs ml-1">{{ selectedInstructor.rating }}</span>
                    </div>
                  </div>
                </div>

                <p class="text-sm text-muted-foreground leading-relaxed">{{ selectedInstructor.bio }}</p>

                <div class="flex flex-wrap gap-2">
                  <Badge v-for="tag in selectedInstructor.tags" :key="tag" variant="secondary">
                    {{ tag }}
                  </Badge>
                </div>
              </div>
              <div v-else class="text-center py-8">
                <Avatar class="h-16 w-16 mx-auto mb-4">
                  <AvatarFallback>
                    <GraduationCap class="h-8 w-8" />
                  </AvatarFallback>
                </Avatar>
                <p class="text-muted-foreground text-sm">No instructor assigned yet</p>
                <Button
                  @click="showInstructorDropdown = true"
                  variant="link"
                  size="sm"
                  class="mt-3"
                >
                  Select an instructor
                </Button>
              </div>
            </CardContent>

            <!-- Instructor Dropdown -->
            <CardContent v-else class="space-y-3 max-h-96 overflow-y-auto">
              <div class="text-sm mb-3 pb-3 border-b">
                <p class="font-medium mb-1">Select a different instructor</p>
                <p class="text-xs text-muted-foreground">Choose from available instructors in your area</p>
              </div>

              <button
                v-for="instructor in availableInstructors"
                :key="instructor.id"
                @click="selectInstructor(instructor)"
                class="w-full cursor-pointer p-3 border rounded-xl transition-all text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                :class="selectedInstructor?.id === instructor.id ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'hover:border-foreground/25 hover:shadow-sm'"
              >
                <div class="flex items-start space-x-3">
                  <Avatar class="h-12 w-12 flex-shrink-0">
                    <AvatarImage v-if="instructor.avatar" :src="instructor.avatar" :alt="instructor.name" />
                    <AvatarFallback class="text-sm font-bold bg-primary/10 text-primary">{{ getInitials(instructor.name) }}</AvatarFallback>
                  </Avatar>
                  <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between mb-1">
                      <h5 class="font-semibold text-sm">{{ instructor.name }}</h5>
                      <Badge v-if="selectedInstructor?.id === instructor.id" variant="default">
                        Current
                      </Badge>
                      <Badge v-else variant="secondary">
                        Available
                      </Badge>
                    </div>
                    <div class="flex items-center space-x-1">
                      <div class="flex">
                        <Star
                          v-for="i in 5"
                          :key="i"
                          :class="['h-3 w-3', i <= Math.floor(instructor.rating) ? 'fill-yellow-400 text-yellow-400' : 'text-muted-foreground']"
                        />
                      </div>
                      <span class="text-xs ml-1">{{ instructor.rating }}</span>
                    </div>
                  </div>
                </div>
              </button>

              <Button
                @click="showInstructorDropdown = false"
                variant="outline"
                class="w-full mt-2"
              >
                Cancel
              </Button>
            </CardContent>
          </Card>

          <!-- Main Sidebar -->
          <OnboardingLeftSidebar />
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-2 order-1 lg:order-2 flex flex-col gap-6">
          <StepIntro
            :step="4"
            title="Choose your start date"
            description="Pick the day and time of your first lesson. Your package carries on weekly from there."
          />

          <Card>

            <CardContent>
              <form @submit.prevent="submit" class="space-y-8">
                <!-- Loading Overlay -->
                <div v-if="loadingCalendar" class="relative">
                  <div class="absolute inset-0 bg-background/75 z-10 flex items-center justify-center rounded-lg">
                    <div class="text-center">
                      <Spinner class="h-8 w-8 mb-2 mx-auto" />
                      <p class="text-sm">Loading calendar for {{ selectedInstructor?.first_name }}...</p>
                    </div>
                  </div>
                </div>

                <!-- Date Selection -->
                <div>
                  <div class="flex items-center justify-between mb-4">
                    <h3 class="flex items-center gap-2 text-base font-bold">
                      <span class="flex size-6 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">1</span>
                      Pick a date
                    </h3>

                    <Button
                      @click.prevent="showCalendarSheet = true"
                      type="button"
                      variant="outline"
                      size="sm"
                      class="cursor-pointer"
                    >
                      <Calendar class="h-4 w-4" />
                      Month view
                    </Button>
                  </div>

                  <div class="flex items-center">
                    <Button
                      @click.prevent="previousWeek"
                      :disabled="weekOffset === 0"
                      type="button"
                      variant="ghost"
                      size="icon"
                      class="mr-2"
                    >
                      <ChevronLeft class="h-4 w-4" />
                    </Button>

                    <div class="flex-1 overflow-x-auto -my-1 py-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                      <div class="flex gap-2">
                        <button v-for="date in visibleDates" :key="date.dateString"
                             type="button"
                             :disabled="!date.available"
                             :aria-pressed="form.date === date.dateString"
                             @click="date.available && selectDate(date.dateString)"
                             class="flex-1 shrink-0 min-w-[72px] rounded-xl border px-2 py-3 text-center transition-all outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                             :class="getDateClasses(date)">
                          <div class="text-[11px] font-semibold uppercase tracking-wider" :class="getDateTextClasses(date)">
                            {{ date.dayName }}
                          </div>
                          <div class="my-0.5 text-2xl font-black leading-none" :class="getDateTextClasses(date)">{{ date.day }}</div>
                          <div class="text-xs" :class="getDateTextClasses(date)">{{ date.monthName }}</div>
                        </button>
                      </div>
                    </div>

                    <Button
                      @click.prevent="nextWeek"
                      type="button"
                      variant="ghost"
                      size="icon"
                      class="ml-2"
                    >
                      <ChevronRight class="h-4 w-4" />
                    </Button>
                  </div>
                </div>

                <!-- Time Slots -->
                <div v-if="form.date">
                  <h3 class="flex items-center gap-2 text-base font-bold mb-1">
                    <span class="flex size-6 items-center justify-center rounded-full bg-primary text-xs font-bold text-primary-foreground">2</span>
                    Pick a time{{ selectedInstructor ? ' with ' + selectedInstructor.first_name : '' }}
                  </h3>
                  <p class="text-sm text-muted-foreground mb-4 pl-8">{{ formatSelectedDate }}</p>

                  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                    <Button
                      v-for="slot in timeSlots"
                      :key="slot.id"
                      @click.prevent="!slot.booked && selectTime(slot)"
                      type="button"
                      :disabled="slot.booked"
                      :variant="form.calendar_item_id === slot.id ? 'default' : 'outline'"
                      class="h-auto flex-col gap-0.5 rounded-xl py-3 cursor-pointer"
                    >
                      <div class="font-bold">
                        {{ slot.displayTime }}
                      </div>
                      <div class="text-xs font-normal opacity-80">
                        {{ getTimeSlotStatus(slot) }}
                      </div>
                    </Button>
                  </div>
                </div>

                <!-- Bookings team only: every package date from the chosen slot, with clashes -->
                <Card v-if="showClashPreview && form.calendar_item_id">
                  <CardHeader class="pb-3">
                    <CardTitle class="flex items-center gap-2 text-base">
                      <CalendarCheck class="h-5 w-5" />
                      Package dates
                    </CardTitle>
                    <CardDescription>
                      Weeks that clash are still booked, marked provisional. Move them from the instructor's diary after booking.
                    </CardDescription>
                  </CardHeader>
                  <CardContent>
                    <div v-if="loadingClashPreview" class="flex items-center gap-2 text-sm text-muted-foreground">
                      <Spinner class="h-4 w-4 animate-spin" />
                      Checking the diary…
                    </div>
                    <template v-else>
                    <Alert v-if="offSlotWeeks.length > 0" class="mb-3">
                      <TriangleAlert class="h-4 w-4" />
                      <AlertTitle>
                        {{ offSlotWeeks.length }} {{ offSlotWeeks.length === 1 ? 'lesson is' : 'lessons are' }} not in a pre-made slot
                      </AlertTitle>
                      <AlertDescription>
                        <p>These are still booked, as new diary items. Check the instructor is happy to teach at these times.</p>
                        <ul class="mt-1 list-disc pl-4">
                          <li v-for="week in offSlotWeeks" :key="week.lesson_number">
                            Lesson {{ week.lesson_number }} · {{ formatPreviewDate(week.date) }} · {{ week.start_time }}–{{ week.end_time }}
                          </li>
                        </ul>
                      </AlertDescription>
                    </Alert>
                    <ul class="divide-y">
                      <li v-for="week in clashPreview" :key="week.lesson_number" class="flex items-start justify-between gap-4 py-2 text-sm">
                        <span class="font-medium">
                          Lesson {{ week.lesson_number }} · {{ formatPreviewDate(week.date) }} · {{ week.start_time }}–{{ week.end_time }}
                        </span>
                        <span class="flex flex-col items-end gap-1 text-right">
                          <span v-if="week.clashes.length === 0" class="flex items-center gap-1 text-muted-foreground">
                            <CheckCircle2 class="h-4 w-4" />
                            Free
                          </span>
                          <template v-else>
                            <Badge variant="destructive" class="gap-1">
                              <TriangleAlert class="h-3 w-3" />
                              Clash
                            </Badge>
                            <span v-for="clash in week.clashes" :key="clash" class="text-xs text-muted-foreground">{{ clash }}</span>
                          </template>
                          <Badge v-if="week.in_slot === false" variant="outline" class="gap-1">
                            <CalendarX class="h-3 w-3" />
                            Not in a slot
                          </Badge>
                        </span>
                      </li>
                    </ul>
                    </template>
                  </CardContent>
                </Card>

                <Alert v-if="page.props.flash?.error" variant="destructive">
                  <AlertTitle>Please choose another time</AlertTitle>
                  <AlertDescription>{{ page.props.flash.error }}</AlertDescription>
                </Alert>

                <!-- Reservation Info -->
                <Alert>
                  <Info class="h-4 w-4" />
                  <AlertTitle>How we hold your lessons</AlertTitle>
                  <AlertDescription>
                    Your lesson times are reserved for {{ holdMinutes }} minutes once you go to payment, and confirmed as soon as you pay. Until then other learners can still book them.{{ selectedInstructor ? ' Your instructor ' + selectedInstructor.first_name + ' will coordinate exact times with you after booking confirmation.' : '' }}
                  </AlertDescription>
                </Alert>

                <!-- Error Messages -->
                <Alert v-if="form.errors.date || form.errors.calendar_item_id || form.errors.start_time || form.errors.end_time || form.errors.instructor_id" variant="destructive">
                  <XCircle class="h-4 w-4" />
                  <AlertTitle>There were errors with your submission</AlertTitle>
                  <AlertDescription>
                    <ul class="list-disc pl-5 space-y-1">
                      <li v-if="form.errors.date">{{ form.errors.date }}</li>
                      <li v-if="form.errors.calendar_item_id">{{ form.errors.calendar_item_id }}</li>
                      <li v-if="form.errors.start_time">{{ form.errors.start_time }}</li>
                      <li v-if="form.errors.end_time">{{ form.errors.end_time }}</li>
                      <li v-if="form.errors.instructor_id">{{ form.errors.instructor_id }}</li>
                    </ul>
                  </AlertDescription>
                </Alert>

                <!-- Navigation -->
                <StepActions>
                  <template #back>
                    <Link :href="step3({ uuid: page.props.enquiry?.id || page.props.uuid }).url">
                      <Button variant="ghost" size="lg" class="cursor-pointer">
                        <ArrowLeft class="h-4 w-4" />
                        Back
                      </Button>
                    </Link>
                  </template>

                  <Button
                    type="submit"
                    size="lg"
                    :disabled="!form.date || !form.calendar_item_id || form.processing"
                    class="min-w-[160px] cursor-pointer"
                  >
                    Continue
                    <Spinner v-if="form.processing" class="h-4 w-4 animate-spin" />
                    <ArrowRight v-if="!form.processing" class="h-4 w-4" />
                  </Button>
                </StepActions>
              </form>
            </CardContent>
          </Card>
        </div>
      </div>
    </main>

    <OnboardingFooter />

    <!-- Calendar Sheet Modal -->
    <Sheet :open="showCalendarSheet" @update:open="showCalendarSheet = $event">
      <SheetContent side="bottom" class="max-h-[80vh] overflow-y-auto">
        <SheetHeader>
          <SheetTitle class="flex items-center gap-2">
            <Calendar class="h-5 w-5" />
            Select a date
          </SheetTitle>
          <div class="flex items-center justify-between mt-4">
            <Button @click="previousMonth" :disabled="!canGoToPreviousMonth" variant="ghost" size="icon">
              <ChevronLeft class="h-4 w-4" />
            </Button>
            <h4 class="flex items-center gap-2 text-lg font-semibold">
              {{ currentMonthYear }}
              <Spinner v-if="loadingMonths > 0" class="h-4 w-4" />
            </h4>
            <Button @click="nextMonth" :disabled="!canGoToNextMonth" variant="ghost" size="icon">
              <ChevronRight class="h-4 w-4" />
            </Button>
          </div>
        </SheetHeader>

        <div class="mt-6 pb-8">
          <div class="grid grid-cols-7 gap-2 mb-2">
            <div v-for="day in ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']" :key="day"
                 class="text-center text-xs font-medium text-muted-foreground py-2">
              {{ day }}
            </div>
          </div>

          <div class="grid grid-cols-7 gap-2">
            <div v-for="n in firstDayOfMonth" :key="`empty-${n}`"></div>
            <Button
              v-for="day in daysInMonth"
              :key="day"
              @click="isDateAvailable(day) && selectDateFromCalendar(day)"
              :disabled="!isDateAvailable(day)"
              :variant="form.date === formatDateString(new Date(currentViewMonth.getFullYear(), currentViewMonth.getMonth(), day)) ? 'default' : 'ghost'"
              class="h-auto p-3"
            >
              {{ day }}
            </Button>
          </div>
        </div>
      </SheetContent>
    </Sheet>

    <!-- Sonner Toast -->
    <Sonner position="top-right" rich-colors />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue'
import { usePage, Link, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Sheet, SheetContent, SheetHeader, SheetTitle } from '@/components/ui/sheet'
import { Spinner } from '@/components/ui/spinner'
import { toast } from '@/components/ui/toast'
import OnboardingHeader from '@/components/Onboarding/OnboardingHeader.vue'
import OnboardingLeftSidebar from '@/components/Onboarding/OnboardingLeftSidebar.vue'
import OnboardingFooter from '@/components/Onboarding/OnboardingFooter.vue'
import StepIntro from '@/components/Onboarding/StepIntro.vue'
import StepActions from '@/components/Onboarding/StepActions.vue'
import { clashPreview as clashPreviewRoute, step3 } from '@/routes/onboarding'
import { availability as instructorAvailabilityRoute } from '@/routes/onboarding/instructor'
import { store } from '@/routes/onboarding/step4'
import { ArrowLeft, ArrowRight, RefreshCw, Star, GraduationCap, Calendar, CalendarCheck, CalendarX, CheckCircle2, ChevronLeft, ChevronRight, Info, TriangleAlert, XCircle } from 'lucide-vue-next'

const props = defineProps({
  uuid: String,
  availability: Object,
  instructor: Object,
  availableInstructors: Array,
  disabledDates: Array,
  maxStepReached: { type: Number, default: 4 },
  holdMinutes: { type: Number, default: 10 },
  // Bookings team "Book lessons for a student" only
  showClashPreview: { type: Boolean, default: false },
  // Bookings team "Book lessons for a student" only: no forward limit on dates
  noForwardLimit: { type: Boolean, default: false }
})

const page = usePage()

// Package dates + clashes for the chosen slot (bookings team only)
const clashPreview = ref([])
const loadingClashPreview = ref(false)

async function loadClashPreview() {
  if (!props.showClashPreview || !form.calendar_item_id) {
    clashPreview.value = []
    return
  }

  loadingClashPreview.value = true
  try {
    const response = await axios.get(
      clashPreviewRoute({ uuid: props.uuid || page.props.enquiry?.id || page.props.uuid }, { query: { calendar_item_id: form.calendar_item_id } }).url
    )
    clashPreview.value = response.data.weeks || []
  } catch {
    clashPreview.value = []
  } finally {
    loadingClashPreview.value = false
  }
}

const offSlotWeeks = computed(() => clashPreview.value.filter((week) => week.in_slot === false))

function formatPreviewDate(date) {
  return new Date(date).toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' })
}

const showInstructorDropdown = ref(false)
const showCalendarSheet = ref(false)
const weekOffset = ref(0)
const currentViewMonth = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1))
const loadingCalendar = ref(false)
// Suppresses the date/slot watchers while we programmatically pre-select,
// so initialization doesn't wipe the chosen slot or fire toasts on load
const initializing = ref(false)

const form = useForm({
  date: page.props.enquiry?.data?.steps?.step4?.date || '',
  calendar_item_id: page.props.enquiry?.data?.steps?.step4?.calendar_item_id || null,
  start_time: page.props.enquiry?.data?.steps?.step4?.start_time || '',
  end_time: page.props.enquiry?.data?.steps?.step4?.end_time || '',
  instructor_id: page.props.enquiry?.data?.steps?.step4?.instructor_id || props.instructor?.id || 1
})

const selectedInstructor = ref(props.instructor || null)

function getInitials(name) {
  if (!name) return ''
  return name
    .split(' ')
    .map(part => part.charAt(0))
    .join('')
    .toUpperCase()
    .slice(0, 2)
}

// Use instructors from database
const availableInstructors = ref(props.availableInstructors || [])

// Staff bookings only: availability for months fetched after page load
const laterMonthDates = ref([])

// Page-load availability plus any later months, by date
const availabilityDates = computed(() => {
  const byDate = new Map((props.availability?.dates || []).map(d => [d.date, d]))
  laterMonthDates.value.forEach(d => byDate.set(d.date, d))
  return [...byDate.values()]
})

// Get time slots for the selected date
const timeSlots = computed(() => {
  if (!form.date) {
    return []
  }

  const selectedDateData = availabilityDates.value.find(d => d.date === form.date)
  if (!selectedDateData || !selectedDateData.slots) {
    return []
  }

  return selectedDateData.slots.map(slot => ({
    id: slot.id,
    time: slot.start_time,
    endTime: slot.end_time,
    displayTime: formatTimeDisplay(slot.start_time) + ' - ' + formatTimeDisplay(slot.end_time),
    booked: false // All returned slots are available
  }))
})

function formatTimeDisplay(time) {
  if (!time) return ''
  const parts = time.split(':')
  if (parts.length !== 2) return time

  const [hour, minute] = parts
  const h = parseInt(hour)
  const ampm = h >= 12 ? 'PM' : 'AM'
  const displayHour = h > 12 ? h - 12 : (h === 0 ? 12 : h)
  return `${displayHour}:${minute} ${ampm}`
}

const visibleDates = computed(() => {
  const dates = []
  const today = new Date()
  today.setHours(0, 0, 0, 0)

  // Always show 7 days starting from today (even if not available)
  const startDate = new Date(today)
  startDate.setDate(startDate.getDate() + (weekOffset.value * 7))

  for (let i = 0; i < 7; i++) {
    const date = new Date(startDate)
    date.setDate(date.getDate() + i)
    const dateString = formatDateString(date)

    // Check if this date is in our availability data
    let available = false
    const availableDate = availabilityDates.value.find(d => d.date === dateString)
    available = availableDate?.has_availability || false

    // Enforce 2-day minimum advance booking
    const daysDiff = Math.floor((date - today) / (1000 * 60 * 60 * 24))
    if (daysDiff < 2) {
      available = false
    }

    dates.push({
      date: date,
      dateString: dateString,
      dayName: date.toLocaleDateString('en-US', { weekday: 'short' }),
      day: date.getDate(),
      monthName: date.toLocaleDateString('en-US', { month: 'short' }),
      available: available,
      isToday: daysDiff === 0,
      isTomorrow: daysDiff === 1
    })
  }

  return dates
})

const formatSelectedDate = computed(() => {
  if (!form.date) return ''
  const date = new Date(form.date)
  return date.toLocaleDateString('en-US', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
})

const currentMonthYear = computed(() => {
  return currentViewMonth.value.toLocaleDateString('en-US', {
    month: 'long',
    year: 'numeric'
  })
})

const firstDayOfMonth = computed(() => {
  const date = new Date(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth(), 1)
  return date.getDay()
})

const daysInMonth = computed(() => {
  const date = new Date(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth() + 1, 0)
  return date.getDate()
})

// Last month covered by the availability data — month nav is clamped to this
const lastAvailableMonth = computed(() => {
  const dates = props.availability?.dates
  if (!dates?.length) return null
  const [year, month] = dates[dates.length - 1].date.split('-').map(Number)
  return new Date(year, month - 1, 1)
})

const canGoToPreviousMonth = computed(() => {
  const today = new Date()
  const currentMonth = new Date(today.getFullYear(), today.getMonth(), 1)
  return currentViewMonth.value > currentMonth
})

const canGoToNextMonth = computed(() => {
  if (props.noForwardLimit) return true
  if (!lastAvailableMonth.value) return false
  const nextMonthStart = new Date(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth() + 1, 1)
  return nextMonthStart <= lastAvailableMonth.value
})

// Staff bookings: the page loads the same 8-week window as learners get;
// each later month is fetched once, when it is first brought into view.
const INITIAL_WINDOW_DAYS = 56
const fetchedMonths = new Set()
const loadingMonths = ref(0)

function monthKey(year, monthIndex) {
  return `${year}-${String(monthIndex + 1).padStart(2, '0')}`
}

function isInsideInitialWindow(year, monthIndex) {
  const windowEnd = new Date()
  windowEnd.setHours(0, 0, 0, 0)
  // One day short of the server's window, so a timezone difference never leaves a gap
  windowEnd.setDate(windowEnd.getDate() + INITIAL_WINDOW_DAYS - 1)
  return new Date(year, monthIndex + 1, 0) <= windowEnd
}

async function ensureMonthLoaded(year, monthIndex) {
  if (!props.noForwardLimit || !form.instructor_id) return
  if (isInsideInitialWindow(year, monthIndex)) return

  const instructorId = form.instructor_id
  const key = monthKey(year, monthIndex)
  const cacheKey = `${instructorId}:${key}`
  if (fetchedMonths.has(cacheKey)) return
  fetchedMonths.add(cacheKey)

  loadingMonths.value++
  try {
    const response = await axios.get(
      instructorAvailabilityRoute(
        { uuid: props.uuid || page.props.enquiry?.id || page.props.uuid, instructor: instructorId },
        { query: { month: key } }
      ).url
    )
    // Ignore a late response for an instructor who is no longer selected
    if (form.instructor_id === instructorId) {
      laterMonthDates.value = [...laterMonthDates.value, ...(response.data.availability?.dates || [])]
    }
  } catch {
    fetchedMonths.delete(cacheKey)
    toast({ title: 'Failed to load availability for that month', variant: 'destructive' })
  } finally {
    loadingMonths.value--
  }
}

function ensureDatesLoaded(dates) {
  const seen = new Set()
  dates.forEach(date => {
    const key = monthKey(date.getFullYear(), date.getMonth())
    if (!seen.has(key)) {
      seen.add(key)
      ensureMonthLoaded(date.getFullYear(), date.getMonth())
    }
  })
}

watch(currentViewMonth, (month) => ensureMonthLoaded(month.getFullYear(), month.getMonth()))
watch(visibleDates, (dates) => ensureDatesLoaded(dates.map(d => d.date)))

// Watch for changes and show toast
watch(() => form.date, () => {
  if (initializing.value) return
  if (form.date) {
    // Reset time selection when date changes
    form.calendar_item_id = null
    form.start_time = ''
    form.end_time = ''
    toast({ title: 'Date selected' })
  }
})

watch(() => form.calendar_item_id, () => {
  loadClashPreview()
  if (initializing.value) return
  if (form.calendar_item_id) {
    toast({ title: 'Time slot selected' })
  }
})

function formatDateString(date) {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

function getDateClasses(date) {
  if (!date.available) {
    return 'bg-muted/40 opacity-50 cursor-not-allowed'
  }
  if (form.date === date.dateString) {
    return 'border-primary bg-primary shadow-md cursor-pointer'
  }
  return 'bg-card hover:border-foreground/25 hover:shadow-sm cursor-pointer'
}

function getDateTextClasses(date) {
  if (!date.available) {
    return 'text-muted-foreground'
  }
  if (form.date === date.dateString) {
    return 'text-primary-foreground'
  }
  return ''
}

function getTimeSlotStatus(slot) {
  if (slot.booked) return 'Booked'
  if (form.calendar_item_id === slot.id) return 'Selected'
  return 'Available'
}

function isDateAvailable(day) {
  const date = new Date(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth(), day)
  date.setHours(0, 0, 0, 0)
  const dateString = formatDateString(date)

  // First check 2-day minimum requirement
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  const daysDiff = Math.floor((date - today) / (1000 * 60 * 60 * 24))

  if (daysDiff < 2) {
    return false // Cannot book today or tomorrow
  }

  // Then check if date exists in availability data
  const availableDate = availabilityDates.value.find(d => d.date === dateString)
  return availableDate?.has_availability || false
}

function selectDate(dateString) {
  form.date = dateString
}

function daysFromToday(dateString) {
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  const [year, month, day] = dateString.split('-').map(Number)
  return Math.floor((new Date(year, month - 1, day) - today) / (1000 * 60 * 60 * 24))
}

// Scroll the week carousel and month view so the given date is visible
function revealDate(dateString) {
  weekOffset.value = Math.max(0, Math.floor(daysFromToday(dateString) / 7))
  const [year, month] = dateString.split('-').map(Number)
  currentViewMonth.value = new Date(year, month - 1, 1)
}

function defaultAvailableDate() {
  const dates = props.availability?.dates
  if (!dates?.length) return null
  const defaultIndex = props.availability.default_selected_index
  if (defaultIndex !== null && defaultIndex !== undefined && dates[defaultIndex]?.has_availability) {
    return dates[defaultIndex]
  }
  return dates.find(d => d.has_availability) || null
}

// Pre-select the instructor's next available date, bring it into view,
// and pre-select its first open time slot
function applyDefaultSelection() {
  const target = defaultAvailableDate()
  if (!target) return

  initializing.value = true
  selectDate(target.date)
  revealDate(target.date)

  const firstSlot = timeSlots.value.find(s => !s.booked)
  if (firstSlot) {
    selectTime(firstSlot)
  }

  nextTick(() => {
    initializing.value = false
  })
}

function selectTime(slot) {
  form.calendar_item_id = slot.id
  form.start_time = slot.time
  form.end_time = slot.endTime
}

async function selectInstructor(instructor) {
  selectedInstructor.value = instructor
  showInstructorDropdown.value = false
  form.instructor_id = instructor.id

  // Show loading state
  loadingCalendar.value = true

  // Fetch calendar for the selected instructor
  try {
    const response = await axios.get(`/onboarding/${props.uuid}/instructor/${instructor.id}/availability`)
    const data = response.data

    if (data.availability) {
      // Update the props availability data
      props.availability.dates = data.availability.dates
      props.availability.default_selected_index = data.availability.default_selected_index
      fetchedMonths.clear()
      laterMonthDates.value = []

      // Reset date selection to force re-selection with new availability
      form.date = ''
      form.calendar_item_id = null
      form.start_time = ''
      form.end_time = ''

      // Pre-select the new instructor's next available date and slot
      applyDefaultSelection()

      // Staff bookings: reload any later month still in view for the new instructor
      ensureMonthLoaded(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth())
      ensureDatesLoaded(visibleDates.value.map(d => d.date))

      // Show confirmation toast
      toast({ title: 'Instructor changed successfully' })
    }
  } catch (error) {
    console.error('Failed to fetch instructor availability:', error)
    toast({ title: 'Failed to load instructor calendar', variant: 'destructive' })
  } finally {
    loadingCalendar.value = false
  }
}

function selectDateFromCalendar(day) {
  const date = new Date(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth(), day)
  const dateString = formatDateString(date)
  selectDate(dateString)
  showCalendarSheet.value = false
}

function previousWeek() {
  if (weekOffset.value > 0) {
    weekOffset.value--
  }
}

function nextWeek() {
  if (props.noForwardLimit) {
    weekOffset.value++
    return
  }

  // Only allow next while the availability window (last known date) is in view
  const dates = props.availability?.dates
  if (!dates?.length) return
  const maxWeeks = Math.floor(daysFromToday(dates[dates.length - 1].date) / 7)
  if (weekOffset.value < maxWeeks) {
    weekOffset.value++
  }
}

function previousMonth() {
  if (!canGoToPreviousMonth.value) return
  currentViewMonth.value = new Date(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth() - 1, 1)
}

function nextMonth() {
  if (!canGoToNextMonth.value) return
  currentViewMonth.value = new Date(currentViewMonth.value.getFullYear(), currentViewMonth.value.getMonth() + 1, 1)
}

function submit() {
  form.post(store({ uuid: props.uuid || page.props.enquiry?.id || page.props.uuid }).url)
}

onMounted(() => {
  // A slot saved on an earlier visit never triggers the slot watcher
  if (form.calendar_item_id) {
    loadClashPreview()
  }

  if (form.date) {
    // Resuming with a previously saved date — bring it into view and
    // restore a slot selection if none was saved
    initializing.value = true
    revealDate(form.date)
    if (!form.calendar_item_id) {
      const firstSlot = timeSlots.value.find(s => !s.booked)
      if (firstSlot) {
        selectTime(firstSlot)
      }
    }
    nextTick(() => {
      initializing.value = false
    })
  } else {
    // Fresh visit — pre-select the next available date and its first slot
    applyDefaultSelection()
  }
})
</script>

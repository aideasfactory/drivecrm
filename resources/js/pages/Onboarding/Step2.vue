<template>
  <div class="onboarding-theme flex min-h-screen flex-col">
    <OnboardingHeader :current-step="currentStep" :total-steps="totalSteps" :max-step-reached="maxStepReached" />

    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Sidebar -->
        <div class="lg:col-span-1 order-2 lg:order-1">
          <OnboardingLeftSidebar />
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-2 order-1 lg:order-2 flex flex-col gap-6">
          <StepIntro
            :step="2"
            title="Select your instructor"
            description="These instructors cover your pick-up area. Choose the one that suits you best."
          />

          <Card>
            <CardContent>
              <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <!-- Map Section -->
                <div class="order-2 xl:order-1">
                  <div class="relative h-[320px] overflow-hidden rounded-xl border xl:h-[520px] xl:sticky xl:top-24">
                    <InstructorMap
                      v-if="googleMapsApiKey"
                      :api-key="googleMapsApiKey"
                      :user-postcode="postcode"
                      :instructors="filteredInstructors"
                      :selected-instructor-id="selectedInstructor"
                      @instructor-selected="selectInstructor"
                      @map-loaded="onMapLoaded"
                    />
                    <div v-else class="absolute inset-0 flex items-center justify-center bg-muted/50">
                      <div class="text-center">
                        <MapPin class="h-10 w-10 mx-auto mb-3 text-muted-foreground" />
                        <p class="font-medium">Map unavailable</p>
                        <p class="text-sm text-muted-foreground">Google Maps API key not configured</p>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Instructor List Section -->
                <div class="order-1 xl:order-2 min-w-0">
                  <!-- Transmission Filter -->
                  <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-sm font-semibold">
                      {{ filteredInstructors.length }} {{ filteredInstructors.length === 1 ? 'instructor' : 'instructors' }} near
                      <span class="uppercase">{{ postcode }}</span>
                    </p>
                    <div class="inline-flex rounded-lg border bg-muted/50 p-1" role="group" aria-label="Transmission type">
                      <button
                        v-for="filter in transmissionFilters"
                        :key="filter.value"
                        type="button"
                        :aria-pressed="selectedTransmission === filter.value"
                        :class="[
                          'cursor-pointer rounded-md px-3 py-1.5 text-xs font-semibold transition-colors',
                          selectedTransmission === filter.value
                            ? 'bg-card text-foreground shadow-sm'
                            : 'text-muted-foreground hover:text-foreground',
                        ]"
                        @click="setTransmissionFilter(filter.value)"
                      >
                        {{ filter.label }}
                      </button>
                    </div>
                  </div>

                  <!-- Instructor Cards -->
                  <div class="space-y-3" role="radiogroup" aria-label="Instructors">
                    <div
                      v-for="instructor in displayedInstructors"
                      :key="instructor.id"
                      role="radio"
                      :aria-checked="selectedInstructor === instructor.id"
                      tabindex="0"
                      :class="[
                        'group relative cursor-pointer rounded-xl border bg-card p-4 transition-all outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                        selectedInstructor === instructor.id
                          ? 'border-primary bg-primary/[0.03] ring-1 ring-primary shadow-sm'
                          : 'hover:border-foreground/25 hover:shadow-sm',
                      ]"
                      @click="selectInstructor(instructor.id)"
                      @keydown.enter.prevent="selectInstructor(instructor.id)"
                      @keydown.space.prevent="selectInstructor(instructor.id)"
                    >
                      <div class="flex items-center gap-4">
                        <Avatar class="size-14 shrink-0">
                          <AvatarImage v-if="instructor.avatar" :src="instructor.avatar" :alt="instructor.name" />
                          <AvatarFallback class="text-base font-bold bg-primary/10 text-primary">{{ getInitials(instructor.name) }}</AvatarFallback>
                        </Avatar>

                        <div class="min-w-0 flex-1">
                          <TopChoiceBadge v-if="instructor.priority" class="mb-1.5">Top Pick</TopChoiceBadge>
                          <h4 class="truncate text-base font-bold">{{ instructor.name }}</h4>
                          <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                            <span
                              v-for="transmission in transmissionsFor(instructor)"
                              :key="transmission"
                              class="inline-flex items-center gap-1"
                            >
                              <Car class="size-3.5" />
                              {{ transmission === 'manual' ? 'Manual' : 'Automatic' }}
                            </span>
                            <span class="inline-flex items-center gap-1">
                              <MapPin class="size-3.5" />
                              Covers your area
                            </span>
                          </div>
                          <p class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-muted px-2 py-1 text-xs font-medium">
                            <Calendar class="size-3.5 text-primary" />
                            Next available: {{ instructor.next_available }}
                          </p>
                        </div>

                        <span
                          aria-hidden="true"
                          :class="[
                            'flex size-6 shrink-0 items-center justify-center rounded-full border-2 transition-colors',
                            selectedInstructor === instructor.id
                              ? 'border-primary bg-primary text-primary-foreground'
                              : 'border-input group-hover:border-foreground/40',
                          ]"
                        >
                          <Check v-if="selectedInstructor === instructor.id" class="size-3.5" stroke-width="3" />
                        </span>
                      </div>
                    </div>

                    <!-- No instructors cover this postcode -->
                    <div v-if="instructors.length === 0" class="rounded-xl border border-dashed px-6 py-10 text-center">
                      <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-muted">
                        <SearchX class="size-7 text-muted-foreground" />
                      </span>
                      <h4 class="font-bold text-base mb-2">No instructors cover your area yet</h4>
                      <p class="text-sm text-muted-foreground mb-6">
                        We couldn't find an instructor covering {{ postcode }}. Double-check your
                        postcode, or email us and we'll let you know as soon as an instructor
                        becomes available in your area.
                      </p>
                      <div class="flex flex-col items-stretch gap-3 max-w-xs mx-auto">
                        <Button @click="goBack" type="button" variant="outline" class="w-full">
                          <ArrowLeft class="mr-2 h-4 w-4" />
                          Change postcode
                        </Button>
                        <a :href="emailHref" class="block w-full">
                          <Button type="button" class="w-full">
                            <Mail class="mr-2 h-4 w-4" />
                            Email {{ contact.email }}
                          </Button>
                        </a>
                      </div>
                    </div>

                    <!-- Instructors exist, but none match the transmission filter -->
                    <div v-else-if="filteredInstructors.length === 0" class="rounded-xl border border-dashed px-6 py-8 text-center">
                      <Users class="h-8 w-8 mx-auto mb-3 text-muted-foreground" />
                      <h4 class="font-bold text-base mb-1">No {{ selectedTransmission }} instructors available</h4>
                      <p class="text-sm text-muted-foreground">Try a different transmission type above.</p>
                    </div>
                  </div>

                  <!-- Load More -->
                  <div v-if="filteredInstructors.length > visibleCount" class="mt-4">
                    <Button
                      @click="loadMoreInstructors"
                      variant="outline"
                      class="w-full cursor-pointer"
                    >
                      <ChevronDown class="h-4 w-4" />
                      Show {{ filteredInstructors.length - visibleCount }} more
                    </Button>
                  </div>
                </div>
              </div>

              <!-- Form Actions -->
              <StepActions class="mt-8">
                <template #back>
                  <Button
                    @click="goBack"
                    variant="ghost"
                    size="lg"
                    class="cursor-pointer"
                  >
                    <ArrowLeft class="h-4 w-4" />
                    Back
                  </Button>
                </template>
                <Button
                  @click="submit"
                  :disabled="!selectedInstructor || form.processing"
                  size="lg"
                  class="min-w-[160px] cursor-pointer"
                >
                  Continue
                  <Spinner v-if="form.processing" class="h-4 w-4 animate-spin" />
                  <ArrowRight v-if="!form.processing" class="h-4 w-4" />
                </Button>
              </StepActions>
            </CardContent>
          </Card>
        </div>
      </div>
    </main>

    <OnboardingFooter />

    <!-- Instructor Info Dialog -->
    <Dialog v-model:open="showModal">
      <DialogContent class="max-w-2xl max-h-[90vh] overflow-y-auto">
        <DialogHeader>
          <DialogTitle>Instructor Details</DialogTitle>
        </DialogHeader>
        <div v-if="modalInstructor" class="space-y-6">
          <div class="flex items-start space-x-4">
            <Avatar class="h-24 w-24">
              <AvatarImage v-if="modalInstructor.avatar" :src="modalInstructor.avatar" :alt="modalInstructor.name" />
              <AvatarFallback class="text-2xl font-semibold">{{ getInitials(modalInstructor.name) }}</AvatarFallback>
            </Avatar>
            <div class="flex-1">
              <h4 class="text-2xl font-bold mb-1">{{ modalInstructor.name }}</h4>
              <div class="flex items-center mb-3">
                <div class="flex">
                  <Star
                    v-for="i in 5"
                    :key="i"
                    class="h-4 w-4"
                    :class="i <= Math.floor(modalInstructor.rating) ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300'"
                  />
                </div>
                <span class="text-sm ml-2">{{ modalInstructor.rating }}</span>
              </div>
              <div class="flex flex-wrap gap-2">
                <Badge variant="secondary">
                  <Clock class="mr-1 h-3 w-3" />
                  {{ modalInstructor.experience }} experience
                </Badge>
                <Badge variant="secondary">
                  <TrendingUp class="mr-1 h-3 w-3" />
                  {{ modalInstructor.passRate }} pass rate
                </Badge>
                <Badge variant="secondary">
                  <Users class="mr-1 h-3 w-3" />
                  {{ modalInstructor.totalStudents }} students
                </Badge>
              </div>
            </div>
          </div>

          <div>
            <h5 class="font-semibold mb-3 flex items-center">
              <User class="mr-2 h-4 w-4" />
              About
            </h5>
            <p class="leading-relaxed">{{ modalInstructor.bio }}</p>
          </div>

          <div>
            <h5 class="font-semibold mb-3 flex items-center">
              <Star class="mr-2 h-4 w-4" />
              Specialties
            </h5>
            <div class="flex flex-wrap gap-2">
              <Badge
                v-for="specialty in modalInstructor.specialties"
                :key="specialty"
                variant="outline"
              >
                {{ specialty }}
              </Badge>
            </div>
          </div>

          <div>
            <h5 class="font-semibold mb-3 flex items-center">
              <Award class="mr-2 h-4 w-4" />
              Qualifications
            </h5>
            <ul class="space-y-2">
              <li
                v-for="qualification in modalInstructor.qualifications"
                :key="qualification"
                class="flex items-start"
              >
                <CircleCheck class="mr-2 mt-0.5 h-4 w-4 flex-shrink-0" />
                <span>{{ qualification }}</span>
              </li>
            </ul>
          </div>

          <div>
            <h5 class="font-semibold mb-3 flex items-center">
              <Languages class="mr-2 h-4 w-4" />
              Languages
            </h5>
            <div class="flex flex-wrap gap-2">
              <Badge
                v-for="language in modalInstructor.languages"
                :key="language"
                variant="secondary"
              >
                {{ language }}
              </Badge>
            </div>
          </div>
        </div>
      </DialogContent>
    </Dialog>

    <!-- Sonner Toast -->
    <Sonner position="top-right" rich-colors />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { usePage, useForm, router } from '@inertiajs/vue3'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Avatar, AvatarImage, AvatarFallback } from '@/components/ui/avatar'
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog'
import { Spinner } from '@/components/ui/spinner'
import { toast } from '@/components/ui/toast'
import InstructorMap from '@/components/Onboarding/InstructorMap.vue'
import OnboardingHeader from '@/components/Onboarding/OnboardingHeader.vue'
import OnboardingLeftSidebar from '@/components/Onboarding/OnboardingLeftSidebar.vue'
import OnboardingFooter from '@/components/Onboarding/OnboardingFooter.vue'
import StepIntro from '@/components/Onboarding/StepIntro.vue'
import StepActions from '@/components/Onboarding/StepActions.vue'
import TopChoiceBadge from '@/components/Onboarding/TopChoiceBadge.vue'
import { useSchoolContact } from '@/composables/useSchoolContact'
import {
  ArrowLeft,
  ArrowRight,
  MapPin,
  Info,
  Star,
  Calendar,
  Check,
  ChevronDown,
  Clock,
  TrendingUp,
  Users,
  User,
  Award,
  CircleCheck,
  Languages,
  Car,
  Mail,
  SearchX
} from 'lucide-vue-next'

const props = defineProps({
  uuid: String,
  currentStep: Number,
  totalSteps: Number,
  stepData: Object,
  postcode: String,
  instructors: Array,
  googleMapsApiKey: String,
  maxStepReached: { type: Number, default: 2 }
})

const page = usePage()
const { contact, emailHref } = useSchoolContact()

const INITIAL_VISIBLE_COUNT = 5

const selectedInstructor = ref(null)
const selectedTransmission = ref('all')
const showModal = ref(false)
const modalInstructor = ref(null)
const visibleCount = ref(INITIAL_VISIBLE_COUNT)

const form = useForm({
  instructor_id: null
})

const postcode = computed(() => {
  return props.postcode || page.props.postcode || 'SW1A 1AA'
})

const transmissionFilters = [
  { value: 'all', label: 'All' },
  { value: 'manual', label: 'Manual' },
  { value: 'automatic', label: 'Automatic' }
]

// Use instructor data from props
const instructors = computed(() => props.instructors || [])

const filteredInstructors = computed(() => {
  if (selectedTransmission.value === 'all') {
    return instructors.value
  }
  return instructors.value.filter(instructor =>
    instructor.transmission_type === selectedTransmission.value ||
    instructor.transmission_type === 'both'
  )
})

const displayedInstructors = computed(() =>
  filteredInstructors.value.slice(0, visibleCount.value)
)

function transmissionsFor(instructor): string[] {
  if (instructor.transmission_type === 'both') {
    return ['manual', 'automatic']
  }
  return instructor.transmission_type ? [instructor.transmission_type] : []
}

function getInitials(name: string): string {
  return name
    .split(' ')
    .map(part => part.charAt(0))
    .join('')
    .toUpperCase()
    .slice(0, 2)
}

function setTransmissionFilter(filter) {
  selectedTransmission.value = filter
  visibleCount.value = INITIAL_VISIBLE_COUNT
}

function selectInstructor(instructorId) {
  selectedInstructor.value = instructorId
  form.instructor_id = instructorId

  // Selecting from a map pin can target an instructor beyond the visible
  // list slice — expand the list so the selected card is on screen
  const index = filteredInstructors.value.findIndex(i => i.id === instructorId)
  if (index >= visibleCount.value) {
    visibleCount.value = index + 1
  }

  // Show success toast using Sonner
  toast({ title: 'Instructor selected', description: 'You can continue to the next step' })
}

function showInstructorInfo(instructor) {
  modalInstructor.value = instructor
  showModal.value = true
}

function loadMoreInstructors() {
  visibleCount.value += INITIAL_VISIBLE_COUNT
}

function onMapLoaded() {
  console.log('Map loaded successfully')
}

function goBack() {
  router.get(`/onboarding/${props.uuid}/step/1`)
}

function submit() {
  if (!selectedInstructor.value) {
    toast({ title: 'Please select an instructor', description: 'You must select an instructor before continuing', variant: 'destructive' })
    return
  }

  form.post(`/onboarding/${props.uuid}/step/2`, {
    onSuccess: () => {
      toast({ title: 'Instructor saved!', description: 'Moving to the next step...' })
    },
    onError: (errors) => {
      toast({ title: 'Failed to save instructor', description: JSON.stringify(errors), variant: 'destructive'
      })
    }
  })
}

// Load existing selection if any
onMounted(() => {
  const existingSelection = props.stepData?.instructor_id
  if (existingSelection) {
    selectedInstructor.value = parseInt(existingSelection)
    form.instructor_id = parseInt(existingSelection)
  }
})
</script>

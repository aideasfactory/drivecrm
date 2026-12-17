<template>
  <div class="onboarding-theme flex min-h-screen flex-col">
    <OnboardingHeader :current-step="3" :total-steps="6" :max-step-reached="maxStepReached" />

    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Sidebar -->
        <div class="order-2 lg:order-1">
          <OnboardingLeftSidebar>
            <template #extra-content>
              <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-muted-foreground">Your selection</h4>
              <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                  <dt class="text-muted-foreground">Area</dt>
                  <dd class="font-semibold uppercase">{{ postcode }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                  <dt class="text-muted-foreground">Instructor</dt>
                  <dd class="font-semibold text-right">{{ selectedInstructor?.name || 'None selected' }}</dd>
                </div>
              </dl>
            </template>
          </OnboardingLeftSidebar>
        </div>

        <!-- Main Content -->
        <div class="lg:col-span-2 order-1 lg:order-2 flex flex-col gap-6">
          <StepIntro
            :step="3"
            title="Pick a package"
            description="Choose the lesson package that works best for you. Pay in full or spread it weekly."
          >
            <Badge v-if="discount" variant="destructive" class="mt-1 text-sm">
              <Tag class="size-3.5" />
              {{ discount.summary }} &mdash; {{ discount.code || discount.label }}
            </Badge>
          </StepIntro>

          <Card>
            <CardContent>
              <form @submit.prevent="submit">
                <div
                  v-if="packages && packages.length > 0"
                  class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-3 mb-6"
                  role="radiogroup"
                  aria-label="Lesson packages"
                >
                  <div
                    v-for="pkg in packages"
                    :key="pkg.id"
                    role="radio"
                    :aria-checked="isPackageSelected(pkg.id)"
                    tabindex="0"
                    :class="[
                      'group relative flex h-full cursor-pointer flex-col rounded-2xl border bg-card p-5 transition-all duration-200 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                      isPackageSelected(pkg.id)
                        ? 'border-primary ring-2 ring-primary shadow-md'
                        : pkg.promoted
                          ? 'border-primary/50 shadow-sm hover:shadow-md'
                          : 'hover:border-foreground/25 hover:shadow-md',
                    ]"
                    @click="selectPackage(pkg.id)"
                    @keydown.enter.prevent="selectPackage(pkg.id)"
                    @keydown.space.prevent="selectPackage(pkg.id)"
                  >
                    <!-- Top choice pill, sitting on the top edge -->
                    <TopChoiceBadge v-if="pkg.promoted" class="absolute -top-3 left-1/2 -translate-x-1/2" />

                    <!-- Selected indicator -->
                    <span
                      aria-hidden="true"
                      :class="[
                        'absolute right-4 top-4 flex size-6 items-center justify-center rounded-full border-2 transition-colors',
                        isPackageSelected(pkg.id)
                          ? 'border-primary bg-primary text-primary-foreground'
                          : 'border-input group-hover:border-foreground/40',
                      ]"
                    >
                      <Check v-if="isPackageSelected(pkg.id)" class="size-3.5" stroke-width="3" />
                    </span>

                    <div class="flex items-center gap-3 pr-8">
                      <span
                        :class="[
                          'flex size-10 shrink-0 items-center justify-center rounded-xl',
                          pkg.promoted || isPackageSelected(pkg.id) ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground',
                        ]"
                      >
                        <component :is="getPackageIcon(pkg)" class="size-5" />
                      </span>
                      <div class="min-w-0">
                        <h3 class="text-base font-bold leading-tight">{{ pkg.name }}</h3>
                        <p class="text-xs text-muted-foreground">{{ pkg.lessons_count }} lessons</p>
                      </div>
                    </div>
                    <Badge
                      v-if="pkg.visible_to_pupils === false"
                      variant="secondary"
                      class="mt-3"
                    >
                      Private
                    </Badge>

                    <div class="mt-5">
                      <template v-if="discount">
                        <div class="text-sm text-muted-foreground line-through">{{ pkg.total_price }}</div>
                        <div class="text-3xl font-black tracking-tight text-green-600 dark:text-green-400">{{ pkg.total_with_fees }}</div>
                      </template>
                      <div v-else class="text-3xl font-black tracking-tight">{{ pkg.total_with_fees }}</div>
                      <p v-if="pkg.allows_weekly_payment" class="mt-3 inline-flex items-center gap-1.5 rounded-md bg-primary/10 px-2 py-1 text-xs font-bold text-primary">
                        <CalendarClock class="size-3.5" />
                        Pay weekly options available
                      </p>
                      <p v-if="pkg.allows_weekly_payment" class="mt-1.5 text-xs text-muted-foreground">
                        or <span class="font-semibold text-foreground">{{ pkg.weekly_payment }}</span> per lesson if paid weekly<template v-if="pkg.test_pass_guarantee"> (+ {{ pkg.test_pass_guarantee }} guarantee with the first payment)</template>
                      </p>
                    </div>

                    <dl class="mt-4 space-y-1.5 border-t pt-4 text-xs">
                      <div class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">Lessons</dt>
                        <dd class="font-medium">{{ pkg.discounted_lessons_price || pkg.formatted_total_price }}</dd>
                      </div>
                      <div v-if="pkg.booking_fee !== '£0.00'" class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">Booking fee</dt>
                        <dd class="font-medium">{{ pkg.booking_fee }}</dd>
                      </div>
                      <div v-if="pkg.digital_fee !== '£0.00'" class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">Digital fee</dt>
                        <dd class="font-medium">{{ pkg.digital_fee }}</dd>
                      </div>
                      <div v-if="pkg.test_pass_guarantee" class="flex justify-between gap-2">
                        <dt class="text-muted-foreground">Pass Your Test Guarantee</dt>
                        <dd class="font-medium">{{ pkg.test_pass_guarantee }}</dd>
                      </div>
                    </dl>

                    <p v-if="pkg.description" class="mt-4 text-xs leading-relaxed text-muted-foreground">{{ pkg.description }}</p>

                    <div class="mt-auto pt-5">
                      <Button
                        type="button"
                        :variant="isPackageSelected(pkg.id) ? 'default' : 'outline'"
                        class="w-full cursor-pointer"
                        @click.stop.prevent="selectPackage(pkg.id)"
                      >
                        <Check v-if="isPackageSelected(pkg.id)" class="h-4 w-4" />
                        {{ isPackageSelected(pkg.id) ? 'Selected' : 'Choose package' }}
                      </Button>
                    </div>
                  </div>
                </div>

                <div v-else class="mb-6 rounded-xl border border-dashed py-12 text-center">
                  <span class="mx-auto mb-4 flex size-14 items-center justify-center rounded-full bg-muted">
                    <AlertTriangle class="size-7 text-muted-foreground" />
                  </span>
                  <p class="text-muted-foreground">No packages available for the selected instructor.</p>
                  <Link
                    :href="step2({ uuid: uuid }).url"
                    class="font-semibold mt-4 inline-block underline underline-offset-4 hover:text-primary"
                  >
                    Go back and select another instructor
                  </Link>
                </div>

                <p v-if="packages && packages.length > 0" class="mb-2 flex items-start gap-2 text-sm text-muted-foreground">
                  <Info class="mt-0.5 size-4 shrink-0" />
                  Prices may vary by area and instructor. Your final price will be confirmed before payment.
                </p>

                <StepActions class="mt-6">
                  <template #back>
                    <Link :href="step2({ uuid: uuid }).url">
                      <Button variant="ghost" size="lg" class="cursor-pointer">
                        <ArrowLeft class="h-4 w-4" />
                        Back
                      </Button>
                    </Link>
                  </template>
                  <Button
                    v-if="packages && packages.length > 0"
                    type="submit"
                    size="lg"
                    :disabled="selectedPackageId === null || form.processing"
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

    <!-- Sonner Toast -->
    <Sonner position="top-right" rich-colors />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { usePage, useForm, Link } from '@inertiajs/vue3'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Badge } from '@/components/ui/badge'
import { Spinner } from '@/components/ui/spinner'
import { toast } from '@/components/ui/toast'
import OnboardingHeader from '@/components/Onboarding/OnboardingHeader.vue'
import OnboardingLeftSidebar from '@/components/Onboarding/OnboardingLeftSidebar.vue'
import OnboardingFooter from '@/components/Onboarding/OnboardingFooter.vue'
import StepIntro from '@/components/Onboarding/StepIntro.vue'
import StepActions from '@/components/Onboarding/StepActions.vue'
import TopChoiceBadge from '@/components/Onboarding/TopChoiceBadge.vue'
import { step2 } from '@/routes/onboarding'
import { store } from '@/routes/onboarding/step3'
import { ArrowLeft, ArrowRight, Car, GraduationCap, Trophy, Rocket, Check, AlertTriangle, Info, Tag, CalendarClock } from 'lucide-vue-next'

const props = defineProps({
  uuid: String,
  currentStep: Number,
  totalSteps: Number,
  stepData: Object,
  postcode: String,
  selectedInstructor: Object,
  packages: Array,
  maxStepReached: { type: Number, default: 3 },
  discount: {
    type: Object as () => { id: string; code: string | null; label: string; percentage: number | null; summary: string } | null,
    default: null
  }
})

const page = usePage()

function normalizePackageId(packageId: unknown): number | null {
  if (packageId === null || packageId === undefined || packageId === '') {
    return null
  }

  const normalized = Number(packageId)

  return Number.isFinite(normalized) ? normalized : null
}

const selectedPackageId = ref<number | null>(normalizePackageId(props.stepData?.package_id))

const form = useForm({
  package_id: selectedPackageId.value,
})

const postcode = computed(() => {
  return props.postcode || page.props.postcode || 'Not provided'
})

const selectedInstructor = computed(() => {
  return props.selectedInstructor || null
})

// Get appropriate icon component for package
function getPackageIcon(pkg: any) {
  if (pkg.hours <= 2) return Car
  if (pkg.hours <= 10) return GraduationCap
  if (pkg.hours <= 20) return Trophy
  return Rocket
}

function isPackageSelected(packageId: number | string): boolean {
  return selectedPackageId.value !== null && selectedPackageId.value === Number(packageId)
}

function selectPackage(packageId: number | string): void {
  const normalized = normalizePackageId(packageId)

  if (normalized === null) {
    return
  }

  selectedPackageId.value = normalized
  form.package_id = normalized
}

// Show toast when package is selected
watch(selectedPackageId, (newValue) => {
  if (newValue) {
    toast({ title: 'Package selected', description: 'Your package has been saved' })
  }
})

function submit() {
  form.post(store({ uuid: props.uuid }).url)
}
</script>

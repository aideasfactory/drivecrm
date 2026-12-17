<template>
  <div class="onboarding-theme flex min-h-screen flex-col">
    <OnboardingHeader :current-step="5" :total-steps="6" :max-step-reached="maxStepReached" />

    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Sidebar -->
        <div class="min-w-0 lg:col-span-1 order-2 lg:order-1">
          <OnboardingLeftSidebar />
        </div>

        <!-- Main Content -->
        <div class="min-w-0 lg:col-span-2 order-1 lg:order-2 flex flex-col gap-6">
          <StepIntro
            :step="5"
            title="Review your booking"
            description="Check everything looks right before payment. You can change any section."
          />

          <Card class="min-w-0">
            <CardContent class="px-4 sm:px-6">
              <form novalidate @submit.prevent="submit" class="space-y-6">
                <!-- Booking summary -->
                <ul class="divide-y rounded-xl border">
                  <!-- Instructor -->
                  <li class="flex items-center gap-4 p-4">
                    <Avatar class="size-12 shrink-0">
                      <AvatarImage v-if="instructor?.avatar" :src="instructor.avatar" :alt="instructor.name" />
                      <AvatarFallback class="font-bold bg-primary/10 text-primary">{{ getInitials(instructor?.name) }}</AvatarFallback>
                    </Avatar>
                    <div class="min-w-0 flex-1">
                      <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Instructor</p>
                      <p class="truncate font-bold">{{ instructor?.name || 'No instructor selected' }}</p>
                      <div class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                        <span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap">
                          <Car class="size-3.5 shrink-0" />
                          {{ transmissionLabel }}
                        </span>
                        <span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap">
                          <Star class="size-3.5 shrink-0 fill-yellow-400 text-yellow-400" />
                          {{ ratingLabel }}
                        </span>
                      </div>
                    </div>
                    <Link :href="step2({ uuid: uuid }).url" class="shrink-0">
                      <Button variant="ghost" size="sm" class="cursor-pointer">
                        <Pencil class="size-3.5" />
                        Edit
                      </Button>
                    </Link>
                  </li>

                  <!-- Package -->
                  <li class="flex items-center gap-4 p-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground">
                      <Package class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                      <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Package</p>
                      <p class="truncate font-bold">{{ package?.name || 'No package selected' }}</p>
                      <p class="text-xs text-muted-foreground">{{ lessonLabel(package?.lessons_count) }}</p>
                    </div>
                    <Link :href="step3({ uuid: uuid }).url" class="shrink-0">
                      <Button variant="ghost" size="sm" class="cursor-pointer">
                        <Pencil class="size-3.5" />
                        Edit
                      </Button>
                    </Link>
                  </li>

                  <!-- Schedule -->
                  <li class="flex items-center gap-4 p-4">
                    <span class="flex size-12 shrink-0 flex-col items-center justify-center rounded-xl bg-primary text-primary-foreground">
                      <span class="text-lg font-black leading-none">{{ selectedDay }}</span>
                    </span>
                    <div class="min-w-0 flex-1">
                      <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">First lesson</p>
                      <p class="font-bold">{{ formatDate(schedule?.date) }}</p>
                      <p class="text-xs text-muted-foreground">{{ formatTimeSlot(schedule?.start_time, schedule?.end_time) }}</p>
                    </div>
                    <Link :href="step4({ uuid: uuid }).url" class="shrink-0">
                      <Button variant="ghost" size="sm" class="cursor-pointer">
                        <Pencil class="size-3.5" />
                        Edit
                      </Button>
                    </Link>
                  </li>

                  <!-- Contact -->
                  <li class="flex items-start gap-4 p-4">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground">
                      <UserRound class="size-5" />
                    </span>
                    <div class="min-w-0 flex-1">
                      <p class="text-xs font-semibold uppercase tracking-wider text-muted-foreground">Contact details</p>
                      <p class="font-bold">{{ learner?.is_self ? 'You' : (learner?.first_name + ' ' + learner?.last_name) }}</p>
                      <p class="truncate text-xs text-muted-foreground">{{ contact?.email }}</p>
                      <p class="text-xs text-muted-foreground">{{ contact?.phone }}</p>
                    </div>
                    <Link :href="step1({ uuid: uuid }).url" class="shrink-0">
                      <Button variant="ghost" size="sm" class="cursor-pointer">
                        <Pencil class="size-3.5" />
                        Edit
                      </Button>
                    </Link>
                  </li>
                </ul>

                <!-- Booking for someone else -->
                <div class="space-y-4">
                    <label
                      for="booking-for-someone-else"
                      :class="[
                        'flex cursor-pointer items-center gap-3 rounded-xl border p-4 transition-colors',
                        isBookingForSomeoneElse ? 'border-primary/40 bg-primary/5' : 'hover:bg-muted/50',
                      ]"
                    >
                      <input
                        type="checkbox"
                        v-model="isBookingForSomeoneElse"
                        id="booking-for-someone-else"
                        class="size-4 shrink-0 cursor-pointer rounded accent-primary"
                      />
                      <span class="flex-1">
                        <span class="block text-sm font-semibold">I'm booking for someone else</span>
                        <span class="block text-xs text-muted-foreground">Add the learner's details so their instructor can contact them</span>
                      </span>
                      <Users class="size-5 shrink-0 text-muted-foreground" />
                    </label>

                    <div v-if="isBookingForSomeoneElse" class="rounded-xl border bg-muted/30 p-4 sm:p-5">
                        <h4 class="mb-4 text-sm font-bold">Learner details</h4>
                        <div class="space-y-4">
                          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                              <Label for="learner-first-name">First Name</Label>
                              <Input
                                v-model="form.learner_first_name"
                                id="learner-first-name"
                                type="text"
                                autocomplete="off"
                                autocapitalize="words"
                                maxlength="100"
                                class="mt-1.5"
                                :aria-invalid="form.errors.learner_first_name ? 'true' : undefined"
                                :aria-describedby="form.errors.learner_first_name ? 'learner-first-name-error' : undefined"
                                @blur="onLearnerBlur('learner_first_name')"
                              />
                              <p v-if="form.errors.learner_first_name" id="learner-first-name-error" class="mt-1 flex items-start text-sm text-destructive">
                                <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                                <span>{{ form.errors.learner_first_name }}</span>
                              </p>
                            </div>
                            <div>
                              <Label for="learner-last-name">Last Name</Label>
                              <Input
                                v-model="form.learner_last_name"
                                id="learner-last-name"
                                type="text"
                                autocomplete="off"
                                autocapitalize="words"
                                maxlength="100"
                                class="mt-1.5"
                                :aria-invalid="form.errors.learner_last_name ? 'true' : undefined"
                                :aria-describedby="form.errors.learner_last_name ? 'learner-last-name-error' : undefined"
                                @blur="onLearnerBlur('learner_last_name')"
                              />
                              <p v-if="form.errors.learner_last_name" id="learner-last-name-error" class="mt-1 flex items-start text-sm text-destructive">
                                <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                                <span>{{ form.errors.learner_last_name }}</span>
                              </p>
                            </div>
                            <div>
                              <Label for="learner-phone">Mobile Number</Label>
                              <Input
                                v-model="form.learner_phone"
                                id="learner-phone"
                                type="tel"
                                inputmode="tel"
                                autocomplete="off"
                                placeholder="07700 900123"
                                class="mt-1.5"
                                :aria-invalid="form.errors.learner_phone ? 'true' : undefined"
                                :aria-describedby="form.errors.learner_phone ? 'learner-phone-error' : undefined"
                                @blur="onLearnerBlur('learner_phone')"
                              />
                              <p v-if="form.errors.learner_phone" id="learner-phone-error" class="mt-1 flex items-start text-sm text-destructive">
                                <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                                <span>{{ form.errors.learner_phone }}</span>
                              </p>
                            </div>
                            <div>
                              <Label for="learner-email">Email</Label>
                              <Input
                                v-model="form.learner_email"
                                id="learner-email"
                                type="email"
                                inputmode="email"
                                autocomplete="off"
                                autocapitalize="off"
                                spellcheck="false"
                                maxlength="255"
                                class="mt-1.5"
                                :aria-invalid="form.errors.learner_email ? 'true' : undefined"
                                :aria-describedby="form.errors.learner_email ? 'learner-email-error' : undefined"
                                @blur="onLearnerBlur('learner_email')"
                              />
                              <p v-if="form.errors.learner_email" id="learner-email-error" class="mt-1 flex items-start text-sm text-destructive">
                                <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                                <span>{{ form.errors.learner_email }}</span>
                              </p>
                            </div>
                            <div>
                              <Label for="learner-dob">Date of Birth</Label>
                              <Input
                                v-model="form.learner_dob"
                                id="learner-dob"
                                type="date"
                                :max="todayIsoDate()"
                                @change="onLearnerBlur('learner_dob')"
                                class="mt-1.5"
                                :aria-invalid="form.errors.learner_dob ? 'true' : undefined"
                                :aria-describedby="form.errors.learner_dob ? 'learner-dob-error' : undefined"
                                @blur="onLearnerBlur('learner_dob')"
                              />
                              <p v-if="form.errors.learner_dob" id="learner-dob-error" class="mt-1 flex items-start text-sm text-destructive">
                                <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                                <span>{{ form.errors.learner_dob }}</span>
                              </p>
                            </div>
                          </div>
                        </div>
                    </div>
                </div>

                <!-- Promo Code (hidden for now) -->
                <div v-if="showPromoCode" class="flex items-center space-x-4 pt-6 border-t">
                  <Input
                    v-model="promoCode"
                    type="text"
                    placeholder="Enter promo code"
                    class="flex-1"
                  />
                  <Button @click="applyPromoCode" type="button" variant="secondary">
                    Apply
                  </Button>
                </div>
                <p v-if="promoDiscount" class="text-sm text-green-600">
                  Promo code applied! You saved £{{ promoDiscount }}
                </p>

                <!-- Pricing Summary -->
                <section class="rounded-xl border bg-muted/30 p-4 sm:p-5" aria-labelledby="pricing-summary-heading">
                  <h3 id="pricing-summary-heading" class="mb-4 text-base font-bold">Price breakdown</h3>
                  <dl class="space-y-2.5 text-sm">
                    <div class="flex items-start justify-between gap-3">
                      <dt class="min-w-0 text-muted-foreground">{{ package?.name }} ({{ lessonLabel(package?.lessons_count) }})</dt>
                      <dd class="shrink-0 font-medium">£{{ pricing?.package_price ?? '0.00' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                      <dt class="min-w-0 text-muted-foreground">Booking fee</dt>
                      <dd class="shrink-0 font-medium">£{{ pricing?.booking_fee ?? '0.00' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                      <dt class="min-w-0 text-muted-foreground">Digital fee ({{ lessonLabel(package?.lessons_count) }})</dt>
                      <dd class="shrink-0 font-medium">£{{ pricing?.digital_fee ?? '0.00' }}</dd>
                    </div>
                    <div v-if="promoDiscount" class="flex items-start justify-between gap-3 text-green-600">
                      <dt class="min-w-0">Promo discount</dt>
                      <dd class="shrink-0 font-medium">-£{{ promoDiscount }}.00</dd>
                    </div>
                    <div v-if="pricing?.uuid_discount" class="flex items-start justify-between gap-3 text-green-600">
                      <dt class="min-w-0">Discount ({{ pricing?.uuid_discount_summary }} — {{ discount?.code || pricing?.uuid_discount_label }})</dt>
                      <dd class="shrink-0 font-medium">-£{{ pricing?.uuid_discount }}</dd>
                    </div>
                    <div v-if="testPassGuarantee" class="flex items-start justify-between gap-3">
                      <dt class="min-w-0 text-muted-foreground"><TestPassGuaranteeInfo /></dt>
                      <dd class="shrink-0 font-medium">
                        {{ testPassGuarantee.mandatory ? `£${testPassGuarantee.price}` : `Optional, £${testPassGuarantee.price}` }}
                      </dd>
                    </div>
                  </dl>
                  <div class="mt-4 flex items-end justify-between gap-3 border-t pt-4">
                    <div>
                      <p class="text-base font-bold">Total</p>
                      <p class="text-xs text-muted-foreground">
                        incl. booking &amp; digital fees<template v-if="testPassGuarantee?.mandatory"> &amp; Pass Your Test Guarantee</template>
                      </p>
                    </div>
                    <p class="shrink-0 text-2xl font-black tracking-tight">{{ upfrontTotal }}</p>
                  </div>
                  <p class="mt-3 rounded-lg bg-card px-3 py-2 text-sm text-muted-foreground">
                    Or pay <span class="font-semibold text-foreground">£{{ pricing?.weekly_payment ?? '0.00' }} weekly</span><template v-if="testPassGuarantee?.mandatory"> (+ £{{ testPassGuarantee.price }} guarantee with the first payment)</template>
                  </p>
                </section>

                <p v-if="otherErrorMessage" role="alert" class="flex items-start text-sm text-destructive">
                  <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                  <span>{{ otherErrorMessage }}</span>
                </p>

                <!-- Form Actions -->
                <StepActions>
                  <template #back>
                    <Link :href="step4({ uuid: uuid }).url">
                      <Button variant="ghost" size="lg" class="cursor-pointer">
                        <ArrowLeft class="h-4 w-4" />
                        Back
                      </Button>
                    </Link>
                  </template>

                  <Button
                    type="submit"
                    size="lg"
                    :disabled="form.processing"
                    class="h-auto min-h-10 max-w-full cursor-pointer whitespace-normal py-2 text-center"
                  >
                    <Spinner v-if="form.processing" class="h-4 w-4 animate-spin" />
                    Confirm &amp; continue to payment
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

<script setup>
import { ref, computed, watch } from 'vue'
import { usePage, Link, useForm } from '@inertiajs/vue3'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Checkbox } from '@/components/ui/checkbox'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar'
import { Separator } from '@/components/ui/separator'
import { Spinner } from '@/components/ui/spinner'
import { toast } from '@/components/ui/toast'
import OnboardingHeader from '@/components/Onboarding/OnboardingHeader.vue'
import OnboardingLeftSidebar from '@/components/Onboarding/OnboardingLeftSidebar.vue'
import OnboardingFooter from '@/components/Onboarding/OnboardingFooter.vue'
import StepIntro from '@/components/Onboarding/StepIntro.vue'
import StepActions from '@/components/Onboarding/StepActions.vue'
import TestPassGuaranteeInfo from '@/components/Shared/TestPassGuaranteeInfo.vue'
import { step1, step2, step3, step4 } from '@/routes/onboarding'
import { store } from '@/routes/onboarding/step5'
import { AlertCircle, ArrowLeft, ArrowRight, Car, Package, Pencil, Star, UserRound, Users } from 'lucide-vue-next'
import {
  focusFirstError,
  todayIsoDate,
  validateDateOfBirth,
  validateEmail,
  validateName,
  validateUkMobile,
} from '@/lib/contactValidation'

const props = defineProps({
  uuid: String,
  currentStep: Number,
  totalSteps: Number,
  stepData: Object,
  instructor: Object,
  package: Object,
  schedule: Object,
  contact: Object,
  learner: Object,
  pricing: Object,
  discount: {
    type: [Object, null],
    default: null
  },
  available_promos: Array,
  pickup_address_line_1: String,
  pickup_address_line_2: String,
  pickup_city: String,
  pickup_postcode: String,
  testPassGuarantee: {
    type: [Object, null],
    default: null
  },
  maxStepReached: { type: Number, default: 5 },
  learnerMinimumAge: { type: Number, default: 17 }
})

const page = usePage()

const form = useForm({
  pickup_address_line_1: props.stepData?.pickup_address_line_1 || props.pickup_address_line_1 || '',
  pickup_address_line_2: props.stepData?.pickup_address_line_2 || props.pickup_address_line_2 || '',
  pickup_city: props.stepData?.pickup_city || props.pickup_city || 'London',
  pickup_postcode: props.stepData?.pickup_postcode || props.pickup_postcode || '',
  booking_for_someone_else: props.stepData?.booking_for_someone_else || false,
  learner_first_name: props.stepData?.learner_first_name || '',
  learner_last_name: props.stepData?.learner_last_name || '',
  learner_phone: props.stepData?.learner_phone || '',
  learner_email: props.stepData?.learner_email || '',
  learner_dob: props.stepData?.learner_dob || '',
  promo_code: props.stepData?.promo_code || ''
})

const editingAddress = ref(false)
const showPromoCode = false
const promoCode = ref('')
const promoDiscount = ref(0)
const bookingFee = 5

// Local ref for checkbox to handle reactivity
const isBookingForSomeoneElse = ref(form.booking_for_someone_else)

const learnerFieldIds = {
  learner_first_name: 'learner-first-name',
  learner_last_name: 'learner-last-name',
  learner_phone: 'learner-phone',
  learner_email: 'learner-email',
  learner_dob: 'learner-dob',
}
const learnerFields = Object.keys(learnerFieldIds)

// Fields are only re-validated while typing once the learner has left them (or submitted).
const touchedLearnerFields = ref({})

function learnerFieldError(field) {
  const value = form[field]

  switch (field) {
    case 'learner_first_name':
      return validateName(value, 'Please enter the learner’s first name', 'First name')
    case 'learner_last_name':
      return validateName(value, 'Please enter the learner’s last name', 'Last name')
    case 'learner_phone':
      return validateUkMobile(value, 'Please enter the learner’s mobile number')
    case 'learner_email':
      return validateEmail(value, 'Please enter the learner’s email address')
    case 'learner_dob':
      return validateDateOfBirth(value, props.learnerMinimumAge, 'Please enter the learner’s date of birth')
    default:
      return null
  }
}

function validateLearnerField(field) {
  const message = learnerFieldError(field)

  if (message) {
    form.setError(field, message)
  } else {
    form.clearErrors(field)
  }

  return message
}

const otherErrorMessage = computed(() => {
  const field = Object.keys(form.errors).find((key) => !learnerFields.includes(key))

  return field ? form.errors[field] : null
})

function onLearnerBlur(field) {
  touchedLearnerFields.value[field] = true
  validateLearnerField(field)
}

learnerFields.forEach((field) => {
  watch(() => form[field], () => {
    if (isBookingForSomeoneElse.value && touchedLearnerFields.value[field]) {
      validateLearnerField(field)
    }
  })
})

watch(isBookingForSomeoneElse, (newValue) => {
  form.booking_for_someone_else = newValue

  if (!newValue) {
    touchedLearnerFields.value = {}
    form.clearErrors(...learnerFields)
  }
})

function formatPence(pence) {
  return `£${((pence || 0) / 100).toFixed(2)}`
}

// Pay-in-full total. A mandatory guarantee (5+ lesson packages) is included;
// the optional add-on on smaller packages is chosen at the payment step.
const upfrontTotal = computed(() => {
  const baseTotalPence = props.pricing?.package_total_with_fees_pence
  if (baseTotalPence === undefined || baseTotalPence === null) {
    return props.package?.total_price || '0.00'
  }

  const guaranteePence = props.testPassGuarantee?.mandatory ? props.testPassGuarantee.price_pence : 0

  return formatPence(baseTotalPence + guaranteePence)
})

const uuid = computed(() => props.uuid || page.props.enquiry?.id)

const transmissionLabel = computed(() => {
  const type = props.instructor?.transmission_type || props.instructor?.transmission

  if (type === 'automatic') {
    return 'Automatic'
  }

  if (type === 'both') {
    return 'Manual & Auto'
  }

  return 'Manual'
})

const ratingLabel = computed(() => {
  const instructor = props.instructor

  if (!instructor) {
    return 'No reviews'
  }

  const rating = instructor.rating
  const hasRating = rating !== null && rating !== undefined && rating !== ''
  const reviews = instructor.reviews
  const reviewCount = Number(reviews)
  const hasReviews = reviews !== null && reviews !== undefined && reviews !== '' && !Number.isNaN(reviewCount)
  const reviewText = hasReviews
    ? `${reviewCount} ${reviewCount === 1 ? 'review' : 'reviews'}`
    : null

  if (hasRating && reviewText) {
    return `${rating} (${reviewText})`
  }

  if (hasRating) {
    return String(rating)
  }

  if (reviewText) {
    return reviewText
  }

  return 'No reviews'
})

function lessonLabel(count) {
  const lessons = Number(count ?? 0)
  const safeCount = Number.isFinite(lessons) ? lessons : 0

  return `${safeCount} ${safeCount === 1 ? 'lesson' : 'lessons'}`
}

function getInitials(name) {
  if (!name) return ''
  return name
    .split(' ')
    .map(part => part.charAt(0))
    .join('')
    .toUpperCase()
    .slice(0, 2)
}

const selectedDay = computed(() => {
  if (!props.schedule?.date) return ''
  const date = new Date(props.schedule.date)
  return date.getDate()
})

function formatDate(dateString) {
  if (!dateString) return 'No date selected'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
    year: 'numeric'
  })
}

function formatTimeSlot(startTime, endTime) {
  if (!startTime || !endTime) return 'No time selected'

  const formatTime = (time) => {
    const [hour, minute] = time.split(':')
    const h = parseInt(hour)
    const ampm = h >= 12 ? 'PM' : 'AM'
    const displayHour = h > 12 ? h - 12 : (h === 0 ? 12 : h)
    return `${displayHour}:${minute} ${ampm}`
  }

  return `${formatTime(startTime)} - ${formatTime(endTime)}`
}

function applyPromoCode() {
  // Simulate promo code application
  if (promoCode.value.toLowerCase() === 'save10') {
    promoDiscount.value = 10
    toast({ title: 'Promo code applied!' })
  } else if (promoCode.value.toLowerCase() === 'save20') {
    promoDiscount.value = 20
    toast({ title: 'Promo code applied!' })
  } else {
    promoDiscount.value = 0
    toast({ title: 'Invalid promo code', variant: 'destructive' })
  }
}

// Auto-save functionality
let saveTimeout = null
function autoSave() {
  if (!uuid.value) return

  clearTimeout(saveTimeout)
  saveTimeout = setTimeout(() => {
    form.transform((data) => ({
      ...data,
      auto_save: true,
    })).post(store({ uuid: uuid.value }).url, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        toast({ title: 'Saved' })
      },
      onError: () => {
        // Silently handle errors for auto-save
      }
    })
  }, 1500) // 1.5 second debounce
}

// Note: We don't auto-save learner fields to avoid premature validation
// Learner fields are only validated on explicit form submission

// Watch address fields
watch(() => form.pickup_address_line_1, () => autoSave())
watch(() => form.pickup_address_line_2, () => autoSave())
watch(() => form.pickup_city, () => autoSave())
watch(() => form.pickup_postcode, () => autoSave())

watch(() => form.promo_code, () => autoSave())

watch(editingAddress, () => {
  if (!editingAddress.value) {
    autoSave()
  }
})

function submit() {
  // Cancel any pending auto-save to prevent race conditions
  clearTimeout(saveTimeout)

  const bookingForSomeoneElse = isBookingForSomeoneElse.value

  if (bookingForSomeoneElse) {
    const errors = {}

    learnerFields.forEach((field) => {
      touchedLearnerFields.value[field] = true
      const message = validateLearnerField(field)

      if (message) {
        errors[field] = message
      }
    })

    if (Object.keys(errors).length > 0) {
      focusFirstError(learnerFieldIds, errors)
      return
    }
  }

  // transform() persists on the form, so reset it here or an earlier auto-save's
  // auto_save flag would turn this submit into another auto-save.
  form
    .transform((data) => ({
      ...data,
      booking_for_someone_else: bookingForSomeoneElse,
      ...(bookingForSomeoneElse ? {} : Object.fromEntries(learnerFields.map((field) => [field, null]))),
    }))
    .post(store({ uuid: uuid.value }).url, {
      preserveScroll: 'errors',
      onError: (errors) => {
        focusFirstError(learnerFieldIds, errors)
      },
    })
}
</script>

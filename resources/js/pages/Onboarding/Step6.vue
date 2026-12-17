<template>
  <div class="onboarding-theme flex min-h-screen flex-col">
    <OnboardingHeader :current-step="6" :total-steps="6" :max-step-reached="maxStepReached" />

    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12 flex-1">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Sidebar -->
        <div class="min-w-0 lg:col-span-1 order-2 lg:order-1">
          <OnboardingLeftSidebar>
            <template #extra-content>
              <div>
                <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-muted-foreground">Booking summary</h4>
                <div class="space-y-3 text-sm">
                  <div class="flex justify-between">
                    <span class="text-muted-foreground">Package:</span>
                    <span class="font-medium">{{ package?.name || 'No package selected' }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-muted-foreground">Lessons:</span>
                    <span class="font-medium">{{ lessonLabel(package?.lessons_count) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-muted-foreground">Instructor:</span>
                    <span class="font-medium">{{ instructor?.name || 'Not selected' }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-muted-foreground">Start Date:</span>
                    <span class="font-medium">{{ formatDate(schedule?.date) }}</span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-muted-foreground">Time:</span>
                    <span class="font-medium">{{ formatTime(schedule?.start_time) }}</span>
                  </div>
                  <Separator class="my-3" />
                  <template v-if="pricing?.breakdown">
                    <div class="flex justify-between">
                      <span class="text-muted-foreground">Lessons:</span>
                      <span class="font-medium">{{ pricing.breakdown.lessons }}</span>
                    </div>
                    <div v-if="pricing.breakdown.discount" class="flex justify-between text-green-600">
                      <span>Discount<template v-if="pricing.breakdown.discount_code"> ({{ pricing.breakdown.discount_code }})</template>:</span>
                      <span class="font-medium">{{ pricing.breakdown.discount }}</span>
                    </div>
                    <div v-if="pricing.breakdown.booking_fee !== '£0.00'" class="flex justify-between">
                      <span class="text-muted-foreground">Booking fee:</span>
                      <span class="font-medium">{{ pricing.breakdown.booking_fee }}</span>
                    </div>
                    <div v-if="pricing.breakdown.digital_fee !== '£0.00'" class="flex justify-between">
                      <span class="text-muted-foreground">Digital fee ({{ lessonLabel(package?.lessons_count) }}):</span>
                      <span class="font-medium">{{ pricing.breakdown.digital_fee }}</span>
                    </div>
                  </template>
                  <div v-if="selectedGuarantee?.included" class="flex justify-between">
                    <TestPassGuaranteeInfo class="text-muted-foreground">Pass Your Test Guarantee:</TestPassGuaranteeInfo>
                    <span class="font-medium">£{{ testPassGuarantee.price }}</span>
                  </div>
                  <div class="flex items-baseline justify-between border-t pt-3 font-bold">
                    <span>Total:</span>
                    <span class="text-lg">{{ form.payment_mode === 'weekly' ? weeklyTotal : upfrontTotal }}</span>
                  </div>
                  <template v-if="voucherCreditPence > 0">
                    <div class="flex justify-between text-green-600">
                      <span>Gift voucher ({{ giftVoucher?.code }}):</span>
                      <span class="font-medium">-{{ formatPence(voucherCreditPence) }}</span>
                    </div>
                    <div class="flex justify-between font-semibold">
                      <span>Left to pay:</span>
                      <span>{{ formatPence(amountLeftToPayPence) }}</span>
                    </div>
                  </template>
                  <p v-if="weeklyAvailable && form.payment_mode !== 'weekly'" class="text-xs text-muted-foreground">
                    Or {{ pricing?.weekly?.per_lesson || '0.00' }} per lesson if paid weekly (incl. fees)
                  </p>
                </div>
              </div>
            </template>
          </OnboardingLeftSidebar>
        </div>

        <!-- Payment Form -->
        <div class="min-w-0 lg:col-span-2 order-1 lg:order-2 flex flex-col gap-6">
          <StepIntro
            :step="6"
            title="Complete your booking"
            description="Choose how you'd like to pay to secure your lessons."
          >
            <Badge v-if="discount" variant="destructive" class="mt-1 text-sm">
              <Tag class="size-3.5" />
              {{ discount.summary }} applied &mdash; {{ discount.code || discount.label }}
            </Badge>
          </StepIntro>

          <Card class="min-w-0">

            <CardContent class="px-4 sm:px-6">
              <!-- Flash error message -->
              <Alert v-if="page.props.flash?.error" variant="destructive" class="mb-6">
                <AlertTitle>Error</AlertTitle>
                <AlertDescription>{{ page.props.flash.error }}</AlertDescription>
              </Alert>

              <Alert v-if="staffBooking && staffPaidByVoucher" class="mb-6 border-green-200 bg-green-50 text-green-900 dark:border-green-900 dark:bg-green-950 dark:text-green-100 [&>svg]:text-green-600">
                <UserCog class="h-4 w-4" />
                <AlertTitle>Booking on behalf of a student</AlertTitle>
                <AlertDescription class="text-green-800 dark:text-green-200">
                  The gift voucher covers the whole booking, so no payment link is needed. The lessons are confirmed
                  straight away and the booking confirmation is emailed to
                  <span class="font-medium text-green-900 dark:text-green-100">{{ staffBooking.recipient_email || 'the student' }}</span>.
                </AlertDescription>
              </Alert>

              <Alert v-else-if="staffBooking" class="mb-6 border-green-200 bg-green-50 text-green-900 dark:border-green-900 dark:bg-green-950 dark:text-green-100 [&>svg]:text-green-600">
                <UserCog class="h-4 w-4" />
                <AlertTitle>Booking on behalf of a student</AlertTitle>
                <AlertDescription class="text-green-800 dark:text-green-200">
                  You won't be taken to Stripe. A payment link for
                  <template v-if="form.payment_mode !== 'upfront'">the first week</template>
                  <template v-else-if="voucherCreditPence > 0">the {{ formatPence(amountLeftToPayPence) }} left after the gift voucher</template>
                  <template v-else>the full amount</template>
                  will be emailed to
                  <span class="font-medium text-green-900 dark:text-green-100">{{ staffBooking.recipient_email || 'the student' }}</span>.
                  The lessons are held until {{ staffBooking.hold_deadline || 'midnight' }} and released if they haven't paid by then.
                </AlertDescription>
              </Alert>

              <form @submit.prevent="processPayment">
                <div class="space-y-8">
                  <!-- Payment Options -->
                  <div>
                    <h3 class="text-base font-bold mb-4">How would you like to pay?</h3>

                    <div class="space-y-3" role="radiogroup" aria-label="Payment options">
                      <label
                        class="flex items-center gap-4 p-4 sm:p-5 border rounded-xl cursor-pointer transition-all has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50"
                        :class="form.payment_mode === 'upfront' ? 'border-primary bg-primary/[0.03] ring-1 ring-primary shadow-sm' : 'hover:border-foreground/25 hover:shadow-sm'"
                      >
                        <input type="radio" v-model="form.payment_mode" value="upfront" class="sr-only">
                        <div class="min-w-0 flex-1">
                          <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                              <div class="font-bold">Pay in full</div>
                              <div class="text-sm text-muted-foreground">{{ staffBooking ? 'Stripe payment link emailed to the student' : 'Complete payment now via Stripe' }} (incl. booking &amp; digital fees)</div>
                            </div>
                            <div class="shrink-0 text-xl font-black tracking-tight">{{ upfrontTotal }}</div>
                          </div>
                        </div>
                        <div class="order-first">
                          <div class="size-5 border-2 rounded-full flex items-center justify-center transition-colors"
                               :class="form.payment_mode === 'upfront' ? 'border-primary' : 'border-input'">
                            <div v-if="form.payment_mode === 'upfront'" class="size-2.5 bg-primary rounded-full"></div>
                          </div>
                        </div>
                      </label>

                      <label
                        v-if="weeklyAvailable"
                        class="flex items-center gap-4 p-4 sm:p-5 border rounded-xl cursor-pointer transition-all has-[:focus-visible]:ring-[3px] has-[:focus-visible]:ring-ring/50"
                        :class="form.payment_mode === 'weekly' ? 'border-primary bg-primary/[0.03] ring-1 ring-primary shadow-sm' : 'hover:border-foreground/25 hover:shadow-sm'"
                      >
                        <input type="radio" v-model="form.payment_mode" value="weekly" class="sr-only">
                        <div class="min-w-0 flex-1">
                          <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                              <div class="font-bold">Pay weekly</div>
                              <div class="text-sm text-muted-foreground">
                                {{ staffBooking ? 'First week paid via emailed link' : 'Pay the first week now' }}, then {{ weeklyInvoiceLabel(Math.max((package?.lessons_count || 0) - 1, 0)) }} (incl. booking &amp; digital fees)
                              </div>
                              <div class="text-xs text-muted-foreground">Gift credit can't pay weekly. A voucher entered below is added to {{ staffBooking ? "the student's" : 'your' }} balance to use in the app.</div>
                            </div>
                            <div class="shrink-0 text-right text-xl font-black tracking-tight">
                              {{ package?.weekly_payment || '0.00' }}<span class="text-sm font-normal text-muted-foreground">/lesson</span>
                            </div>
                          </div>
                        </div>
                        <div class="order-first">
                          <div class="size-5 border-2 rounded-full flex items-center justify-center transition-colors"
                               :class="form.payment_mode === 'weekly' ? 'border-primary' : 'border-input'">
                            <div v-if="form.payment_mode === 'weekly'" class="size-2.5 bg-primary rounded-full"></div>
                          </div>
                        </div>
                      </label>
                    </div>

                    <p v-if="!weeklyAvailable" class="mt-2 text-sm text-muted-foreground">
                      Single lesson bookings are paid in full. Weekly payments are available on packages of 2 or more lessons.
                    </p>
                    <p v-if="form.errors.payment_mode" class="mt-2 text-sm text-destructive">
                      {{ form.errors.payment_mode }}
                    </p>

                    <!-- Weekly Schedule Info -->
                    <Alert v-if="form.payment_mode === 'weekly'" class="mt-4" variant="default">
                      <Calendar class="h-4 w-4" />
                      <AlertTitle>Weekly Payment Schedule</AlertTitle>
                      <AlertDescription>
                        <p class="mb-2">
                          The first week is paid {{ staffBooking ? 'through the emailed payment link' : 'now' }} to confirm the booking.
                          Each following lesson is invoiced by email and due {{ weeklyPaymentDueHours }} hours before it's scheduled.
                        </p>
                        <p class="text-xs">First lesson: {{ formatDate(schedule?.date) }}</p>
                        <p class="text-xs">Payment per lesson: {{ pricing?.weekly?.per_lesson || '0.00' }}</p>
                        <p class="text-xs">
                          First payment<template v-if="selectedGuarantee.included"> (includes £{{ testPassGuarantee.price }} Pass Your Test Guarantee)</template>: {{ weeklyFirstPayment }}
                        </p>
                      </AlertDescription>
                    </Alert>
                  </div>

                  <!-- Pass Your Test Guarantee -->
                  <Card v-if="testPassGuarantee" class="shadow-none">
                    <CardHeader>
                      <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                        <CardTitle class="flex items-center gap-2 text-lg">
                          <ShieldCheck class="h-5 w-5 shrink-0 text-primary" />
                          <TestPassGuaranteeInfo />
                        </CardTitle>
                        <Badge variant="secondary">£{{ testPassGuarantee.price }}</Badge>
                      </div>
                      <CardDescription>
                        <template v-if="testPassGuarantee.mandatory">
                          Included with every package of {{ testPassGuarantee.mandatory_minimum_lessons }} or more lessons.
                        </template>
                        <template v-else>
                          Add the guarantee to your booking for £{{ testPassGuarantee.price }}.
                        </template>
                        To claim it you'll need to complete at least 10 hours of lessons with DRIVE before your test.
                        <a
                          :href="testPassGuarantee.terms_url"
                          target="_blank"
                          rel="noopener noreferrer"
                          class="font-medium text-foreground underline underline-offset-4 hover:text-primary"
                        >Terms apply</a>.
                      </CardDescription>
                    </CardHeader>
                    <CardContent>
                      <p v-if="testPassGuarantee.mandatory" class="text-sm font-medium leading-snug">
                        Pass Your Test Guarantee included (£{{ testPassGuarantee.price }})
                        <span v-if="form.payment_mode === 'weekly'" class="font-normal text-muted-foreground">
                          — added to your first weekly payment
                        </span>
                      </p>
                      <div v-else class="flex items-start gap-3">
                        <Checkbox
                          id="test-pass-guarantee"
                          v-model="includeTestPassGuarantee"
                          class="mt-0.5 cursor-pointer"
                        />
                        <label
                          for="test-pass-guarantee"
                          class="cursor-pointer text-sm font-medium leading-snug"
                        >
                          Include Pass Your Test Guarantee (+£{{ testPassGuarantee.price }})
                          <span v-if="form.payment_mode === 'weekly'" class="font-normal text-muted-foreground">
                            — added to your first weekly payment
                          </span>
                        </label>
                      </div>
                      <p v-if="form.errors.test_pass_guarantee" class="text-sm text-destructive mt-2">
                        {{ form.errors.test_pass_guarantee }}
                      </p>
                    </CardContent>
                  </Card>

                  <!-- Discount code + gift voucher (GV-06/GV-28: learner or staff booking on their behalf; pay in full applies it, weekly claims it to the balance) -->
                  <div class="rounded-xl border p-4 sm:p-5">
                    <div class="mb-4">
                      <h3 class="text-base font-bold">Have a code?</h3>
                      <p class="text-sm text-muted-foreground">
                        {{ staffBooking ? 'Add a discount code or gift voucher before booking.' : 'Add a discount code or gift voucher before you pay.' }}
                      </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                      <!-- Discount code -->
                      <div class="min-w-0 space-y-2">
                        <Label for="discount_code" class="flex items-center gap-1.5">
                          <Tag class="h-4 w-4 text-muted-foreground" />
                          Discount code
                        </Label>

                        <div v-if="discount" class="flex items-center gap-3 rounded-md border bg-muted/40 px-3 py-2">
                          <BadgeCheck class="h-4 w-4 shrink-0 text-green-600" />
                          <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ discount.code || discount.label }}</p>
                            <p class="text-xs text-muted-foreground">
                              {{ discount.summary }}<template v-if="pricing?.breakdown?.discount"> ({{ pricing.breakdown.discount }})</template>
                            </p>
                          </div>
                          <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            class="shrink-0 cursor-pointer"
                            aria-label="Remove discount code"
                            :disabled="removingDiscount || form.processing"
                            @click="removeDiscountCode"
                          >
                            <Spinner v-if="removingDiscount" class="h-4 w-4 animate-spin" />
                            <X v-else class="h-4 w-4" />
                          </Button>
                        </div>

                        <template v-else>
                          <div class="flex gap-2">
                            <Input
                              id="discount_code"
                              v-model="discountForm.code"
                              type="text"
                              placeholder="Enter code"
                              autocomplete="off"
                              class="min-w-0 flex-1 uppercase placeholder:normal-case"
                              :aria-invalid="!!discountForm.errors.code"
                              @keydown.enter.prevent="applyDiscountCode"
                            />
                            <Button
                              type="button"
                              variant="outline"
                              class="shrink-0 cursor-pointer min-w-[88px]"
                              :disabled="discountForm.processing || form.processing || !discountForm.code.trim()"
                              @click="applyDiscountCode"
                            >
                              <Spinner v-if="discountForm.processing" class="h-4 w-4 animate-spin" />
                              Apply
                            </Button>
                          </div>
                          <p v-if="discountForm.errors.code" class="text-sm text-destructive">
                            {{ discountForm.errors.code }}
                          </p>
                        </template>
                      </div>

                      <!-- Gift voucher -->
                      <div class="min-w-0 space-y-2">
                        <Label for="voucher_code" class="flex items-center gap-1.5">
                          <Gift class="h-4 w-4 text-muted-foreground" />
                          Gift voucher
                        </Label>

                        <div v-if="giftVoucher" class="flex items-center gap-3 rounded-md border bg-muted/40 px-3 py-2">
                          <BadgeCheck class="h-4 w-4 shrink-0 text-green-600" />
                          <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ giftVoucher.code }} &middot; {{ giftVoucher.value }}</p>
                            <p class="text-xs text-muted-foreground">
                              <template v-if="form.payment_mode === 'weekly'">
                                Added to {{ staffBooking ? "the student's" : 'your' }} credit to spend in the app<template v-if="giftVoucher.expires_on"> by {{ giftVoucher.expires_on }}</template>. Choose Pay in full to use it on this booking.
                              </template>
                              <template v-else>Goes towards this booking.</template>
                            </p>
                          </div>
                          <Button
                            type="button"
                            variant="ghost"
                            size="icon-sm"
                            class="shrink-0 cursor-pointer"
                            aria-label="Remove gift voucher"
                            :disabled="removingVoucher || form.processing"
                            @click="removeGiftVoucher"
                          >
                            <Spinner v-if="removingVoucher" class="h-4 w-4 animate-spin" />
                            <X v-else class="h-4 w-4" />
                          </Button>
                        </div>

                        <template v-else>
                          <div class="flex gap-2">
                            <Input
                              id="voucher_code"
                              v-model="voucherForm.voucher_code"
                              type="text"
                              placeholder="8-character code"
                              autocomplete="off"
                              maxlength="12"
                              class="min-w-0 flex-1 uppercase placeholder:normal-case"
                              :aria-invalid="!!voucherForm.errors.voucher_code"
                              @keydown.enter.prevent="applyGiftVoucher"
                            />
                            <Button
                              type="button"
                              variant="outline"
                              class="shrink-0 cursor-pointer min-w-[88px]"
                              :disabled="voucherForm.processing || form.processing || !voucherForm.voucher_code.trim()"
                              @click="applyGiftVoucher"
                            >
                              <Spinner v-if="voucherForm.processing" class="h-4 w-4 animate-spin" />
                              Apply
                            </Button>
                          </div>
                          <p v-if="voucherForm.errors.voucher_code" class="text-sm text-destructive">
                            {{ voucherForm.errors.voucher_code }}
                          </p>
                        </template>
                      </div>
                    </div>
                  </div>

                  <!-- Secure Payment Info -->
                  <Alert class="rounded-xl">
                    <ShieldCheck class="h-4 w-4 text-primary" />
                    <AlertTitle>Secure payment via Stripe</AlertTitle>
                    <AlertDescription>
                      <p v-if="staffPaidByVoucher">
                        The gift voucher covers the whole booking, so there's nothing to pay by card and no payment
                        link is sent. The lessons are confirmed straight away.
                      </p>
                      <p v-else-if="staffBooking">
                        The student will receive a secure Stripe payment link by email. The lessons are
                        held and only confirmed once they pay.
                      </p>
                      <p v-else-if="voucherCreditPence > 0 && amountLeftToPayPence === 0">
                        Your gift voucher covers the whole booking, so there's nothing to pay by card. Your lessons are
                        confirmed straight away.
                      </p>
                      <p v-else>
                        You'll be redirected to Stripe's secure checkout page to pay
                        {{ form.payment_mode === 'upfront' ? 'in full' : 'for your first week' }}.
                        Your lessons are held for {{ holdMinutes }} minutes while you pay and confirmed as soon as payment goes through.
                        We accept all major credit and debit cards, Apple Pay, and Google Pay.
                      </p>
                    </AlertDescription>
                  </Alert>

                  <!-- Actions -->
                  <StepActions>
                    <template #back>
                      <Link :href="step5({ uuid: uuid }).url">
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
                      <Lock v-if="!form.processing" class="h-4 w-4" />
                      {{ paymentButtonText }}
                    </Button>
                  </StepActions>
                </div>
              </form>
            </CardContent>
          </Card>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <OnboardingFooter />
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router, useForm, usePage } from '@inertiajs/vue3'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Checkbox } from '@/components/ui/checkbox'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Separator } from '@/components/ui/separator'
import { Spinner } from '@/components/ui/spinner'
import OnboardingHeader from '@/components/Onboarding/OnboardingHeader.vue'
import OnboardingLeftSidebar from '@/components/Onboarding/OnboardingLeftSidebar.vue'
import OnboardingFooter from '@/components/Onboarding/OnboardingFooter.vue'
import StepIntro from '@/components/Onboarding/StepIntro.vue'
import StepActions from '@/components/Onboarding/StepActions.vue'
import TestPassGuaranteeInfo from '@/components/Shared/TestPassGuaranteeInfo.vue'
import { step5 } from '@/routes/onboarding'
import { store } from '@/routes/onboarding/step6'
import { apply as applyDiscountRoute, remove as removeDiscountRoute } from '@/routes/onboarding/step6/discount'
import { apply as applyVoucherRoute, remove as removeVoucherRoute } from '@/routes/onboarding/step6/voucher'
import { ArrowLeft, BadgeCheck, Gift, Lock, Calendar, ShieldCheck, Tag, UserCog, X } from 'lucide-vue-next'

const props = defineProps({
  uuid: String,
  currentStep: { type: Number, default: 6 },
  totalSteps: { type: Number, default: 6 },
  instructor: Object,
  package: Object,
  schedule: Object,
  pricing: Object,
  stepData: Object,
  maxStepReached: { type: Number, default: 6 },
  discount: {
    type: [Object, null],
    default: null
  },
  testPassGuarantee: {
    type: [Object, null],
    default: null
  },
  staffBooking: {
    type: [Object, null],
    default: null
  },
  giftVoucher: {
    type: [Object, null],
    default: null
  },
  holdMinutes: { type: Number, default: 10 },
  weeklyPaymentDueHours: { type: Number, default: 48 }
})

const page = usePage()

const form = useForm({
  payment_mode: 'upfront',  // 'upfront' or 'weekly'
  test_pass_guarantee: props.testPassGuarantee?.opted_in ?? false
})

const includeTestPassGuarantee = ref(form.test_pass_guarantee)

watch(includeTestPassGuarantee, (newValue) => {
  form.test_pass_guarantee = newValue
})

const uuid = computed(() => props.uuid || page.props.enquiry?.id)

// Discount code: applying or removing reloads the page, so the prices
// shown always come from the server (the same figures Stripe charges).
const discountForm = useForm({ code: '' })
const removingDiscount = ref(false)

function applyDiscountCode() {
  if (!discountForm.code.trim() || discountForm.processing) return

  discountForm.post(applyDiscountRoute({ uuid: uuid.value }).url, {
    preserveScroll: true,
    onSuccess: () => discountForm.reset()
  })
}

function removeDiscountCode() {
  router.delete(removeDiscountRoute({ uuid: uuid.value }).url, {
    preserveScroll: true,
    onStart: () => { removingDiscount.value = true },
    onFinish: () => { removingDiscount.value = false }
  })
}

// Gift voucher typed at checkout. The server claims it and sets it aside
// for this booking when the learner pays in full.
const voucherForm = useForm({ voucher_code: '' })
const removingVoucher = ref(false)

function applyGiftVoucher() {
  if (!voucherForm.voucher_code.trim() || voucherForm.processing) return

  voucherForm.post(applyVoucherRoute({ uuid: uuid.value }).url, {
    preserveScroll: true,
    onSuccess: () => voucherForm.reset()
  })
}

function removeGiftVoucher() {
  router.delete(removeVoucherRoute({ uuid: uuid.value }).url, {
    preserveScroll: true,
    onStart: () => { removingVoucher.value = true },
    onFinish: () => { removingVoucher.value = false }
  })
}

const weeklyAvailable = computed(() => props.package?.allows_weekly_payment ?? false)

// Mirrors TestPassGuarantee::resolve() — always charged on 5+ lesson packages,
// otherwise only if the learner opts in; same price for pay in full or weekly.
const selectedGuarantee = computed(() => {
  const guarantee = props.testPassGuarantee
  return guarantee && (guarantee.mandatory || includeTestPassGuarantee.value)
    ? { included: true, charge_pence: guarantee.price_pence }
    : { included: false, charge_pence: 0 }
})

function formatPence(pence) {
  return `£${((pence || 0) / 100).toFixed(2)}`
}

function lessonLabel(count) {
  const lessons = Number(count ?? 0)
  const safeCount = Number.isFinite(lessons) ? lessons : 0

  return `${safeCount} ${safeCount === 1 ? 'lesson' : 'lessons'}`
}

function weeklyInvoiceLabel(count) {
  const invoices = Number(count ?? 0)
  const safeCount = Number.isFinite(invoices) ? invoices : 0

  return `${safeCount} weekly ${safeCount === 1 ? 'invoice' : 'invoices'}`
}

const upfrontTotal = computed(() =>
  formatPence((props.pricing?.package_total_with_fees_pence ?? 0) + selectedGuarantee.value.charge_pence)
)

const weeklyTotal = computed(() =>
  formatPence((props.pricing?.package_total_with_fees_pence ?? 0) + selectedGuarantee.value.charge_pence)
)

const upfrontTotalPence = computed(() =>
  (props.pricing?.package_total_with_fees_pence ?? 0) + selectedGuarantee.value.charge_pence
)

const STRIPE_MINIMUM_CHARGE_PENCE = 30

const voucherCreditPence = computed(() => {
  if (!props.giftVoucher || form.payment_mode !== 'upfront') {
    return 0
  }

  const total = upfrontTotalPence.value
  const credit = Math.min(props.giftVoucher.value_pence ?? 0, total)
  const left = total - credit

  return credit > 0 && left > 0 && left < STRIPE_MINIMUM_CHARGE_PENCE
    ? Math.max(0, total - STRIPE_MINIMUM_CHARGE_PENCE)
    : credit
})

const amountLeftToPayPence = computed(() => upfrontTotalPence.value - voucherCreditPence.value)

const staffPaidByVoucher = computed(() =>
  !!props.staffBooking && voucherCreditPence.value > 0 && amountLeftToPayPence.value === 0
)

const weeklyFirstPayment = computed(() =>
  formatPence((props.pricing?.weekly_payment_pence ?? 0) + selectedGuarantee.value.charge_pence)
)

const paymentButtonText = computed(() => {
  if (form.payment_mode === 'weekly') {
    return props.staffBooking
      ? `Book & Email Payment Link - ${weeklyFirstPayment.value}`
      : `Pay First Week - ${weeklyFirstPayment.value}`
  }
  if (props.staffBooking) {
    if (staffPaidByVoucher.value) {
      return 'Confirm booking - paid by gift voucher'
    }
    return `Book & Email Payment Link - ${voucherCreditPence.value > 0 ? formatPence(amountLeftToPayPence.value) : upfrontTotal.value}`
  }
  if (voucherCreditPence.value > 0) {
    return amountLeftToPayPence.value === 0
      ? 'Confirm booking - paid by gift voucher'
      : `Proceed to Payment - ${formatPence(amountLeftToPayPence.value)}`
  }
  return `Proceed to Payment - ${upfrontTotal.value}`
})

function formatDate(dateString) {
  if (!dateString) return 'Not selected'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

function formatTime(timeString) {
  if (!timeString) return 'Not selected'
  const [hour, minute] = timeString.split(':')
  const h = parseInt(hour)
  const ampm = h >= 12 ? 'PM' : 'AM'
  const displayHour = h > 12 ? h - 12 : (h === 0 ? 12 : h)
  return `${displayHour}:${minute} ${ampm}`
}

function processPayment() {
  console.log('=== STEP 6: Processing Payment ===')
  console.log('Form data:', {
    payment_mode: form.payment_mode,
    test_pass_guarantee: form.test_pass_guarantee
  })
  console.log('UUID:', uuid.value)
  console.log('Route:', store({ uuid: uuid.value }).url)
  console.log('Package:', props.package)
  console.log('Schedule:', props.schedule)
  console.log('Pricing:', props.pricing)

  // Submit to backend - will redirect to Stripe or success page
  form.post(store({ uuid: uuid.value }).url, {
    onBefore: () => {
      console.log('=== Form submission starting ===')
    },
    onSuccess: (response) => {
      console.log('=== Form submission successful ===', response)
    },
    onError: (errors) => {
      console.error('=== Form submission errors ===', errors)
    },
    onFinish: () => {
      console.log('=== Form submission finished ===')
    }
  })
}
</script>

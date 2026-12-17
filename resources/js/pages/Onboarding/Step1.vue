<template>
  <div class="onboarding-theme flex min-h-screen flex-col">
    <OnboardingHeader :current-step="1" :total-steps="6" :max-step-reached="page.props.maxStepReached || 1" />

    <main class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left Sidebar (gift voucher promo on top, desktop) -->
        <div class="lg:col-span-1 order-2 lg:order-1 flex flex-col gap-6">
          <GiftVoucherPromoCard class="hidden lg:block" />
          <OnboardingLeftSidebar />
        </div>

        <!-- Main Form -->
        <div class="lg:col-span-2 order-1 lg:order-2 flex flex-col gap-6">
          <!-- Gift voucher promo above the form on mobile, where the sidebar sits below -->
          <GiftVoucherPromoCard slim class="lg:hidden" />

          <StepIntro
            :step="1"
            title="Let's get to know you"
            description="We'll send confirmations and your resume link to this email."
          />

          <Card>
            <CardContent>
              <!-- Prefilled user info banner -->
              <div v-if="hasPrefill" class="mb-6 flex items-center gap-3 rounded-lg border bg-muted/50 p-4">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                  <UserRound class="size-5" />
                </span>
                <div class="min-w-0">
                  <p class="text-xs font-medium text-muted-foreground">Purchasing lessons as</p>
                  <p class="truncate text-sm font-semibold">
                    {{ form.first_name }} {{ form.last_name }} <span class="font-normal text-muted-foreground">({{ form.email }})</span>
                  </p>
                </div>
              </div>

              <form novalidate @submit.prevent="submit" class="space-y-6">
                <div v-if="!hasPrefill" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                  <div class="space-y-2">
                    <Label for="first_name">
                      First name <span class="text-destructive">*</span>
                    </Label>
                    <Input
                      id="first_name"
                      v-model="form.first_name"
                      type="text"
                      class="h-11"
                      placeholder="Enter your first name"
                      autocomplete="given-name"
                      autocapitalize="words"
                      maxlength="100"
                      :aria-invalid="form.errors.first_name ? 'true' : undefined"
                      :aria-describedby="form.errors.first_name ? 'first_name-error' : undefined"
                      @blur="onFieldBlur('first_name')"
                    />
                    <p v-if="form.errors.first_name" id="first_name-error" class="text-sm text-destructive flex items-start">
                      <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                      <span>{{ form.errors.first_name }}</span>
                    </p>
                  </div>

                  <div class="space-y-2">
                    <Label for="last_name">
                      Last name <span class="text-destructive">*</span>
                    </Label>
                    <Input
                      id="last_name"
                      v-model="form.last_name"
                      type="text"
                      class="h-11"
                      placeholder="Enter your last name"
                      autocomplete="family-name"
                      autocapitalize="words"
                      maxlength="100"
                      :aria-invalid="form.errors.last_name ? 'true' : undefined"
                      :aria-describedby="form.errors.last_name ? 'last_name-error' : undefined"
                      @blur="onFieldBlur('last_name')"
                    />
                    <p v-if="form.errors.last_name" id="last_name-error" class="text-sm text-destructive flex items-start">
                      <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                      <span>{{ form.errors.last_name }}</span>
                    </p>
                  </div>
                </div>

                <div v-if="!hasPrefill" class="space-y-2">
                  <Label for="email">
                    Email address <span class="text-destructive">*</span>
                  </Label>
                  <div class="relative">
                    <Mail class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                      id="email"
                      v-model="form.email"
                      type="email"
                      class="h-11 pl-9"
                      placeholder="your.email@example.com"
                      inputmode="email"
                      autocomplete="email"
                      autocapitalize="off"
                      spellcheck="false"
                      maxlength="255"
                      :aria-invalid="form.errors.email ? 'true' : undefined"
                      :aria-describedby="form.errors.email ? 'email-error' : undefined"
                      @blur="onFieldBlur('email')"
                    />
                  </div>
                  <p v-if="form.errors.email" id="email-error" class="text-sm text-destructive flex items-start">
                    <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ form.errors.email }}</span>
                  </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                  <div class="space-y-2">
                    <Label for="phone">
                      Phone number <span class="text-destructive">*</span>
                    </Label>
                    <div class="flex gap-2">
                      <select
                        id="country-code"
                        v-model="countryCode"
                        aria-label="Country code"
                        class="h-11 w-24 shrink-0 cursor-pointer rounded-md border border-input bg-transparent dark:bg-input/30 px-2 py-1 text-base md:text-sm shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]"
                      >
                        <option v-for="country in countryCodes" :key="country.code" :value="country.code">
                          {{ country.flag }} {{ country.code }}
                        </option>
                      </select>
                      <Input
                        id="phone"
                        v-model="form.phone"
                        type="tel"
                        class="h-11 flex-1"
                        placeholder="07710 896753"
                        inputmode="tel"
                        autocomplete="tel-national"
                        :aria-invalid="form.errors.phone ? 'true' : undefined"
                        :aria-describedby="form.errors.phone ? 'phone-error' : 'phone-hint'"
                        @blur="onFieldBlur('phone')"
                      />
                    </div>
                    <p v-if="form.errors.phone" id="phone-error" class="text-sm text-destructive flex items-start">
                      <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                      <span>{{ form.errors.phone }}</span>
                    </p>
                    <p v-else id="phone-hint" class="text-xs text-muted-foreground">
                      For lesson confirmations and updates
                    </p>
                  </div>

                  <div class="space-y-2">
                    <Label for="postcode">
                      Pick-up postcode <span class="text-destructive">*</span>
                    </Label>
                    <div class="relative">
                      <MapPin class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
                      <Input
                        id="postcode"
                        v-model="form.postcode"
                        type="text"
                        class="h-11 pl-9 uppercase placeholder:normal-case"
                        placeholder="e.g. SW1A 1AA"
                        maxlength="8"
                        autocomplete="postal-code"
                        autocapitalize="characters"
                        :aria-invalid="form.errors.postcode ? 'true' : undefined"
                        :aria-describedby="form.errors.postcode ? 'postcode-error' : 'postcode-hint'"
                        @blur="onFieldBlur('postcode')"
                      />
                    </div>
                    <p v-if="form.errors.postcode" id="postcode-error" class="text-sm text-destructive flex items-start">
                      <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                      <span>{{ form.errors.postcode }}</span>
                    </p>
                    <p v-else id="postcode-hint" class="text-xs text-muted-foreground">
                      Where your instructor will pick you up
                    </p>
                  </div>
                </div>

                <div class="space-y-2">
                  <label
                    for="privacy_consent"
                    :class="[
                      'flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition-colors',
                      privacyConsent ? 'border-primary/40 bg-primary/5' : 'hover:bg-muted/50',
                      form.errors.privacy_consent ? 'border-destructive' : '',
                    ]"
                  >
                    <input
                      type="checkbox"
                      id="privacy_consent"
                      v-model="privacyConsent"
                      :aria-invalid="form.errors.privacy_consent ? 'true' : undefined"
                      :aria-describedby="form.errors.privacy_consent ? 'privacy_consent-error' : undefined"
                      class="mt-0.5 size-4 shrink-0 cursor-pointer rounded accent-primary"
                    />
                    <span class="text-sm leading-relaxed">
                      I have read and agree to the
                      <a href="/terms-of-service" target="_blank" rel="noopener noreferrer" class="font-medium underline underline-offset-4 hover:text-primary whitespace-nowrap">Terms of Service</a>,
                      <a href="https://just-drive.co.uk/privacy-policy/" target="_blank" rel="noopener noreferrer" class="font-medium underline underline-offset-4 hover:text-primary whitespace-nowrap">Privacy Policy</a>
                      and
                      <a href="https://just-drive.co.uk/cookies-policy/" target="_blank" rel="noopener noreferrer" class="font-medium underline underline-offset-4 hover:text-primary whitespace-nowrap">Cookie Policy</a>
                    </span>
                  </label>
                  <p v-if="form.errors.privacy_consent" id="privacy_consent-error" class="text-sm text-destructive flex items-start">
                    <AlertCircle class="mr-1 mt-0.5 h-4 w-4 shrink-0" />
                    <span>{{ form.errors.privacy_consent }}</span>
                  </p>
                </div>

                <div class="flex items-start gap-3 rounded-lg bg-muted/60 p-4 text-sm">
                  <Shield class="mt-0.5 size-4 shrink-0 text-primary" />
                  <p class="text-muted-foreground">
                    <span class="font-semibold text-foreground">Your data is safe with us.</span>
                    We only use your details for booking confirmations, lesson reminders and your personal resume link.
                    By submitting you agree to being contacted about driving lessons, and you can unsubscribe from marketing emails at any time.
                  </p>
                </div>
              </form>

              <StepActions class="mt-8">
                <Button
                  @click="submit"
                  :disabled="form.processing"
                  size="lg"
                  class="min-w-[160px] cursor-pointer"
                >
                  Continue
                  <ArrowRight v-if="!form.processing" class="h-4 w-4" />
                  <Spinner v-if="form.processing" class="h-4 w-4 animate-spin" />
                </Button>
              </StepActions>
            </CardContent>
          </Card>
        </div>
      </div>
    </main>

    <OnboardingFooter />

    <Toaster />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { usePage, useForm } from '@inertiajs/vue3'
import { Card, CardContent } from '@/components/ui/card'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { Spinner } from '@/components/ui/spinner'
import { Toaster } from '@/components/ui/toast'
import OnboardingHeader from '@/components/Onboarding/OnboardingHeader.vue'
import OnboardingFooter from '@/components/Onboarding/OnboardingFooter.vue'
import OnboardingLeftSidebar from '@/components/Onboarding/OnboardingLeftSidebar.vue'
import StepIntro from '@/components/Onboarding/StepIntro.vue'
import StepActions from '@/components/Onboarding/StepActions.vue'
import {
  MapPin,
  Mail,
  Shield,
  AlertCircle,
  ArrowRight,
  UserRound
} from 'lucide-vue-next'
import GiftVoucherPromoCard from '@/components/GiftVouchers/GiftVoucherPromoCard.vue'
import {
  focusFirstError,
  toE164Phone,
  validateBookerPhone,
  validateEmail,
  validateName,
  validatePostcode,
  type FieldError,
} from '@/lib/contactValidation'

const page = usePage()

const existingData = page.props.enquiry?.data?.steps?.step1 || {}
const prefill = (page.props.prefill || {}) as Record<string, string>

// Determine if name/email are prefilled (should be hidden)
const hasPrefill = computed(() => {
  return !!(prefill.first_name && prefill.last_name && prefill.email)
})

const countryCodes = [
  { code: '+44', flag: '🇬🇧', name: 'United Kingdom' },
  { code: '+353', flag: '🇮🇪', name: 'Ireland' },
  { code: '+1', flag: '🇺🇸', name: 'United States / Canada' },
  { code: '+61', flag: '🇦🇺', name: 'Australia' },
  { code: '+64', flag: '🇳🇿', name: 'New Zealand' },
  { code: '+33', flag: '🇫🇷', name: 'France' },
  { code: '+49', flag: '🇩🇪', name: 'Germany' },
  { code: '+34', flag: '🇪🇸', name: 'Spain' },
  { code: '+39', flag: '🇮🇹', name: 'Italy' },
  { code: '+351', flag: '🇵🇹', name: 'Portugal' },
  { code: '+31', flag: '🇳🇱', name: 'Netherlands' },
  { code: '+32', flag: '🇧🇪', name: 'Belgium' },
  { code: '+48', flag: '🇵🇱', name: 'Poland' },
  { code: '+40', flag: '🇷🇴', name: 'Romania' },
  { code: '+359', flag: '🇧🇬', name: 'Bulgaria' },
  { code: '+370', flag: '🇱🇹', name: 'Lithuania' },
  { code: '+91', flag: '🇮🇳', name: 'India' },
  { code: '+92', flag: '🇵🇰', name: 'Pakistan' },
  { code: '+880', flag: '🇧🇩', name: 'Bangladesh' },
  { code: '+234', flag: '🇳🇬', name: 'Nigeria' },
  { code: '+27', flag: '🇿🇦', name: 'South Africa' },
  { code: '+86', flag: '🇨🇳', name: 'China' },
  { code: '+852', flag: '🇭🇰', name: 'Hong Kong' },
  { code: '+971', flag: '🇦🇪', name: 'United Arab Emirates' },
  { code: '+90', flag: '🇹🇷', name: 'Turkey' },
]

// Saved phones are E.164 (e.g. +447710896753); older drafts may be 07710-style.
// Split back into a dial code + national number for editing.
function splitPhone(phone: string): { code: string; national: string } {
  if (!phone.startsWith('+')) {
    return { code: '+44', national: phone }
  }

  const match = countryCodes
    .map((country) => country.code)
    .sort((a, b) => b.length - a.length)
    .find((code) => phone.startsWith(code))

  return match
    ? { code: match, national: phone.slice(match.length) }
    : { code: '+44', national: phone.slice(1) }
}

const existingPhone = splitPhone(existingData.phone || '')

const countryCode = ref(existingPhone.code)

const form = useForm({
  first_name: existingData.first_name || prefill.first_name || '',
  last_name: existingData.last_name || prefill.last_name || '',
  email: existingData.email || prefill.email || '',
  phone: existingPhone.national,
  postcode: existingData.postcode || '',
  privacy_consent: existingData.privacy_consent || false,
  booking_for_other: existingData.booking_for_other || false
})

// Local ref for checkbox to handle reactivity
const privacyConsent = ref(form.privacy_consent)

// Watch and sync the local ref with the form
watch(privacyConsent, (newValue) => {
  form.privacy_consent = newValue
})

const fieldIds = {
  first_name: 'first_name',
  last_name: 'last_name',
  email: 'email',
  phone: 'phone',
  postcode: 'postcode',
  privacy_consent: 'privacy_consent',
}

type BookerField = keyof typeof fieldIds

const bookerFields = Object.keys(fieldIds) as BookerField[]

const touchedFields = ref<Partial<Record<BookerField, boolean>>>({})

function fieldError(field: BookerField): FieldError {
  // Prefilled name/email are hidden and trusted, so only validate them when shown.
  if (hasPrefill.value && ['first_name', 'last_name', 'email'].includes(field)) {
    return null
  }

  switch (field) {
    case 'first_name':
      return validateName(form.first_name, 'Please enter your first name', 'First name')
    case 'last_name':
      return validateName(form.last_name, 'Please enter your last name', 'Last name')
    case 'email':
      return validateEmail(form.email, 'Please enter your email address')
    case 'phone':
      return validateBookerPhone(form.phone, countryCode.value)
    case 'postcode':
      return validatePostcode(form.postcode)
    case 'privacy_consent':
      return privacyConsent.value ? null : 'You must agree to the Terms of Service and Privacy Policy to continue'
    default:
      return null
  }
}

function validateField(field: BookerField): FieldError {
  const message = fieldError(field)

  if (message) {
    form.setError(field, message)
  } else {
    form.clearErrors(field)
  }

  return message
}

function onFieldBlur(field: BookerField) {
  touchedFields.value[field] = true
  validateField(field)
}

// Once a field has been left (or the form submitted), re-check it as the user corrects it.
for (const field of bookerFields) {
  watch(
    () => (field === 'privacy_consent' ? privacyConsent.value : form[field]),
    () => {
      if (touchedFields.value[field] || field === 'privacy_consent') {
        validateField(field)
      }
    },
  )
}

watch(countryCode, () => {
  if (touchedFields.value.phone) {
    validateField('phone')
  }
})

function submit() {
  const errors: Partial<Record<BookerField, string>> = {}

  for (const field of bookerFields) {
    touchedFields.value[field] = true
    const message = validateField(field)

    if (message) {
      errors[field] = message
    }
  }

  if (Object.keys(errors).length > 0) {
    focusFirstError(fieldIds, errors)
    return
  }

  if (!page.props.enquiry?.id) {
    console.error('No enquiry ID found')
    return
  }

  form
    .transform((data) => ({
      ...data,
      phone: toE164Phone(data.phone, countryCode.value),
    }))
    .post(`/onboarding/${page.props.enquiry.id}/step/1`, {
      preserveScroll: 'errors',
      onError: (serverErrors) => focusFirstError(fieldIds, serverErrors),
    })
}
</script>

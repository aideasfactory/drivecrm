<template>
  <header class="sticky top-0 z-50 border-b bg-card/90 backdrop-blur supports-[backdrop-filter]:bg-card/75">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex h-16 items-center justify-between gap-6">
        <span class="flex shrink-0 items-center gap-2 lg:min-w-[160px]">
          <AppLogoIcon class="h-8 w-8" />
          <span class="text-lg font-black tracking-tight">DRIVE</span>
        </span>

        <!-- Desktop stepper -->
        <nav aria-label="Booking progress" class="hidden flex-1 justify-center lg:flex">
          <ol class="flex items-center">
            <li v-for="(step, index) in steps" :key="step" class="flex items-center">
              <component
                :is="canNavigateToStep(index + 1) ? Link : 'span'"
                :href="canNavigateToStep(index + 1) ? getStepRoute(index + 1) : undefined"
                :aria-current="getStepStatus(index + 1) === 'current' ? 'step' : undefined"
                :class="[
                  'group flex items-center gap-2 rounded-full py-1 pl-1 pr-3 text-sm transition-colors',
                  canNavigateToStep(index + 1) ? 'cursor-pointer hover:bg-muted' : 'cursor-not-allowed',
                  getStepStatus(index + 1) === 'current' ? 'font-semibold text-foreground' : 'text-muted-foreground',
                ]"
              >
                <span
                  :class="[
                    'flex size-7 items-center justify-center rounded-full text-xs font-bold transition-colors',
                    getStepStatus(index + 1) === 'completed' && 'bg-primary text-primary-foreground',
                    getStepStatus(index + 1) === 'current' && 'bg-primary text-primary-foreground ring-4 ring-primary/15',
                    getStepStatus(index + 1) === 'pending' && 'border bg-card text-muted-foreground',
                  ]"
                >
                  <Check v-if="getStepStatus(index + 1) === 'completed'" class="size-3.5" stroke-width="3" />
                  <template v-else>{{ index + 1 }}</template>
                </span>
                {{ step }}
              </component>
              <span
                v-if="index < steps.length - 1"
                aria-hidden="true"
                :class="['mx-1 h-px w-6 xl:w-10', index + 1 < currentStep ? 'bg-primary' : 'bg-border']"
              />
            </li>
          </ol>
        </nav>

        <!-- Mobile: step label -->
        <div class="text-right lg:hidden">
          <p class="text-xs font-medium text-muted-foreground">Step {{ currentStep }} of {{ totalSteps }}</p>
          <p class="text-sm font-semibold leading-tight">{{ steps[currentStep - 1] }}</p>
        </div>

        <div class="hidden shrink-0 lg:block lg:min-w-[160px]" />
      </div>
    </div>

    <!-- Mobile: segmented progress -->
    <div class="flex gap-1 px-4 pb-3 sm:px-6 lg:hidden" aria-hidden="true">
      <span
        v-for="n in totalSteps"
        :key="n"
        :class="['h-1 flex-1 rounded-full transition-colors', n <= currentStep ? 'bg-primary' : 'bg-border']"
      />
    </div>
  </header>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'
import { Check } from 'lucide-vue-next'
import { step1, step2, step3, step4, step5, step6 } from '@/routes/onboarding'
import AppLogoIcon from '@/components/AppLogoIcon.vue'

const props = defineProps({
  currentStep: {
    type: Number,
    required: true
  },
  totalSteps: {
    type: Number,
    default: 6
  },
  maxStepReached: {
    type: Number,
    default: 1
  }
})

const page = usePage()

const steps = ['Details', 'Instructor', 'Package', 'Schedule', 'Review', 'Payment']

const getStepStatus = (stepNumber: number) => {
  if (stepNumber < props.currentStep) return 'completed'
  if (stepNumber === props.currentStep) return 'current'
  return 'pending'
}

const canNavigateToStep = (stepNumber: number) => {
  // Can only navigate to steps that have been reached before
  return stepNumber <= props.maxStepReached
}

const getStepRoute = (stepNumber: number) => {
  const uuid = page.props.enquiry?.id || page.props.uuid
  if (!uuid) return '#'

  switch (stepNumber) {
    case 1:
      return step1({ uuid }).url
    case 2:
      return step2({ uuid }).url
    case 3:
      return step3({ uuid }).url
    case 4:
      return step4({ uuid }).url
    case 5:
      return step5({ uuid }).url
    case 6:
      return step6({ uuid }).url
    default:
      return '#'
  }
}
</script>

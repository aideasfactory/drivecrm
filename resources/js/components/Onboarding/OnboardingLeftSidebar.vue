<template>
  <Card class="gap-0 overflow-hidden py-0 lg:sticky lg:top-24">
    <!-- Step-specific content such as the booking summary comes first: it's what the learner is checking -->
    <div v-if="$slots['extra-content']" class="border-b px-6 py-5">
      <slot name="extra-content"></slot>
    </div>

    <div class="space-y-5 px-6 py-5">
      <div>
        <h3 class="text-base font-bold">{{ contact.name }}</h3>
        <ul class="mt-3 space-y-2.5 text-sm">
          <li class="flex items-center gap-3 text-muted-foreground">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground">
              <MapPin class="size-4" />
            </span>
            <span>{{ contact.location }}</span>
          </li>
          <li>
            <a :href="phoneHref" class="group flex items-center gap-3 text-muted-foreground transition-colors hover:text-foreground">
              <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground transition-colors group-hover:bg-primary/85">
                <Phone class="size-4" />
              </span>
              <span>{{ contact.phone }}</span>
            </a>
          </li>
          <li>
            <a :href="emailHref" class="group flex items-center gap-3 text-muted-foreground transition-colors hover:text-foreground">
              <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground transition-colors group-hover:bg-primary/85">
                <Mail class="size-4" />
              </span>
              <span class="truncate">{{ contact.email }}</span>
            </a>
          </li>
        </ul>
      </div>

      <div class="grid grid-cols-2 gap-2">
        <div class="flex items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold">
          <ShieldCheck class="size-4 shrink-0 text-primary" />
          DVSA approved
        </div>
        <div class="flex items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold">
          <Lock class="size-4 shrink-0 text-primary" />
          Secure checkout
        </div>
      </div>

      <div>
        <h4 class="mb-3 text-sm font-bold">Why book with us?</h4>
        <ul class="space-y-2.5 text-sm">
          <li v-for="benefit in benefits" :key="benefit" class="flex items-start gap-2.5">
            <span class="mt-0.5 flex size-4 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
              <Check class="size-3" stroke-width="3" />
            </span>
            <span class="text-muted-foreground">{{ benefit }}</span>
          </li>
        </ul>
      </div>
    </div>
  </Card>
</template>

<script setup lang="ts">
import { Card } from '@/components/ui/card'
import { MapPin, Phone, Mail, ShieldCheck, Lock, Check } from 'lucide-vue-next'
import { useSchoolContact } from '@/composables/useSchoolContact'

const { contact, phoneHref, emailHref } = useSchoolContact()

const benefits = [
  'Full refund policy - cancel up to 48 hours before',
  'Flexible scheduling - reschedule anytime',
  'Qualified DVSA approved instructors',
  'Modern dual-control vehicles',
]
</script>

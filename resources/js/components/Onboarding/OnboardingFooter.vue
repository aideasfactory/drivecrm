<template>
  <footer :class="['border-t', marginClass]">
    <div class="max-w-7xl mx-auto flex flex-col items-center justify-between gap-3 px-4 py-6 text-sm text-muted-foreground sm:px-6 md:flex-row lg:px-8">
      <p>{{ copyrightText }}</p>

      <nav class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2" aria-label="Legal">
        <a
          v-for="(link, index) in links"
          :key="index"
          :href="hrefFor(link)"
          target="_blank"
          rel="noopener noreferrer"
          class="transition-colors hover:text-foreground"
        >
          {{ link }}
        </a>
      </nav>
    </div>
  </footer>
</template>

<script setup lang="ts">
interface Props {
  copyrightText?: string
  links?: string[]
  marginClass?: string
}

withDefaults(defineProps<Props>(), {
  copyrightText: `© ${new Date().getFullYear()} DRIVE Driving School`,
  links: () => ['Terms & Conditions', 'Privacy Policy', 'Cookies'],
  marginClass: 'mt-auto'
})

const policyHrefs: Record<string, string> = {
  'Terms & Conditions': '/terms-of-service',
  'Terms of Service': '/terms-of-service',
  'Privacy Policy': 'https://just-drive.co.uk/privacy-policy/',
  Cookies: 'https://just-drive.co.uk/cookies-policy/',
  'Cookie Policy': 'https://just-drive.co.uk/cookies-policy/',
  'Contact Us': 'mailto:hello@just-drive.co.uk',
}

const hrefFor = (label: string): string => policyHrefs[label] ?? '#'
</script>

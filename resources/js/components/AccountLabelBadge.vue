<script setup lang="ts">
import type { AccountLabel } from '@/types/pixelfed'

defineProps<{
  label?: AccountLabel | null
}>()
</script>

<template>
  <span
    v-if="label"
    class="inline-flex shrink-0 items-center rounded-full border px-2 py-1 text-[11px] leading-none font-semibold"
    :style="{
      backgroundColor: label.background_color,
      borderColor: label.text_color,
      color: label.text_color,
    }"
    :title="label.description || undefined"
    data-account-label
  >
    {{ label.label }}
  </span>
</template>

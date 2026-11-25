<template>
  <span class="inline-flex items-center justify-center">
    <!-- Image path or full URL -->
    <img
      v-if="isImage"
      :src="value"
      :alt="label || ''"
      class="h-full w-full"
      :class="fitClass"
    />
    <!-- Bootstrap Icons class, e.g. "bi-cart" -->
    <i
      v-else-if="isBi"
      class="bi align-middle"
      :class="value"
      :aria-hidden="label ? undefined : 'true'"
      :aria-label="label || undefined"
      :role="label ? 'img' : undefined"
    ></i>
    <!-- Emoji / plain text -->
    <template v-else>{{ value }}</template>
  </span>
</template>

<script setup>
import { computed } from 'vue'

// <BrandIcon> — renders a logo or icon from a single value that may be:
//   - a Bootstrap Icons class  'bi-cart'
//   - an image path or URL     '/images/brand/logo-admin.png'
//   - an emoji / text          '🍜'
//
// All values live in resources/js/config/brand.js. Swapping the value there is
// all that is needed to change a logo or icon anywhere in the app.
//
// When the value is an image the element must be given a size by the caller
// (e.g. class="h-12 w-12"); the image itself is always stretched with
// `h-full w-full` so it never breaks the layout.
//
// object-fit is chosen automatically: photos (.jpg/.jpeg — no transparency)
// fill the box with `object-cover`, while everything else (.png/.svg/…) is
// shown whole with `object-contain`. Pass fit="contain" / fit="cover" to force one.
const props = defineProps({
  value: { type: String, default: '' },
  // Human readable name, used as the <img> alt text for accessibility.
  label: { type: String, default: '' },
  // Force the image fit. Leave empty to auto-detect (see above).
  fit: { type: String, default: '' },
})

const isBi = computed(() => typeof props.value === 'string' && props.value.startsWith('bi-'))

const isImage = computed(
  () =>
    typeof props.value === 'string' &&
    (props.value.startsWith('/') || props.value.startsWith('http')) &&
    /\.(png|jpe?g|svg|webp|gif|ico)$/i.test(props.value)
)

const fitClass = computed(() => {
  const fit = props.fit || (/\.jpe?g$/i.test(props.value) ? 'cover' : 'contain')
  return fit === 'cover' ? 'object-cover' : 'object-contain'
})
</script>

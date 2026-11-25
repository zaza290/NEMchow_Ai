<template>
  <div
    class="inline-flex shrink-0 items-center justify-center overflow-hidden bg-nc-accent font-bold text-white"
    role="img"
    :aria-label="`${name || 'User'} profile picture`"
  >
    <img
      v-if="imageUrl && !imageFailed"
      :src="imageUrl"
      :alt="`${name || 'User'} profile`"
      class="h-full w-full object-cover"
      @error="imageFailed = true"
    />
    <span v-else aria-hidden="true">{{ initial }}</span>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useStorageUrl } from '@/Composables/useStorageUrl'

const { storageUrl } = useStorageUrl()

const props = defineProps({
  src: { type: String, default: '' },
  name: { type: String, default: '' },
})

const imageFailed = ref(false)
const imageUrl = computed(() => {
  if (!props.src) return ''
  return storageUrl(props.src)
})
const initial = computed(() => (String(props.name || '').trim().charAt(0) || '?').toUpperCase())

watch(imageUrl, () => {
  imageFailed.value = false
})
</script>

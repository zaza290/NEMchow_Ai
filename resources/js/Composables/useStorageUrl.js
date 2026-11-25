import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

/**
 * Builds public image URLs for local storage and S3-compatible storage.
 * Database values remain relative paths; existing absolute URLs are preserved.
 */
export function useStorageUrl() {
  const page = usePage()

  const baseUrl = computed(() => {
    const configuredUrl = page.props.storageUrl || '/storage'
    return String(configuredUrl).replace(/\/+$/, '')
  })

  const storageUrl = (path) => {
    if (!path) return ''

    const value = String(path).trim()
    if (!value) return ''

    if (/^(https?:|data:|blob:)/i.test(value)) return value
    if (value.startsWith('/')) return value

    return `${baseUrl.value}/${value.replace(/^\/+/, '')}`
  }

  return { storageUrl }
}
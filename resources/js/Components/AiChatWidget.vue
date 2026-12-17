<template>
  <!-- Floating launcher -->
  <button
    v-if="!isOpen"
    type="button"
    @click="open"
    class="fixed z-[130] bottom-24 right-4 md:bottom-8 md:right-8 w-14 h-14 md:w-16 md:h-16 rounded-full bg-blue-600 text-white flex items-center justify-center text-2xl hover:bg-blue-700 hover:-translate-y-1 active:scale-90 transition-all"
    aria-label="Open NEMChow AI assistant"
  >
    <i class="bi" :class="icons.ui.robot"></i>
    <span class="absolute -top-1 -right-1 w-4 h-4 bg-emerald-400 border-2 border-white dark:border-slate-900 rounded-full"></span>
  </button>

  <!-- Chat panel -->
  <transition
    enter-active-class="transition duration-300 ease-out"
    enter-from-class="opacity-0 translate-y-6 scale-95"
    enter-to-class="opacity-100 translate-y-0 scale-100"
    leave-active-class="transition duration-200 ease-in"
    leave-from-class="opacity-100 translate-y-0 scale-100"
    leave-to-class="opacity-0 translate-y-6 scale-95"
  >
    <div
      v-if="isOpen"
      class="fixed z-[130] inset-x-0 bottom-0 top-16 md:inset-auto md:bottom-24 md:right-8 md:w-[420px] md:h-[620px] md:max-h-[80vh] flex flex-col bg-white dark:bg-slate-900 md:rounded-[2rem] rounded-t-[2rem] border border-slate-200/70 dark:border-slate-800 overflow-hidden"
    >
      <!-- Header -->
      <div class="flex items-center gap-3 px-5 py-4 text-white shrink-0">
        <div class="w-10 h-10 rounded-2xl bg-white/15 flex items-center justify-center text-xl"><i class="bi" :class="icons.ui.robot"></i></div>
        <div class="flex-1 min-w-0">
          <div class="font-black tracking-tight leading-none">NEMChow AI</div>
          <div class="flex items-center gap-1.5 mt-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
            <span class="text-[10px] font-bold uppercase tracking-widest text-white/80">Campus Food Assistant</span>
          </div>
        </div>
        <button
          type="button"
          @click="clearChat"
          class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center text-sm transition-colors"
          title="Clear chat"
        >
          <i class="bi bi-eraser"></i>
        </button>
        <button
          type="button"
          @click="isOpen = false"
          class="w-9 h-9 rounded-xl hover:bg-white/15 flex items-center justify-center text-lg transition-colors"
          title="Close"
        >
          <i class="bi" :class="icons.ui.close"></i>
        </button>
      </div>

      <!-- Messages -->
      <div ref="scrollEl" class="flex-1 overflow-y-auto px-4 py-5 space-y-4 bg-slate-50 dark:bg-slate-950/40">
        <!-- Empty state -->
        <div v-if="messages.length === 0" class="space-y-4">
          <div class="text-center pt-6">
            <div class="w-16 h-16 rounded-3xl bg-blue-100 dark:bg-blue-500/10 flex items-center justify-center text-3xl mx-auto mb-4"><i class="bi" :class="icons.ui.plate"></i></div>
            <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Hi! I'm NEMChow AI.</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 px-6">
              Ask me about campus food, prices, stores, or your order.
            </p>
          </div>
          <div class="flex flex-wrap justify-center gap-2 pt-2">
            <button
              v-for="q in suggested"
              :key="q"
              type="button"
              @click="send(q)"
              class="px-3 py-2 text-[11px] font-semibold rounded-full bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-blue-400 hover:text-blue-600 transition-colors"
            >
              {{ q }}
            </button>
          </div>
        </div>

        <!-- Conversation -->
        <template v-for="(msg, index) in messages" :key="index">
          <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
            <div
              :class="msg.role === 'user'
                ? 'bg-blue-600 text-white rounded-2xl rounded-br-md'
                : 'bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 rounded-2xl rounded-bl-md border border-slate-200/70 dark:border-slate-700'"
              class="max-w-[85%] px-4 py-3 text-sm leading-relaxed whitespace-pre-line"
            >
              {{ msg.text }}
            </div>
          </div>

          <!-- Grounded product recommendations -->
          <div v-if="shouldShowMenuCards(msg.responseType, msg.recommendations)" class="grid grid-cols-1 gap-2">
            <a
              v-for="item in msg.recommendations"
              :key="item.id"
              :href="route('stores.show', item.store_slug)"
              class="flex items-center gap-3 p-2.5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 hover:border-blue-400 transition-all"
            >
              <div class="w-12 h-12 rounded-xl bg-slate-100 dark:bg-slate-700 overflow-hidden flex items-center justify-center text-xl shrink-0">
                <img v-if="item.image" :src="storageUrl(item.image)" class="w-full h-full object-cover" :alt="item.name" loading="lazy" />
                <i v-else class="bi" :class="icons.ui.plate"></i>
              </div>
              <div class="min-w-0 flex-1">
                <div class="text-xs font-black text-slate-800 dark:text-slate-100 truncate">{{ item.name }}</div>
                <div class="text-[10px] font-semibold text-slate-400 truncate">{{ item.store_name }}</div>
                <div v-if="item.quantity" class="text-[10px] font-bold text-blue-600">{{ item.quantity }} × in budget plan</div>
              </div>
              <div class="text-sm font-black text-blue-600 shrink-0">₱{{ item.price.toFixed(2) }}</div>
            </a>
          </div>
        </template>

        <!-- Typing / loading indicator -->
        <div v-if="isLoading" class="flex justify-start">
          <div class="bg-white dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 rounded-2xl rounded-bl-md px-4 py-3 flex items-center gap-1.5">
            <span class="typing-dot"></span>
            <span class="typing-dot"></span>
            <span class="typing-dot"></span>
          </div>
        </div>

        <!-- Error state -->
        <div v-if="error" class="flex justify-center">
          <div class="px-4 py-3 rounded-2xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 text-rose-600 dark:text-rose-300 text-xs font-semibold text-center">
            {{ error }}
          </div>
        </div>
      </div>

      <!-- Input -->
      <form @submit.prevent="send()" class="p-3 border-t border-slate-200/70 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0">
        <div class="mb-2 flex items-center justify-end">
          <select v-model="language" class="rounded-xl border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300" aria-label="Chat language">
            <option value="auto">Auto-detect</option>
            <option value="en">English</option>
            <option value="fil">Filipino</option>
            <option value="ceb">Cebuano/Bisaya</option>
            <option value="es">Spanish</option>
          </select>
        </div>
        <div class="flex items-end gap-2">
          <textarea
            v-model="input"
            rows="1"
            maxlength="500"
            @keydown.enter.exact.prevent="send()"
            placeholder="Ask about food, prices, or your order…"
            class="flex-1 resize-none rounded-2xl border-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 text-sm px-4 py-3 focus:border-blue-500 focus:ring-blue-500"
          ></textarea>
          <button
            type="submit"
            :disabled="isLoading || !input.trim()"
            class="w-11 h-11 rounded-2xl bg-blue-600 text-white flex items-center justify-center text-lg hover:bg-blue-700 active:scale-90 transition-all disabled:opacity-40 disabled:cursor-not-allowed shrink-0"
            aria-label="Send message"
          >
            <i class="bi" :class="icons.auth.send"></i>
          </button>
        </div>
      </form>
    </div>
  </transition>
</template>

<script setup>
import { ref, nextTick, onMounted, watch, computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { icons } from '@/config/icons'
import { useStorageUrl } from '@/Composables/useStorageUrl'
import { canStartChatRequest, shouldShowMenuCards, uniqueRecommendations } from '@/Components/aiChatResponse'

const { storageUrl } = useStorageUrl()

const page = usePage()
const isOpen = ref(false)
const isLoading = ref(false)
const input = ref('')
const error = ref('')
const messages = ref([])
const scrollEl = ref(null)
const chatIdentity = computed(() => {
  const userId = page.props.auth?.user?.id
  return userId ? `user-${userId}` : 'guest'
})

const storageKey = computed(() => `nemchow_ai_history:${chatIdentity.value}`)
const languageKey = computed(() => `nemchow_ai_language:${chatIdentity.value}`)
const language = ref('auto')
let requestGeneration = 0

watch(language, (value) => {
  try {
    localStorage.setItem(languageKey.value, value)
  } catch (e) {
    // Language preference is optional when browser storage is unavailable.
  }
})

const suggested = [
  'What food can I buy with ₱50?',
  'Where can I buy affordable snacks?',
  'What food is available right now?',
  'How can I order food?',
  'What is the status of my order?',
]

const loadHistory = () => {
  try {
    const saved = JSON.parse(localStorage.getItem(storageKey.value) || '[]')
    if (Array.isArray(saved)) {
      messages.value = saved
    }
  } catch (e) {
    messages.value = []
  }
}

const loadLanguage = () => {
  try {
    language.value = localStorage.getItem(languageKey.value) || 'auto'
  } catch (e) {
    language.value = 'auto'
  }
}

onMounted(() => {
  try {
    // Remove the old shared history so it cannot remain visible to another account.
    localStorage.removeItem('nemchow_ai_history')
    localStorage.removeItem('nemchow_ai_language')
  } catch (e) {
    // Account-specific keys are still used if browser storage is unavailable.
  }
  loadHistory()
  loadLanguage()
})

watch(chatIdentity, () => {
  requestGeneration += 1
  isLoading.value = false
  input.value = ''
  error.value = ''
  messages.value = []
  loadHistory()
  loadLanguage()
})

const persist = () => {
  try {
    localStorage.setItem(storageKey.value, JSON.stringify(messages.value.slice(-30)))
  } catch (e) {
    // storage may be unavailable
  }
}

const scrollToBottom = () => {
  nextTick(() => {
    if (scrollEl.value) {
      scrollEl.value.scrollTop = scrollEl.value.scrollHeight
    }
  })
}

const open = () => {
  isOpen.value = true
  scrollToBottom()
}

const clearChat = () => {
  requestGeneration += 1
  isLoading.value = false
  messages.value = []
  error.value = ''
  persist()
}

const send = async (preset) => {
  const text = (typeof preset === 'string' ? preset : input.value).trim()

  if (!canStartChatRequest(text, isLoading.value)) {
    return
  }

  error.value = ''
  messages.value.push({ role: 'user', text })
  input.value = ''
  isLoading.value = true
  const identity = chatIdentity.value
  const generation = ++requestGeneration
  persist()
  scrollToBottom()

  try {
    const history = messages.value.slice(-9, -1).map(({ role, text: content }) => ({ role, content: String(content ?? '').slice(0, 500) }))
    const { data } = await axios.post(route('ai.chat'), { message: text, language: language.value, history })

    if (identity !== chatIdentity.value || generation !== requestGeneration) {
      return
    }

    messages.value.push({
      role: 'assistant',
      text: data.answer,
      responseType: data.response_type || 'text',
      recommendations: uniqueRecommendations(data.recommendations),
    })
  } catch (e) {
    if (identity !== chatIdentity.value || generation !== requestGeneration) {
      return
    }

    if (e?.response?.status === 422) {
      error.value = Object.values(e.response.data?.errors || {}).flat()[0] || 'Please check your message and try again.'
    } else if (e?.response?.status === 429) {
      error.value = 'You are asking too quickly. Please wait a moment.'
    } else {
      error.value = 'The assistant is unavailable right now. Please try again.'
    }
  } finally {
    if (identity === chatIdentity.value && generation === requestGeneration) {
      isLoading.value = false
      persist()
      scrollToBottom()
    }
  }
}
</script>

<style scoped>
.typing-dot {
  width: 6px;
  height: 6px;
  border-radius: 9999px;
  background-color: var(--color-text-muted);
  display: inline-block;
  animation: typing 1.2s infinite ease-in-out;
}
.typing-dot:nth-child(2) { animation-delay: 0.15s; }
.typing-dot:nth-child(3) { animation-delay: 0.3s; }

@keyframes typing {
  0%, 60%, 100% { transform: translateY(0); opacity: 0.4; }
  30% { transform: translateY(-4px); opacity: 1; }
}
</style>

<template>
  <div class="face-capture">
    <!-- Camera stage -->
    <div class="relative aspect-[4/3] w-full overflow-hidden rounded-xl border border-[var(--color-border)] bg-slate-900">
      <video
        ref="video"
        class="absolute inset-0 h-full w-full -scale-x-100 object-cover"
        autoplay
        muted
        playsinline
      ></video>

      <!-- Oval framing guide -->
      <div
        v-if="status === 'scanning' || status === 'done'"
        class="pointer-events-none absolute inset-0 flex items-center justify-center"
      >
        <div
          class="h-[74%] w-[54%] rounded-[50%] border-2 border-dashed transition-colors"
          :class="status === 'done' ? 'border-emerald-400' : 'border-white/50'"
        ></div>
      </div>

      <!-- Idle -->
      <div
        v-if="status === 'idle'"
        class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-slate-900/95 px-6 text-center"
      >
        <i class="bi text-5xl align-middle text-white" :class="icons.ui.camera"></i>
        <p class="text-sm font-bold text-white">Camera is off</p>
        <p class="max-w-xs text-[11px] font-medium leading-relaxed text-slate-300">
          Only a numeric face signature is read. No photo or video is stored.
        </p>
        <button
          type="button"
          class="mt-2 rounded-xl bg-nc-accent px-6 py-3 text-[11px] font-black uppercase tracking-widest text-white transition-colors hover:bg-nc-accent-hover"
          @click="start"
        >
          {{ label }}
        </button>
      </div>

      <!-- Loading -->
      <div
        v-else-if="status === 'loading'"
        class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-slate-900/95 px-6 text-center"
      >
        <span class="h-8 w-8 animate-spin rounded-full border-2 border-white/20 border-t-white"></span>
        <p class="text-[11px] font-bold uppercase tracking-widest text-slate-200">{{ guidance || 'Preparing camera…' }}</p>
      </div>

      <!-- Error -->
      <div
        v-else-if="status === 'error'"
        class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-slate-900/95 px-6 text-center"
      >
        <i class="bi bi-camera-video-off text-5xl align-middle text-rose-300"></i>
        <p class="text-[11px] font-bold leading-relaxed text-rose-300">{{ errorMessage }}</p>
        <button
          type="button"
          class="mt-2 rounded-xl border border-white/20 px-6 py-3 text-[11px] font-black uppercase tracking-widest text-white transition-colors hover:bg-white/10"
          @click="retry"
        >
          Try again
        </button>
      </div>

      <!-- Live guidance -->
      <div
        v-else
        class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-900/90 to-transparent px-4 pb-4 pt-10 text-center"
      >
        <p class="text-[11px] font-bold text-white">{{ guidance }}</p>
      </div>
    </div>

    <!-- Status line -->
    <div class="mt-3 flex items-center justify-between gap-3">
      <p class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest" :class="statusTextClass">
        <span class="h-2 w-2 rounded-full" :class="statusDotClass"></span>
        {{ statusLabel }}
      </p>
      <button
        v-if="status === 'done'"
        type="button"
        class="text-[10px] font-black uppercase tracking-widest text-nc-accent-text hover:underline"
        @click="retry"
      >
        Retake
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, shallowRef } from 'vue'
import { icons } from '@/config/icons'

const props = defineProps({
    scriptUrl: { type: String, required: true },
    modelsUrl: { type: String, required: true },
    descriptorLength: { type: Number, default: 128 },
    threshold: { type: Number, default: 0.5 },
    requiredBlinks: { type: Number, default: 1 },
    label: { type: String, default: 'Enable camera' },
})

const emit = defineEmits(['captured'])

const video = ref(null)
// Float32Array is not reactive-friendly; keep it shallow.
const descriptor = shallowRef(null)

const status = ref('idle') // idle | loading | scanning | done | error
const errorMessage = ref('')
const guidance = ref('')
const faceCount = ref(0)
const blinks = ref(0)

let stream = null
let loopTimer = null
let eyesClosed = false
let busy = false
let destroyed = false
let brightnessCanvas = null

// Eye Aspect Ratio thresholds (open vs. closed) for the blink liveness check.
const EAR_CLOSED = 0.22
const EAR_OPEN = 0.26
const LEFT_EYE = [36, 37, 38, 39, 40, 41]
const RIGHT_EYE = [42, 43, 44, 45, 46, 47]

/* ------------------------------------------------------------------ */
/* Asset loading                                                       */
/* ------------------------------------------------------------------ */

const loadScript = (src) =>
    new Promise((resolve, reject) => {
        if (window.faceapi) return resolve()

        const existing = document.querySelector('script[data-face-api]')
        if (existing) {
            existing.addEventListener('load', () => resolve())
            existing.addEventListener('error', () => reject(new Error('script')))
            return
        }

        const el = document.createElement('script')
        el.src = src
        el.async = true
        el.dataset.faceApi = '1'
        el.onload = () => resolve()
        el.onerror = () => reject(new Error('script'))
        document.head.appendChild(el)
    })

const ensureModels = async () => {
    await loadScript(props.scriptUrl)

    const faceapi = window.faceapi
    if (!faceapi) throw new Error('face-api unavailable')

    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(props.modelsUrl),
        faceapi.nets.faceLandmark68Net.loadFromUri(props.modelsUrl),
        faceapi.nets.faceRecognitionNet.loadFromUri(props.modelsUrl),
    ])
}

/* ------------------------------------------------------------------ */
/* Camera lifecycle                                                    */
/* ------------------------------------------------------------------ */

const cameraErrorMessage = (error) => {
    switch (error?.name) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Camera permission was denied. Allow camera access in your browser settings, or continue with e-mail and password.'
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'No camera found on this device. Open this page on your phone using the steps below.'
        case 'NotReadableError':
            return 'The camera is already being used by another application. Close it and try again.'
        default:
            return 'The camera could not be started. Please continue with e-mail and password.'
    }
}

const fail = (message) => {
    errorMessage.value = message
    status.value = 'error'
    guidance.value = ''
    stopCamera()
}

const stopCamera = () => {
    if (loopTimer) {
        window.clearTimeout(loopTimer)
        loopTimer = null
    }
    if (stream) {
        stream.getTracks().forEach((track) => track.stop())
        stream = null
    }
}

const start = async () => {
    errorMessage.value = ''
    guidance.value = 'Requesting camera…'
    blinks.value = 0
    faceCount.value = 0
    eyesClosed = false
    descriptor.value = null
    status.value = 'loading'

    if (!navigator.mediaDevices?.getUserMedia) {
        return fail('This browser does not support camera access. Please continue with e-mail and password.')
    }

    try {
        stream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
            audio: false,
        })
    } catch (error) {
        return fail(cameraErrorMessage(error))
    }

    if (destroyed) return stopCamera()

    video.value.srcObject = stream
    await video.value.play().catch(() => {})

    guidance.value = 'Loading face models…'
    try {
        await ensureModels()
    } catch {
        return fail('The face models could not be loaded. Check your internet connection and try again.')
    }

    if (destroyed) return stopCamera()

    status.value = 'scanning'
    guidance.value = 'Look straight at the camera.'
    scheduleLoop()
}

const retry = () => {
    stopCamera()
    start()
}

/* ------------------------------------------------------------------ */
/* Detection loop                                                      */
/* ------------------------------------------------------------------ */

const scheduleLoop = () => {
    if (destroyed || status.value !== 'scanning') return
    loopTimer = window.setTimeout(tick, 200)
}

const distance = (a, b) => Math.hypot(a.x - b.x, a.y - b.y)

const eyeAspectRatio = (eye) =>
    (distance(eye[1], eye[5]) + distance(eye[2], eye[4])) / (2 * distance(eye[0], eye[3]))

/** Mean luminance (0-255) of a downscaled frame, used for the lighting hint. */
const sampleBrightness = () => {
    if (!brightnessCanvas) {
        brightnessCanvas = document.createElement('canvas')
        brightnessCanvas.width = 32
        brightnessCanvas.height = 32
    }

    try {
        const ctx = brightnessCanvas.getContext('2d', { willReadFrequently: true })
        ctx.drawImage(video.value, 0, 0, 32, 32)
        const { data } = ctx.getImageData(0, 0, 32, 32)

        let total = 0
        for (let i = 0; i < data.length; i += 4) {
            total += data[i] * 0.299 + data[i + 1] * 0.587 + data[i + 2] * 0.114
        }

        return total / (data.length / 4)
    } catch {
        return 128
    }
}

const tick = async () => {
    if (destroyed || status.value !== 'scanning' || busy) return

    const faceapi = window.faceapi
    if (!faceapi || !video.value || video.value.readyState < 2) return scheduleLoop()

    busy = true
    try {
        const options = new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.4 })
        const results = await faceapi
            .detectAllFaces(video.value, options)
            .withFaceLandmarks()
            .withFaceDescriptors()

        faceCount.value = results.length

        if (results.length === 0) {
            guidance.value = 'No face detected — move closer and look at the camera.'
        } else if (results.length > 1) {
            guidance.value = 'Multiple faces detected — make sure you are alone in the frame.'
        } else {
            const detection = results[0]

            // Liveness: count a blink when the eyes close and then reopen.
            const positions = detection.landmarks.positions
            const left = LEFT_EYE.map((i) => positions[i])
            const right = RIGHT_EYE.map((i) => positions[i])
            const ear = (eyeAspectRatio(left) + eyeAspectRatio(right)) / 2

            if (ear < EAR_CLOSED) {
                eyesClosed = true
            } else if (ear > EAR_OPEN && eyesClosed) {
                eyesClosed = false
                blinks.value += 1
            }

            const brightness = sampleBrightness()

            if (brightness < 45) {
                guidance.value = 'Too dark — move somewhere brighter.'
            } else if (brightness > 242) {
                guidance.value = 'Too bright — reduce the light behind you.'
            } else if (blinks.value < props.requiredBlinks) {
                const remaining = props.requiredBlinks - blinks.value
                guidance.value = `Blink slowly to confirm you are live (${remaining} left).`
            } else {
                capture(detection)
                return
            }
        }
    } catch {
        // A single unreadable frame is not fatal — keep scanning.
    } finally {
        busy = false
        scheduleLoop()
    }
}

const capture = (detection) => {
    const floats = Array.from(detection.descriptor, Number)

    if (floats.length !== props.descriptorLength) {
        return fail(`Unexpected face signature length (${floats.length}). Please try again.`)
    }

    descriptor.value = floats
    status.value = 'done'
    guidance.value = 'Face captured.'
    stopCamera()
    emit('captured', floats)
}

/* ------------------------------------------------------------------ */
/* Presentation helpers                                                */
/* ------------------------------------------------------------------ */

const statusLabel = computed(() => {
    if (status.value === 'idle') return 'Camera idle'
    if (status.value === 'loading') return 'Preparing camera'
    if (status.value === 'error') return 'Camera error'
    if (status.value === 'done') return 'Face captured'
    return faceCount.value === 1 ? '1 face detected' : `${faceCount.value} faces detected`
})

const statusTextClass = computed(() => (status.value === 'error' ? 'text-rose-500' : 'text-slate-400'))

const statusDotClass = computed(() => {
    if (status.value === 'error') return 'bg-rose-500'
    if (status.value === 'done') return 'bg-emerald-500'
    if (status.value === 'scanning') return 'animate-pulse bg-emerald-500'
    return 'bg-slate-400'
})

onBeforeUnmount(() => {
    destroyed = true
    stopCamera()
})

defineExpose({
    reset: () => {
        stopCamera()
        descriptor.value = null
        status.value = 'idle'
        guidance.value = ''
        errorMessage.value = ''
        blinks.value = 0
        faceCount.value = 0
    },
})
</script>

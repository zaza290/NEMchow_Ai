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

      <!-- Face stability countdown -->
      <div
        v-if="status === 'scanning' && countdown > 0"
        class="pointer-events-none absolute inset-0 z-20 flex flex-col items-center justify-center bg-slate-950/35 text-center"
      >
        <div class="flex h-24 w-24 items-center justify-center rounded-full border-4 border-white bg-slate-900/80 text-5xl font-black text-white shadow-xl">
          {{ countdown }}
        </div>
        <p class="mt-3 rounded-lg bg-slate-900/80 px-4 py-2 text-xs font-bold text-white">
          Keep still. Capturing your face...
        </p>
      </div>
      <!-- Idle -->
      <div
        v-if="status === 'idle'"
        class="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-slate-900/95 px-6 text-center"
      >
        <i class="bi text-5xl align-middle text-white" :class="icons.ui.camera"></i>
        <p class="text-sm font-bold text-white">Ready to set up face sign-in?</p>
        <p class="max-w-xs text-[11px] font-medium leading-relaxed text-slate-300">
          We will guide you. Keep your face inside the oval and look at the camera.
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
        <p class="text-[11px] font-bold uppercase tracking-widest text-slate-200">{{ guidance || 'Getting your camera ready…' }}</p>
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
        Retake face scan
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
    // Deprecated: capture no longer requires blinking.
    requiredBlinks: { type: Number, default: 1 },
    label: { type: String, default: 'Enable camera' },
})

const emit = defineEmits(['captured', 'cleared'])

const video = ref(null)
// Float32Array is not reactive-friendly; keep it shallow.
const descriptor = shallowRef(null)

const status = ref('idle') // idle | loading | scanning | done | error
const errorMessage = ref('')
const guidance = ref('')
const faceCount = ref(0)

let stream = null
let loopTimer = null
let busy = false
let stableDetections = 0
const countdown = ref(0)
let previousFaceBox = null
let countdownStartedAt = null
const REQUIRED_STABLE_DETECTIONS = 5
const COUNTDOWN_DURATION_MS = 3000

const resetStability = () => {
    stableDetections = 0
    previousFaceBox = null
    countdownStartedAt = null
    countdown.value = 0
}

let destroyed = false
let brightnessCanvas = null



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
            return 'Camera access is blocked. In Chrome, open this site settings, allow Camera access, then try again. You can also sign in with your password.'
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'We could not find a camera on this device. Try using a phone or another device with a camera, or sign in with your password.'
        case 'NotReadableError':
            return 'Your camera may be in use by another app. Close other apps using the camera, then try again.'
        default:
            return 'We could not start your camera. Check your browser permissions and try again, or use your password.'
    }
}

const fail = (message) => {
    errorMessage.value = message
    status.value = 'error'
    guidance.value = ''
    stopCamera()
}

const stopCamera = () => {
    resetStability()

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
    faceCount.value = 0
    resetStability()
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
    guidance.value = 'Center your face inside the oval and look at the camera.'
    scheduleLoop()
}

const retry = () => {
    emit('cleared')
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
    if (!faceapi || !video.value || video.value.readyState < 2) {
        return scheduleLoop()
    }

    busy = true

    try {
        const options = new faceapi.TinyFaceDetectorOptions({
            inputSize: 320,
            scoreThreshold: 0.4,
        })

        const results = await faceapi
            .detectAllFaces(video.value, options)
            .withFaceLandmarks()
            .withFaceDescriptors()

        if (destroyed || status.value !== 'scanning') return

        faceCount.value = results.length

        if (results.length === 0) {
            resetStability()
            guidance.value = 'We cannot see your face yet. Move a little closer and face the camera.'
            return
        }

        if (results.length > 1) {
            resetStability()
            guidance.value = 'More than one face appears in the camera. Please make sure only you are in view.'
            return
        }

        const detection = results[0]
        const brightness = sampleBrightness()

        if (brightness < 45) {
            resetStability()
            guidance.value = 'It is a little dark. Move somewhere with better lighting.'
            return
        }

        if (brightness > 242) {
            resetStability()
            guidance.value = 'There is too much light behind you. Turn toward a softer light.'
            return
        }

        const box = detection.detection?.box

        if (!box || box.width <= 0 || box.height <= 0) {
            resetStability()
            guidance.value = 'Please position your face clearly inside the oval.'
            return
        }

        const currentBox = {
            x: box.x,
            y: box.y,
            width: box.width,
            height: box.height,
        }

        let faceIsStable = false

        if (previousFaceBox) {
            const oldCenterX = previousFaceBox.x + previousFaceBox.width / 2
            const oldCenterY = previousFaceBox.y + previousFaceBox.height / 2
            const newCenterX = currentBox.x + currentBox.width / 2
            const newCenterY = currentBox.y + currentBox.height / 2

            const oldDiagonal = Math.hypot(
                previousFaceBox.width,
                previousFaceBox.height
            )

            const movement = Math.hypot(
                newCenterX - oldCenterX,
                newCenterY - oldCenterY
            )

            const widthChange = Math.abs(
                currentBox.width - previousFaceBox.width
            ) / previousFaceBox.width

            const heightChange = Math.abs(
                currentBox.height - previousFaceBox.height
            ) / previousFaceBox.height

            faceIsStable =
                movement <= Math.max(oldDiagonal * 0.07, 8) &&
                widthChange <= 0.12 &&
                heightChange <= 0.12
        }

        if (!previousFaceBox || !faceIsStable) {
            stableDetections = 1
            countdownStartedAt = null
            countdown.value = 0
            guidance.value = 'Position your face and hold still. Please avoid moving.'
        } else {
            stableDetections += 1
        }

        previousFaceBox = currentBox

        if (stableDetections >= REQUIRED_STABLE_DETECTIONS) {
            if (countdownStartedAt === null) {
                countdownStartedAt = Date.now()
                countdown.value = 3
                guidance.value = 'Great! Keep your face steady.'
            }

            const elapsed = Date.now() - countdownStartedAt
            const remaining = COUNTDOWN_DURATION_MS - elapsed

            if (remaining <= 0) {
                capture(detection)
                return
            }

            countdown.value = Math.ceil(remaining / 1000)
            guidance.value = 'Keep still and look directly at the camera.'
        } else {
            guidance.value = `Hold still while we check your face (${stableDetections}/${REQUIRED_STABLE_DETECTIONS}).`
        }
    } catch {
        resetStability()
        // A single unreadable frame is not fatal - keep scanning.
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
    guidance.value = 'Your face scan is ready!'
    stopCamera()
    emit('captured', floats)
}

/* ------------------------------------------------------------------ */
/* Presentation helpers                                                */
/* ------------------------------------------------------------------ */

const statusLabel = computed(() => {
    if (status.value === 'idle') return 'Ready to start'
    if (status.value === 'loading') return 'Getting your camera ready'
    if (status.value === 'error') return 'Camera needs attention'
    if (status.value === 'done') return 'Face scan complete'
    return faceCount.value === 1 ? 'Your face is in view' : faceCount.value > 1 ? 'More than one face in view' : 'Looking for your face...'
})

const statusTextClass = computed(() => (status.value === 'error' ? 'text-[var(--color-danger)]' : 'text-[var(--color-text-muted)]'))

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
        emit('cleared')
        stopCamera()
        descriptor.value = null
        status.value = 'idle'
        guidance.value = ''
        errorMessage.value = ''
        faceCount.value = 0
        resetStability()
    },
})
</script>

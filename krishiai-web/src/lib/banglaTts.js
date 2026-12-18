import wasmUrl from 'espeak-ng/dist/espeak-ng.wasm?url'

/**
 * Bangla text-to-speech fallback using eSpeak-NG compiled to WebAssembly.
 *
 * Runs fully in the browser (no server, no AI tokens). The 18 MB wasm engine
 * is only downloaded when a Bangla answer actually needs to be read aloud and
 * the device has no Bangla system voice.
 */

// Bangla voice for the eSpeak fallback. Plain `bn` at the default rate was
// judged the most understandable of the tested variants.
const ESPEAK_VOICE = 'bn'
const ESPEAK_RATE = 150

let factoryPromise = null
let currentAudio = null
let generation = 0

const loadFactory = () => {
  if (!factoryPromise) {
    factoryPromise = import('espeak-ng')
      .then((module) => module.default)
      .catch((error) => {
        factoryPromise = null
        throw error
      })
  }

  return factoryPromise
}

export const espeakAvailable = () =>
  typeof window !== 'undefined' &&
  typeof window.Audio !== 'undefined' &&
  typeof window.Blob !== 'undefined'

const synthesize = async (text) => {
  const factory = await loadFactory()
  const fileName = `tts-${Date.now()}.wav`

  const module = await factory({
    arguments: [
      '-v', ESPEAK_VOICE,
      '-s', String(ESPEAK_RATE),
      '-w', fileName,
      '--', text,
    ],
    locateFile: (path) => (path.endsWith('.wasm') ? wasmUrl : path),
  })

  const wav = module.FS.readFile(fileName)
  module.FS.unlink(fileName)

  return wav
}

/**
 * Speak Bangla text with eSpeak-NG. Resolves true once playback starts.
 * `onEnd` fires when playback finishes, fails or is cancelled.
 */
export const speakBangla = async (text, { onEnd } = {}) => {
  const token = (generation += 1)

  try {
    const wav = await synthesize(text)

    if (token !== generation) {
      return false
    }

    const url = URL.createObjectURL(new Blob([wav], { type: 'audio/wav' }))
    const audio = new Audio(url)
    currentAudio = audio
    audio.onended = audio.onerror = () => {
      URL.revokeObjectURL(url)

      if (currentAudio === audio) {
        currentAudio = null
      }

      onEnd?.()
    }

    await audio.play()

    return true
  } catch (error) {
    console.error('Bangla speech synthesis failed', error)

    if (token === generation) {
      onEnd?.()
    }

    return false
  }
}

export const stopBangla = () => {
  generation += 1

  if (currentAudio) {
    currentAudio.pause()
    currentAudio = null
  }
}

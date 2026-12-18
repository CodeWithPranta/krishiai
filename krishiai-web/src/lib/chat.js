import { espeakAvailable, speakBangla, stopBangla } from './banglaTts'

const CHAT_KEY = 'krishiai.chat'

const BANGLA_SCRIPT = /[\u0980-\u09FF]/

/**
 * Persist the guest chat session so a reload keeps the same conversation.
 */
export const chatStore = {
  read: () => {
    try {
      const raw = window.localStorage.getItem(CHAT_KEY)
      const value = raw ? JSON.parse(raw) : null

      return value?.sessionId && value?.guestToken ? value : null
    } catch {
      return null
    }
  },
  write: ({ sessionId, guestToken }) => {
    if (!sessionId || !guestToken) {
      return
    }

    window.localStorage.setItem(
      CHAT_KEY,
      JSON.stringify({ sessionId, guestToken }),
    )
  },
  clear: () => window.localStorage.removeItem(CHAT_KEY),
}

/**
 * Create a Web Speech API recognizer for the active language, if supported.
 */
export const createRecognition = (language) => {
  const Recognition =
    window.SpeechRecognition || window.webkitSpeechRecognition

  if (!Recognition) {
    return null
  }

  const recognition = new Recognition()
  recognition.lang = language === 'bn' ? 'bn-BD' : 'en-US'
  recognition.interimResults = false
  recognition.continuous = false
  recognition.maxAlternatives = 1

  return recognition
}

export const speechSupported = () =>
  typeof window !== 'undefined' &&
  Boolean(window.SpeechRecognition || window.webkitSpeechRecognition)

export const synthesisSupported = () =>
  typeof window !== 'undefined' && 'speechSynthesis' in window

/**
 * Score how well a system voice fits a language, so the best available
 * voice is picked without hard-coding platform-specific names.
 */
const voiceScore = (voice, language) => {
  const lang = (voice.lang || '').toLowerCase()
  const target = language === 'bn' ? 'bn' : 'en'

  if (!lang.startsWith(target)) {
    return 0
  }

  let score = 1

  if (lang.startsWith(`${target}-`)) {
    score += 1
  }

  if (language === 'bn' && lang === 'bn-bd') {
    score += 2
  }

  if (language === 'en' && lang === 'en-us') {
    score += 2
  }

  if (voice.name?.includes('Google')) {
    score += 2
  }

  if (voice.localService) {
    score += 1
  }

  return score
}

const pickVoice = (language, voices) => {
  let best = null
  let bestScore = 0

  for (const voice of voices) {
    const score = voiceScore(voice, language)

    if (score > bestScore) {
      best = voice
      bestScore = score
    }
  }

  return best
}

/**
 * Whether the device has a voice that can pronounce the given language.
 */
export const hasVoiceFor = (language) =>
  synthesisSupported() &&
  pickVoice(language, window.speechSynthesis.getVoices()) !== null

/**
 * Split text into Bangla and English runs so mixed replies are read with the
 * right voice. Characters like digits and punctuation stay with the current run.
 */
export const textSegments = (text, fallbackLanguage = 'en') => {
  const cleaned = String(text ?? '')
    .replace(/[*_#`|>]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

  if (!cleaned) {
    return []
  }

  const segments = []
  let current = { language: fallbackLanguage, text: '' }

  for (const char of cleaned) {
    const language = BANGLA_SCRIPT.test(char)
      ? 'bn'
      : /[A-Za-z]/.test(char)
        ? 'en'
        : null

    if (language && language !== current.language && current.text.trim()) {
      segments.push(current)
      current = { language, text: '' }
    }

    if (language) {
      current.language = language
    }

    current.text += char
  }

  if (current.text.trim()) {
    segments.push(current)
  }

  return segments
}

/**
 * Split a segment into sentence-sized chunks. Chrome stops speaking very long
 * utterances, so shorter chunks keep the whole answer audible.
 */
const chunkText = (text, max = 180) => {
  const sentences = text.match(/[^.!?।]+[.!?।]?/g) ?? [text]
  const chunks = []

  for (const sentence of sentences) {
    if (sentence.length <= max) {
      chunks.push(sentence)
      continue
    }

    for (let index = 0; index < sentence.length; index += max) {
      chunks.push(sentence.slice(index, index + max))
    }
  }

  return chunks.map((chunk) => chunk.trim()).filter(Boolean)
}

/**
 * Languages in the text that have no matching system voice, so the UI can
 * explain why part of a reply cannot be read aloud.
 */
export const missingVoices = (text, language = 'en') => {
  const voices = synthesisSupported()
    ? window.speechSynthesis.getVoices()
    : []
  const missing = new Set()

  for (const segment of textSegments(text, language)) {
    if (!pickVoice(segment.language, voices)) {
      missing.add(segment.language)
    }
  }

  return [...missing]
}

/**
 * Read text aloud with the browser's built-in voices (no AI tokens used).
 * Mixed Bangla/English text is split so each run gets a matching voice.
 * Returns true when at least one chunk was queued.
 */
export const speak = (text, language = 'en', { onEnd } = {}) => {
  if (!synthesisSupported() || !text) {
    onEnd?.({ spoken: false })

    return false
  }

  const synth = window.speechSynthesis
  const voices = synth.getVoices()
  const segments = textSegments(text, language)
  const needsBangla = segments.some((segment) => segment.language === 'bn')

  // No Bangla system voice: use the offline eSpeak-NG engine instead.
  if (needsBangla && !pickVoice('bn', voices) && espeakAvailable()) {
    stopSpeaking()
    speakBangla(text, { onEnd: () => onEnd?.({ spoken: true }) })

    return true
  }

  const queue = []

  for (const segment of segments) {
    const voice = pickVoice(segment.language, voices)

    if (!voice) {
      continue
    }

    for (const chunk of chunkText(segment.text)) {
      queue.push({ chunk, voice })
    }
  }

  if (queue.length === 0) {
    onEnd?.({ spoken: false })

    return false
  }

  stopSpeaking()

  let remaining = queue.length
  const finish = () => {
    remaining -= 1

    if (remaining <= 0) {
      onEnd?.({ spoken: true })
    }
  }

  for (const item of queue) {
    const utterance = new SpeechSynthesisUtterance(item.chunk)
    utterance.voice = item.voice
    utterance.lang = item.voice.lang
    utterance.rate = 0.95
    utterance.onend = finish
    utterance.onerror = finish
    synth.speak(utterance)
  }

  return true
}

export const stopSpeaking = () => {
  if (synthesisSupported()) {
    window.speechSynthesis.cancel()
  }

  stopBangla()
}

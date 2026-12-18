import {
  Camera,
  Leaf,
  Loader2,
  Mic,
  Plus,
  Send,
  Sparkles,
  Square,
  Volume2,
  X,
} from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import Seo from '../components/Seo'
import VoiceIndicator from '../components/VoiceIndicator'
import { useAuth } from '../contexts/auth-context'
import { useToast } from '../contexts/toast-context'
import { api, apiError } from '../lib/api'
import {
  chatStore,
  createRecognition,
  speak,
  speechSupported,
  stopSpeaking,
  synthesisSupported,
} from '../lib/chat'
import { formatDate } from '../lib/format'
import { compressImage, MAX_UPLOAD_BYTES } from '../lib/images'
import { Button, Spinner, Textarea } from '../components/ui'
import { useApi } from '../hooks/useApi'

const SUGGESTIONS = [
  'chat.suggestion1',
  'chat.suggestion2',
  'chat.suggestion3',
  'chat.suggestion4',
]

export default function ChatPage() {
  const { t, i18n } = useTranslation()
  const { isAuthenticated, user } = useAuth()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()

  const [messages, setMessages] = useState([])
  const [text, setText] = useState('')
  const [attachment, setAttachment] = useState(null)
  const [sending, setSending] = useState(false)
  const [error, setError] = useState(null)
  const [historyOpen, setHistoryOpen] = useState(false)
  const [sessionId, setSessionId] = useState(() => chatStore.read()?.sessionId ?? null)
  const [guestToken, setGuestToken] = useState(
    () => chatStore.read()?.guestToken ?? null,
  )
  const [listening, setListening] = useState(false)
  const [speakingId, setSpeakingId] = useState(null)

  const {
    data: sessionsData,
    loading: sessionsLoading,
    reload: reloadSessions,
  } = useApi(
    isAuthenticated ? 'chat-sessions' : 'chat-sessions-guest',
    async (signal) => {
      if (!isAuthenticated) {
        return []
      }

      const { data } = await api.get('/chat/sessions', { signal })

      return data.data ?? []
    },
  )

  const sessions = sessionsData ?? []

  const bottomRef = useRef(null)
  const fileInputRef = useRef(null)
  const recognitionRef = useRef(null)

  useEffect(() => {
    bottomRef.current?.scrollIntoView({ behavior: 'smooth', block: 'end' })
  }, [messages, sending])

  useEffect(
    () => () => {
      stopSpeaking()
      recognitionRef.current?.stop?.()
    },
    [],
  )

  const clearAttachment = useCallback(() => {
    setAttachment((current) => {
      if (current?.preview) {
        URL.revokeObjectURL(current.preview)
      }

      return null
    })

    if (fileInputRef.current) {
      fileInputRef.current.value = ''
    }
  }, [])

  const handleFile = useCallback(
    async (event) => {
      const file = event.target.files?.[0]

      if (!file) {
        return
      }

      if (!file.type.startsWith('image/')) {
        setError(t('validation.images'))

        return
      }

      if (file.size > MAX_UPLOAD_BYTES) {
        setError(t('listingForm.tooLarge'))

        return
      }

      setError(null)

      try {
        const compressed = await compressImage(file)
        setAttachment({
          file: compressed,
          preview: URL.createObjectURL(compressed),
        })
      } catch {
        setAttachment({ file, preview: URL.createObjectURL(file) })
      }
    },
    [t],
  )

  const toggleListening = useCallback(() => {
    if (listening) {
      recognitionRef.current?.stop()
      setListening(false)

      return
    }

    const recognition = createRecognition(language)

    if (!recognition) {
      return
    }

    recognitionRef.current = recognition
    recognition.onresult = (event) => {
      const transcript = event.results?.[0]?.[0]?.transcript ?? ''
      setText((current) => (current ? `${current} ${transcript}` : transcript))
    }
    recognition.onend = () => setListening(false)
    recognition.onerror = () => setListening(false)

    try {
      recognition.start()
      setListening(true)
    } catch {
      setListening(false)
    }
  }, [language, listening])

  const handleSpeak = useCallback(
    (message) => {
      if (speakingId === message.id) {
        stopSpeaking()
        setSpeakingId(null)

        return
      }

      const started = speak(message.message_text, message.language || language, {
        onEnd: () =>
          setSpeakingId((current) => (current === message.id ? null : current)),
      })

      if (started) {
        setSpeakingId(message.id)
      } else {
        toast.error(t('chat.speakFailed'))
      }
    },
    [language, speakingId, t, toast],
  )

  const sendMessage = useCallback(async () => {
    const question = text.trim()

    if ((!question && !attachment) || sending) {
      return
    }

    const form = new FormData()

    if (question) {
      form.append('message_text', question)
    }

    if (attachment) {
      form.append('image', attachment.file)
    }

    form.append('language', language)

    if (sessionId) {
      form.append('session_id', sessionId)
    }

    if (guestToken) {
      form.append('guest_token', guestToken)
    }

    const optimisticId = `local-${Date.now()}`
    const optimistic = {
      id: optimisticId,
      sender: 'user',
      message_text: question,
      image_url: attachment?.preview ?? null,
      input_type: attachment ? 'image' : 'text',
      recommended_medicines: [],
      is_organic_fallback: false,
      created_at: new Date().toISOString(),
    }

    setMessages((current) => [...current, optimistic])
    setText('')
    clearAttachment()
    setSending(true)
    setError(null)

    try {
      const { data } = await api.post('/chat/send', form)
      const payload = data.data

      setSessionId(payload.session_id)
      setGuestToken(payload.guest_token)

      if (!isAuthenticated) {
        chatStore.write({
          sessionId: payload.session_id,
          guestToken: payload.guest_token,
        })
      }

      setMessages((current) => [...current, payload.message])
      reloadSessions()
    } catch (requestError) {
      setMessages((current) => current.filter((item) => item.id !== optimisticId))
      setError(
        requestError?.response?.status === 503
          ? t('chat.errorUnavailable')
          : apiError(requestError),
      )
    } finally {
      setSending(false)
    }
  }, [
    attachment,
    clearAttachment,
    guestToken,
    isAuthenticated,
    language,
    reloadSessions,
    sending,
    sessionId,
    t,
    text,
  ])

  const startNewChat = useCallback(() => {
    stopSpeaking()
    setSpeakingId(null)
    setMessages([])
    setSessionId(null)
    setGuestToken(null)
    setText('')
    setError(null)
    clearAttachment()
    chatStore.clear()
    setHistoryOpen(false)
  }, [clearAttachment])

  const loadSession = useCallback(
    async (id) => {
      stopSpeaking()
      setSpeakingId(null)
      setError(null)
      setHistoryOpen(false)

      try {
        const { data } = await api.get(`/chat/sessions/${id}`)
        const session = data.data
        setSessionId(session.id)
        setMessages(
          (session.messages ?? []).map((message) => ({
            ...message,
            language: session.language,
          })),
        )
      } catch (requestError) {
        setError(apiError(requestError))
      }
    },
    [],
  )

  const onComposerKeyDown = (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
      event.preventDefault()
      sendMessage()
    }
  }

  return (
    <>
      <Seo title={t('chat.title')} description={t('chat.subtitle')} />

      <div className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-10">
        <div className="grid gap-6 lg:grid-cols-[260px_1fr]">
          <aside className="hidden lg:block">
            <div className="surface-card sticky top-24 flex max-h-[calc(100svh-8rem)] flex-col overflow-hidden">
              <div className="flex items-center justify-between border-b border-stone-100 px-4 py-3">
                <p className="text-xs font-bold tracking-wide text-stone-500 uppercase">
                  {t('chat.history')}
                </p>
                <button
                  type="button"
                  onClick={startNewChat}
                  className="inline-flex items-center gap-1 rounded-lg bg-brand-50 px-2 py-1 text-xs font-semibold text-brand-800 hover:bg-brand-100"
                >
                  <Plus className="size-3.5" />
                  {t('chat.newChat')}
                </button>
              </div>

              <div className="scrollbar-thin flex-1 overflow-y-auto p-2">
                {!isAuthenticated ? (
                  <p className="px-2 py-4 text-xs leading-relaxed text-stone-500">
                    {t('chat.guestNotice')}
                  </p>
                ) : sessionsLoading ? (
                  <Spinner className="py-6" />
                ) : sessions.length === 0 ? (
                  <p className="px-2 py-4 text-xs text-stone-500">
                    {t('chat.emptyHistory')}
                  </p>
                ) : (
                  sessions.map((session) => (
                    <button
                      key={session.id}
                      type="button"
                      onClick={() => loadSession(session.id)}
                      className={`w-full rounded-lg px-2.5 py-2 text-left transition hover:bg-stone-50 ${
                        session.id === sessionId ? 'bg-brand-50' : ''
                      }`}
                    >
                      <p className="line-clamp-1 text-xs font-semibold text-stone-800">
                        {session.title || t('chat.title')}
                      </p>
                      <p className="mt-0.5 text-[10px] text-stone-500">
                        {formatDate(session.created_at, language, {
                          month: 'short',
                          day: 'numeric',
                        })}
                        {session.messages_count
                          ? ` · ${session.messages_count}`
                          : ''}
                      </p>
                    </button>
                  ))
                )}
              </div>

              {isAuthenticated && (
                <div className="border-t border-stone-100 px-4 py-2.5">
                  <p className="truncate text-[11px] text-stone-500">
                    {user?.name}
                  </p>
                </div>
              )}
            </div>
          </aside>

          <section className="flex min-h-[calc(100svh-11rem)] flex-col">
            <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h1 className="flex items-center gap-2 text-xl font-extrabold text-stone-900 sm:text-2xl">
                  <span className="flex size-9 items-center justify-center rounded-xl bg-brand-700 text-white">
                    <Sparkles className="size-5" />
                  </span>
                  {t('chat.title')}
                </h1>
                <p className="mt-1 text-xs text-stone-500 sm:text-sm">
                  {t('chat.subtitle')}
                </p>
              </div>

              <button
                type="button"
                onClick={() => setHistoryOpen((open) => !open)}
                className="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-semibold text-stone-700 lg:hidden"
              >
                {t('chat.history')}
              </button>
            </div>

            {historyOpen && (
              <div className="surface-card mb-4 p-3 lg:hidden">
                <div className="flex items-center justify-between">
                  <p className="text-xs font-bold text-stone-500 uppercase">
                    {t('chat.history')}
                  </p>
                  <button
                    type="button"
                    onClick={startNewChat}
                    className="text-xs font-semibold text-brand-700"
                  >
                    {t('chat.newChat')}
                  </button>
                </div>
                <div className="mt-2 max-h-56 space-y-1 overflow-y-auto">
                  {!isAuthenticated ? (
                    <p className="py-2 text-xs text-stone-500">{t('chat.guestNotice')}</p>
                  ) : sessions.length === 0 ? (
                    <p className="py-2 text-xs text-stone-500">{t('chat.emptyHistory')}</p>
                  ) : (
                    sessions.map((session) => (
                      <button
                        key={session.id}
                        type="button"
                        onClick={() => loadSession(session.id)}
                        className="block w-full truncate rounded-lg px-2 py-2 text-left text-xs font-medium text-stone-700 hover:bg-stone-50"
                      >
                        {session.title || t('chat.title')}
                      </button>
                    ))
                  )}
                </div>
              </div>
            )}

            {!isAuthenticated && (
              <div className="mb-3 rounded-xl border border-harvest-400/40 bg-harvest-100/60 px-3.5 py-2.5 text-xs text-stone-700">
                {t('chat.guestNotice')}{' '}
                <Link to="/login" className="font-semibold text-brand-800 underline">
                  {t('nav.login')}
                </Link>
              </div>
            )}

            <div className="surface-card flex flex-1 flex-col overflow-hidden">
              <div className="scrollbar-thin flex-1 space-y-4 overflow-y-auto p-4 sm:max-h-[calc(100svh-20rem)] sm:min-h-64 sm:p-5">
                {messages.length === 0 ? (
                  <div className="mx-auto max-w-md py-6 text-center">
                    <div className="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-100 text-brand-800">
                      <Sparkles className="size-7" />
                    </div>
                    <h2 className="mt-4 text-base font-bold text-stone-900">
                      {t('chat.welcomeTitle')}
                    </h2>
                    <p className="mt-1 text-sm leading-relaxed text-stone-500">
                      {t('chat.welcomeText')}
                    </p>
                    <div className="mt-5 flex flex-col gap-2">
                      {SUGGESTIONS.map((key) => (
                        <button
                          key={key}
                          type="button"
                          onClick={() => setText(t(key))}
                          className="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-left text-xs font-medium text-stone-700 transition hover:border-brand-300 hover:bg-brand-50"
                        >
                          {t(key)}
                        </button>
                      ))}
                    </div>
                  </div>
                ) : (
                  messages.map((message) => (
                    <div
                      key={message.id}
                      className={`flex ${
                        message.sender === 'user' ? 'justify-end' : 'justify-start'
                      }`}
                    >
                      <div
                        className={`max-w-[92%] sm:max-w-[85%] ${
                          message.sender === 'user'
                            ? 'rounded-2xl rounded-br-sm bg-brand-700 px-4 py-3 text-white'
                            : 'rounded-2xl rounded-bl-sm border border-stone-200 bg-white px-4 py-3 shadow-sm'
                        }`}
                      >
                        {message.image_url && (
                          <img
                            src={message.image_url}
                            alt={t('chat.photoOnly')}
                            className="mb-2 max-h-56 rounded-xl object-cover"
                          />
                        )}

                        {message.message_text && (
                          <p className="prose-ai whitespace-pre-line">
                            {message.message_text}
                          </p>
                        )}

                        {message.recommended_medicines?.length > 0 && (
                          <div className="mt-3 space-y-2 border-t border-stone-100 pt-3">
                            <p className="flex items-center gap-1 text-[11px] font-bold tracking-wide text-brand-800 uppercase">
                              <Leaf className="size-3.5" />
                              {t('chat.recommended')}
                            </p>
                            {message.recommended_medicines.map((medicine) => (
                              <div
                                key={medicine.id}
                                className="rounded-lg bg-brand-50/70 px-3 py-2"
                              >
                                <p className="text-xs font-semibold text-stone-900">
                                  {medicine.brand_name}
                                  <span className="ml-1 font-normal text-stone-500">
                                    · {medicine.company_name}
                                  </span>
                                </p>
                                <p className="mt-0.5 text-[11px] text-stone-600">
                                  <span className="font-semibold">
                                    {t('chat.medicineDosage')}:
                                  </span>{' '}
                                  {medicine.dosage}
                                </p>
                                {medicine.application_method && (
                                  <p className="mt-0.5 text-[11px] text-stone-600">
                                    <span className="font-semibold">
                                      {t('chat.medicineApplication')}:
                                    </span>{' '}
                                    {medicine.application_method}
                                  </p>
                                )}
                              </div>
                            ))}
                          </div>
                        )}

                        {message.is_organic_fallback && (
                          <p className="mt-2 flex items-start gap-1.5 rounded-lg bg-brand-50 px-2.5 py-2 text-[11px] text-brand-900">
                            <Leaf className="mt-0.5 size-3.5 shrink-0" />
                            {t('chat.organicFallback')}
                          </p>
                        )}

                        {message.sender === 'ai' && synthesisSupported() && (
                          <button
                            type="button"
                            onClick={() => handleSpeak(message)}
                            className="mt-2 inline-flex items-center gap-1 text-[11px] font-semibold text-brand-700 hover:text-brand-900"
                          >
                            {speakingId === message.id ? (
                              <>
                                <Square className="size-3 fill-current" />
                                {t('chat.stopSpeaking')}
                              </>
                            ) : (
                              <>
                                <Volume2 className="size-3.5" />
                                {t('chat.speak')}
                              </>
                            )}
                          </button>
                        )}
                      </div>
                    </div>
                  ))
                )}

                {sending && (
                  <div className="flex justify-start">
                    <div className="flex items-center gap-2 rounded-2xl rounded-bl-sm border border-stone-200 bg-white px-4 py-3 text-xs text-stone-500">
                      <Loader2 className="size-4 animate-spin text-brand-600" />
                      {t('chat.thinking')}
                    </div>
                  </div>
                )}

                <div ref={bottomRef} />
              </div>

              {error && (
                <div className="border-t border-red-100 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-700">
                  {error}
                </div>
              )}

              {attachment && (
                <div className="flex items-center gap-3 border-t border-stone-100 bg-stone-50 px-4 py-2.5">
                  <img
                    src={attachment.preview}
                    alt={t('chat.photoOnly')}
                    className="size-12 rounded-lg object-cover"
                  />
                  <p className="flex-1 text-xs text-stone-600">{t('chat.imageHint')}</p>
                  <button
                    type="button"
                    onClick={clearAttachment}
                    className="rounded-lg p-1.5 text-stone-500 hover:bg-stone-200"
                    aria-label={t('chat.removePhoto')}
                  >
                    <X className="size-4" />
                  </button>
                </div>
              )}

              <div className="border-t border-stone-200 p-3 sm:p-4">
                <div className="flex flex-wrap items-end gap-1.5 sm:flex-nowrap">
                  <input
                    ref={fileInputRef}
                    type="file"
                    accept="image/*"
                    className="sr-only"
                    onChange={handleFile}
                  />
                  <button
                    type="button"
                    onClick={() => fileInputRef.current?.click()}
                    className="order-2 shrink-0 rounded-xl p-2.5 text-stone-500 transition hover:bg-stone-100 hover:text-brand-700 sm:order-none"
                    aria-label={t('chat.attach')}
                    title={t('chat.imageHint')}
                  >
                    <Camera className="size-5" />
                  </button>

                  {speechSupported() && (
                    <button
                      type="button"
                      onClick={toggleListening}
                      className={`order-3 shrink-0 rounded-xl p-2.5 transition sm:order-none ${
                        listening
                          ? 'bg-red-100 text-red-600 ring-2 ring-red-200'
                          : 'text-stone-500 hover:bg-stone-100 hover:text-brand-700'
                      }`}
                      aria-label={listening ? t('chat.listening') : t('chat.voice')}
                      title={listening ? t('chat.listening') : t('chat.voice')}
                    >
                      {listening ? (
                        <VoiceIndicator className="size-5" />
                      ) : (
                        <Mic className="size-5" />
                      )}
                    </button>
                  )}

                  <Textarea
                    rows={1}
                    value={text}
                    onChange={(event) => setText(event.target.value)}
                    onKeyDown={onComposerKeyDown}
                    placeholder={
                      listening ? t('chat.listening') : t('chat.placeholder')
                    }
                    className="order-1 max-h-32 min-h-[2.75rem] w-full min-w-0 basis-full resize-none py-2.5 sm:order-none sm:w-auto sm:flex-1 sm:basis-0"
                    disabled={sending}
                  />

                  <Button
                    onClick={sendMessage}
                    loading={sending}
                    disabled={(!text.trim() && !attachment) || sending}
                    className="order-4 ml-auto shrink-0 !px-3.5 sm:order-none sm:ml-0"
                    aria-label={t('chat.send')}
                  >
                    {!sending && <Send className="size-4" />}
                    <span className="hidden sm:inline">{t('chat.send')}</span>
                  </Button>
                </div>

                <p className="mt-2 text-center text-[10px] leading-relaxed text-stone-400">
                  {t('chat.disclaimer')}
                </p>
              </div>
            </div>
          </section>
        </div>
      </div>
    </>
  )
}

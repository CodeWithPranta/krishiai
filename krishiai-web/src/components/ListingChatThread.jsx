import {
  ArrowLeft,
  Mic,
  RefreshCw,
  Send,
  Store,
} from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import { useToast } from '../contexts/toast-context'
import { api, apiError } from '../lib/api'
import { createRecognition, speechSupported } from '../lib/chat'
import { formatTime, listingTitle } from '../lib/format'
import { Button, Input, Spinner } from './ui'
import VoiceIndicator from './VoiceIndicator'

const MAX_MESSAGE_LENGTH = 1000
const POLL_INTERVAL_MS = 8000

/**
 * Text conversation between a buyer and a seller about a single listing.
 *
 * Works both inside the listing detail modal and on the messages page. The
 * microphone button uses the browser speech recognizer as a typing shortcut;
 * it never uploads audio.
 */
export default function ListingChatThread({
  conversationId,
  initialConversation = null,
  onBack,
  onActivity,
}) {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const toast = useToast()

  const [conversation, setConversation] = useState(initialConversation)
  const [loading, setLoading] = useState(!initialConversation)
  const [loadError, setLoadError] = useState(null)
  const [refreshing, setRefreshing] = useState(false)
  const [text, setText] = useState('')
  const [inputType, setInputType] = useState('text')
  const [sending, setSending] = useState(false)
  const [listening, setListening] = useState(false)

  const listRef = useRef(null)
  const recognitionRef = useRef(null)
  const onActivityRef = useRef(onActivity)
  const [voiceSupported] = useState(() => speechSupported())

  useEffect(() => {
    onActivityRef.current = onActivity
  })

  useEffect(() => {
    const controller = new AbortController()

    api
      .get(`/conversations/${conversationId}`, { signal: controller.signal })
      .then(({ data }) => {
        setConversation(data.data)
        setLoadError(null)
        setLoading(false)
        onActivityRef.current?.()
      })
      .catch((error) => {
        if (error?.code === 'ERR_CANCELED') {
          return
        }

        setLoadError(apiError(error))
        setLoading(false)
      })

    return () => controller.abort()
  }, [conversationId])

  useEffect(() => {
    const timer = window.setInterval(() => {
      if (document.visibilityState === 'hidden') {
        return
      }

      api
        .get(`/conversations/${conversationId}`)
        .then(({ data }) => setConversation(data.data))
        .catch(() => {})
    }, POLL_INTERVAL_MS)

    return () => window.clearInterval(timer)
  }, [conversationId])

  useEffect(
    () => () => {
      recognitionRef.current?.stop?.()
    },
    [],
  )

  const messageCount = conversation?.messages?.length ?? 0

  useEffect(() => {
    if (listRef.current) {
      listRef.current.scrollTop = listRef.current.scrollHeight
    }
  }, [messageCount])

  const handleRefresh = useCallback(async () => {
    setRefreshing(true)

    try {
      const { data } = await api.get(`/conversations/${conversationId}`)

      setConversation(data.data)
      setLoadError(null)
      setLoading(false)
      onActivityRef.current?.()
    } catch (error) {
      toast.error(apiError(error))
    } finally {
      setRefreshing(false)
    }
  }, [conversationId, toast])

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

      if (transcript) {
        setText((current) => (current ? `${current} ${transcript}` : transcript))
        setInputType('voice')
      }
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

  const handleSend = async (event) => {
    event.preventDefault()

    const body = text.trim()

    if (!body || sending) {
      return
    }

    setSending(true)

    try {
      const { data } = await api.post(`/conversations/${conversationId}/messages`, {
        body,
        input_type: inputType,
      })
      const message = data.data

      setConversation((current) =>
        current
          ? {
              ...current,
              last_message: message,
              last_message_at: message.created_at,
              messages: [...(current.messages ?? []), message],
            }
          : current,
      )
      setText('')
      setInputType('text')
      onActivityRef.current?.()
    } catch (error) {
      toast.error(apiError(error))
    } finally {
      setSending(false)
    }
  }

  if (loading && !conversation) {
    return <Spinner />
  }

  if (loadError && !conversation) {
    return (
      <div className="py-8 text-center">
        <p className="text-sm text-stone-500">{loadError}</p>
        <Button variant="secondary" className="mt-3" onClick={handleRefresh}>
          {t('common.retry')}
        </Button>
      </div>
    )
  }

  const listing = conversation.listing
  const otherParty = conversation.other_party
  const messages = conversation.messages ?? []

  return (
    <div className="flex min-w-0 flex-col gap-3">
      <div className="flex items-start gap-2.5 border-b border-stone-100 pb-3">
        {onBack && (
          <Button
            variant="ghost"
            size="sm"
            className="shrink-0 px-2 md:hidden"
            onClick={onBack}
            aria-label={t('common.back')}
          >
            <ArrowLeft className="size-4" />
          </Button>
        )}

        {listing?.image ? (
          <img
            src={listing.image}
            alt=""
            className="size-11 shrink-0 rounded-lg border border-stone-200 object-cover"
          />
        ) : (
          <span className="flex size-11 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
            <Store className="size-5" />
          </span>
        )}

        <div className="min-w-0 flex-1">
          {listing ? (
            <Link
              to={`/listings/${listing.slug || listing.id}`}
              className="block truncate text-sm font-bold text-stone-900 hover:text-brand-700"
            >
              {listingTitle(listing, language)}
            </Link>
          ) : (
            <p className="truncate text-sm font-bold text-stone-900">
              {t('listingChat.title')}
            </p>
          )}
          {otherParty && (
            <p className="truncate text-xs text-stone-500">
              {t('listingChat.with', { name: otherParty.name })}
            </p>
          )}
        </div>

        <Button
          variant="ghost"
          size="sm"
          className="shrink-0 px-2"
          onClick={handleRefresh}
          disabled={refreshing}
          aria-label={t('listingChat.refresh')}
          title={t('listingChat.refresh')}
        >
          <RefreshCw className={`size-4 ${refreshing ? 'animate-spin' : ''}`} />
        </Button>
      </div>

      <div
        ref={listRef}
        className="flex max-h-[46vh] min-h-40 flex-col gap-2.5 overflow-y-auto rounded-xl bg-stone-50 p-3"
        aria-live="polite"
      >
        {messages.length === 0 ? (
          <p className="m-auto max-w-xs text-center text-xs leading-relaxed text-stone-500">
            {t('listingChat.emptyThread')}
          </p>
        ) : (
          messages.map((message) => (
            <div
              key={message.id}
              className={`max-w-[85%] rounded-2xl px-3.5 py-2 text-sm leading-relaxed break-words whitespace-pre-line ${
                message.is_mine
                  ? 'ml-auto rounded-br-sm bg-brand-700 text-white'
                  : 'mr-auto rounded-bl-sm border border-stone-200 bg-white text-stone-800'
              }`}
            >
              <p className="break-words">{message.body}</p>
              <p
                className={`mt-1 text-[10px] ${
                  message.is_mine ? 'text-brand-100' : 'text-stone-400'
                }`}
              >
                {formatTime(message.created_at, language)}
              </p>
            </div>
          ))
        )}
      </div>

      <form className="flex items-center gap-2" onSubmit={handleSend}>
        {voiceSupported && (
          <Button
            type="button"
            variant={listening ? 'primary' : 'secondary'}
            className="shrink-0 px-3"
            onClick={toggleListening}
            aria-label={listening ? t('chat.listening') : t('chat.voice')}
            title={listening ? t('chat.listening') : t('chat.voice')}
          >
            {listening ? <VoiceIndicator className="size-4" /> : <Mic className="size-4" />}
          </Button>
        )}

        <Input
          className="min-w-0 flex-1"
          value={text}
          onChange={(event) => {
            setText(event.target.value)
            setInputType('text')
          }}
          placeholder={
            listening ? t('chat.listening') : t('listingChat.placeholder')
          }
          maxLength={MAX_MESSAGE_LENGTH}
          aria-label={t('listingChat.placeholder')}
          disabled={sending}
          autoComplete="off"
        />

        <Button
          type="submit"
          className="shrink-0"
          loading={sending}
          disabled={!text.trim()}
          aria-label={t('listingChat.send')}
        >
          <Send className="size-4" />
          <span className="hidden sm:inline">{t('listingChat.send')}</span>
        </Button>
      </form>
    </div>
  )
}

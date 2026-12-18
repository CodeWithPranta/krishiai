import { ArrowLeft, MessageCircle } from 'lucide-react'
import { useCallback, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import ListingChatThread from '../components/ListingChatThread'
import Seo from '../components/Seo'
import { Badge, Button, EmptyState, Spinner } from '../components/ui'
import { useApi } from '../hooks/useApi'
import { api } from '../lib/api'
import { formatTime, initials, listingTitle } from '../lib/format'

export default function ConversationsPage() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const [selectedId, setSelectedId] = useState(null)

  const { data, loading, error, reload } = useApi('conversations', async (signal) => {
    const { data: payload } = await api.get('/conversations', { signal })

    return payload.data ?? []
  })

  const conversations = data ?? []

  const handleThreadActivity = useCallback(() => {
    reload()
  }, [reload])

  return (
    <>
      <Seo title={t('listingChat.inboxTitle')} noIndex />

      <div className="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <h1 className="text-2xl font-extrabold text-stone-900">
          {t('listingChat.inboxTitle')}
        </h1>
        <p className="mt-1 text-sm text-stone-500">
          {t('listingChat.inboxSubtitle')}
        </p>

        <div className="mt-6 grid gap-4 md:grid-cols-[320px_1fr]">
          <div
            className={`surface-card min-w-0 divide-y divide-stone-100 overflow-hidden ${
              selectedId ? 'hidden md:block' : ''
            }`}
          >
            {loading ? (
              <Spinner className="py-10" />
            ) : error ? (
              <div className="p-6 text-center">
                <p className="text-sm text-stone-500">{error}</p>
                <Button variant="secondary" className="mt-3" onClick={reload}>
                  {t('common.retry')}
                </Button>
              </div>
            ) : conversations.length === 0 ? (
              <EmptyState
                icon={MessageCircle}
                title={t('listingChat.emptyTitle')}
                text={t('listingChat.emptyText')}
                action={
                  <Button as={Link} to="/marketplace">
                    {t('nav.marketplace')}
                  </Button>
                }
              />
            ) : (
              conversations.map((conversation) => {
                const party = conversation.other_party
                const preview = conversation.last_message?.body

                return (
                  <button
                    key={conversation.id}
                    type="button"
                    onClick={() => setSelectedId(conversation.id)}
                    className={`flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-stone-50 ${
                      selectedId === conversation.id ? 'bg-brand-50/70' : ''
                    }`}
                  >
                    {party?.avatar ? (
                      <img
                        src={party.avatar}
                        alt=""
                        className="size-10 shrink-0 rounded-full object-cover"
                      />
                    ) : (
                      <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                        {initials(party?.name)}
                      </span>
                    )}

                    <span className="min-w-0 flex-1">
                      <span className="flex items-center justify-between gap-2">
                        <span className="truncate text-sm font-semibold text-stone-900">
                          {party?.name}
                        </span>
                        <span className="shrink-0 text-[10px] text-stone-400">
                          {formatTime(conversation.last_message_at, language)}
                        </span>
                      </span>
                      <span className="block truncate text-xs font-medium text-brand-800">
                        {listingTitle(conversation.listing, language)}
                      </span>
                      <span className="mt-0.5 flex items-center justify-between gap-2">
                        <span className="truncate text-xs text-stone-500">
                          {preview}
                        </span>
                        {conversation.unread_count > 0 && (
                          <Badge tone="brand" className="shrink-0">
                            {conversation.unread_count}
                          </Badge>
                        )}
                      </span>
                    </span>
                  </button>
                )
              })
            )}
          </div>

          {selectedId ? (
            <div className="surface-card min-w-0 p-4 sm:p-5">
              <ListingChatThread
                key={selectedId}
                conversationId={selectedId}
                onActivity={handleThreadActivity}
                onBack={() => {
                  setSelectedId(null)
                  reload()
                }}
              />
            </div>
          ) : (
            <div className="hidden min-h-80 items-center justify-center rounded-2xl border border-dashed border-stone-300 bg-white/70 px-6 text-center text-sm text-stone-500 md:flex">
              {t('listingChat.selectConversation')}
            </div>
          )}
        </div>

        <div className="mt-6 md:hidden">
          <Button as={Link} to="/marketplace" variant="ghost" size="sm">
            <ArrowLeft className="size-4" />
            {t('nav.marketplace')}
          </Button>
        </div>
      </div>
    </>
  )
}

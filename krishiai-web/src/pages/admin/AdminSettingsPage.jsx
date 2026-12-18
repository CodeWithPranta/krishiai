import { Database, ImageUp, Save, Trash2 } from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import Seo from '../../components/Seo'
import {
  Badge,
  Button,
  Card,
  Field,
  Input,
  Modal,
  Spinner,
  Textarea,
  Toggle,
} from '../../components/ui'
import { useSettings } from '../../contexts/settings-context'
import { useToast } from '../../contexts/toast-context'
import { api, apiError } from '../../lib/api'

const GROUP_ORDER = ['branding', 'seo', 'aeo', 'social', 'general']

/** Upload field name → setting key. Mirrors the API's IMAGE_FIELDS map. */
const IMAGE_FIELDS = {
  logo_url: 'logo',
  logo_dark_url: 'logo_dark',
  favicon_url: 'favicon',
  og_image_url: 'og_image',
}

const humanize = (key) =>
  key
    .replace(/_/g, ' ')
    .replace(/\ben\b|\bbn\b/g, (match) => match.toUpperCase())
    .replace(/\b\w/g, (character) => character.toUpperCase())

const SETTING_LABELS = {
  facebook_url: 'admin.socialFacebookUrl',
  youtube_url: 'admin.socialYoutubeUrl',
}

const SETTING_PLACEHOLDERS = {
  facebook_url: 'https://facebook.com/your-page',
  youtube_url: 'https://youtube.com/@your-channel',
}

export default function AdminSettingsPage() {
  const { t } = useTranslation()
  const toast = useToast()
  const { refresh } = useSettings()

  const [settings, setSettings] = useState([])
  const [values, setValues] = useState({})
  const [files, setFiles] = useState({})
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)
  const [saving, setSaving] = useState(false)
  const [cleaning, setCleaning] = useState(false)
  const [pendingCleanup, setPendingCleanup] = useState(false)
  const fileInputs = useRef({})

  const applySettings = useCallback((list) => {
    setSettings(list)
    setValues(
      Object.fromEntries(
        list.map((setting) => [
          setting.key,
          setting.type === 'boolean'
            ? (['1', 1, true, 'true'].includes(setting.value) ? '1' : '0')
            : (setting.value ?? ''),
        ]),
      ),
    )
    setFiles({})
  }, [])

  useEffect(() => {
    const controller = new AbortController()

    api
      .get('/admin/settings', { signal: controller.signal })
      .then(({ data }) => applySettings(data.data ?? []))
      .catch((requestError) => {
        if (requestError.code !== 'ERR_CANCELED') {
          setError(apiError(requestError))
        }
      })
      .finally(() => {
        if (!controller.signal.aborted) {
          setLoading(false)
        }
      })

    return () => controller.abort()
  }, [applySettings])

  useEffect(
    () => () => {
      Object.values(files).forEach((file) => {
        if (file?.preview) {
          URL.revokeObjectURL(file.preview)
        }
      })
    },
    [files],
  )

  const setValue = (key, value) => {
    setValues((current) => ({ ...current, [key]: value }))
  }

  const pickFile = (setting, file) => {
    if (!file) {
      return
    }

    setFiles((current) => ({
      ...current,
      [setting.key]: { file, preview: URL.createObjectURL(file) },
    }))
  }

  const handleSave = async (event) => {
    event.preventDefault()
    setSaving(true)

    try {
      // Reject malformed JSON before sending anything to the API.
      settings
        .filter((setting) => setting.type === 'json')
        .forEach((setting) => {
          const raw = (values[setting.key] ?? '').trim()

          if (raw) {
            JSON.parse(raw)
          }
        })
    } catch {
      toast.error(t('admin.jsonHint'))
      setSaving(false)

      return
    }

    const payload = new FormData()

    settings.forEach((setting) => {
      payload.append(`settings[${setting.key}]`, values[setting.key] ?? '')
    })

    settings.forEach((setting) => {
      const upload = files[setting.key]

      if (upload && IMAGE_FIELDS[setting.key]) {
        payload.append(IMAGE_FIELDS[setting.key], upload.file)
      }
    })

    try {
      const { data } = await api.post('/admin/settings', payload)
      applySettings(data.data ?? [])
      await refresh()
      toast.success(t('common.saved'))
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setSaving(false)
    }
  }

  const handleCleanup = async () => {
    setCleaning(true)

    try {
      const { data } = await api.post('/admin/cleanup-storage')
      toast.success(
        t('admin.cleanupDone', {
          count: data.data.deleted_files,
          kb: Math.round(data.data.freed_bytes / 1024),
        }),
      )
      setPendingCleanup(false)
    } catch (requestError) {
      toast.error(apiError(requestError))
    } finally {
      setCleaning(false)
    }
  }

  if (loading) {
    return <Spinner className="py-16" />
  }

  if (error) {
    return <div className="surface-card p-6 text-sm text-red-700">{error}</div>
  }

  const grouped = GROUP_ORDER.map((group) => ({
    group,
    items: settings.filter((setting) => setting.group === group),
  })).filter(({ items }) => items.length > 0)

  return (
    <>
      <Seo title={t('admin.settingsTitle')} noIndex />

      <form onSubmit={handleSave}>
        <div className="flex flex-wrap items-end justify-between gap-3">
          <div>
            <h2 className="text-lg font-bold text-stone-900">
              {t('admin.settingsTitle')}
            </h2>
            <p className="mt-1 text-sm text-stone-500">{t('admin.settingsSubtitle')}</p>
          </div>

          <div className="flex gap-2">
            <Button
              type="button"
              variant="secondary"
              size="sm"
              loading={cleaning}
              onClick={() => setPendingCleanup(true)}
            >
              <Trash2 className="size-4" />
              {t('admin.cleanupStorage')}
            </Button>
            <Button type="submit" size="sm" loading={saving}>
              <Save className="size-4" />
              {t('admin.saveSettings')}
            </Button>
          </div>
        </div>

        <div className="mt-5 space-y-5">
          {grouped.map(({ group, items }) => (
            <Card key={group} className="p-5">
              <h3 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
                {t(`admin.group${group.charAt(0).toUpperCase()}${group.slice(1)}`)}
              </h3>

              <div className="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
                {items.map((setting) => {
                  const label = SETTING_LABELS[setting.key]
                    ? t(SETTING_LABELS[setting.key])
                    : humanize(setting.key)
                  const invalid =
                    setting.type === 'json' &&
                    (values[setting.key] ?? '').trim() !== '' &&
                    !isValidJson(values[setting.key])

                  if (setting.type === 'image') {
                    const upload = files[setting.key]

                    return (
                      <Field
                        key={setting.key}
                        label={label}
                        hint={t('admin.uploadHint')}
                      >
                        <div className="flex items-center gap-3 rounded-xl border border-stone-200 bg-stone-50 p-3">
                          <div className="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-stone-200 bg-white">
                            {(upload?.preview || setting.presented_value) ? (
                              <img
                                src={upload?.preview || setting.presented_value}
                                alt=""
                                className="size-full object-contain"
                              />
                            ) : (
                              <ImageUp className="size-5 text-stone-300" />
                            )}
                          </div>

                          <div className="min-w-0 flex-1">
                            <p className="truncate text-xs text-stone-700">
                              {upload ? upload.file.name : setting.value || '—'}
                            </p>
                            <input
                              ref={(element) => {
                                fileInputs.current[setting.key] = element
                              }}
                              type="file"
                              accept="image/*"
                              className="sr-only"
                              onChange={(event) =>
                                pickFile(setting, event.target.files?.[0])
                              }
                            />
                            <button
                              type="button"
                              onClick={() => fileInputs.current[setting.key]?.click()}
                              className="mt-1 text-xs font-semibold text-brand-700 hover:text-brand-900"
                            >
                              {t('admin.chooseImage')}
                            </button>
                          </div>
                        </div>
                      </Field>
                    )
                  }

                  if (setting.type === 'boolean') {
                    return (
                      <div
                        key={setting.key}
                        className="flex items-center justify-between rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-3"
                      >
                        <span className="text-sm font-medium text-stone-700">
                          {label}
                        </span>
                        <Toggle
                          checked={values[setting.key] === '1'}
                          onChange={(checked) =>
                            setValue(setting.key, checked ? '1' : '0')
                          }
                        />
                      </div>
                    )
                  }

                  if (setting.type === 'json' || setting.type === 'textarea') {
                    return (
                      <Field
                        key={setting.key}
                        className="lg:col-span-2"
                        label={label}
                        hint={
                          setting.type === 'json'
                            ? setting.key === 'aeo_faq_items'
                              ? t('admin.faqHint')
                              : t('admin.jsonHint')
                            : undefined
                        }
                        error={invalid ? t('admin.jsonHint') : undefined}
                      >
                        <Textarea
                          rows={setting.key === 'organization_schema_json' ? 10 : 4}
                          value={values[setting.key] ?? ''}
                          onChange={(event) => setValue(setting.key, event.target.value)}
                          invalid={invalid}
                          className="font-mono text-xs"
                        />
                      </Field>
                    )
                  }

                  return (
                    <Field key={setting.key} label={label}>
                      <Input
                        value={values[setting.key] ?? ''}
                        onChange={(event) => setValue(setting.key, event.target.value)}
                        placeholder={SETTING_PLACEHOLDERS[setting.key]}
                      />
                    </Field>
                  )
                })}
              </div>
            </Card>
          ))}

          {settings.length === 0 && (
            <div className="surface-card p-8 text-center text-sm text-stone-500">
              {t('common.noResults')}
            </div>
          )}
        </div>

        <div className="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-brand-200 bg-brand-50 p-4">
          <p className="flex items-center gap-2 text-xs text-brand-900">
            <Database className="size-4" />
            {t('admin.settingsSubtitle')}
          </p>
          <Badge tone="brand">{settings.length}</Badge>
        </div>
      </form>

      <Modal
        open={pendingCleanup}
        onClose={() => setPendingCleanup(false)}
        title={t('admin.cleanupStorage')}
        footer={
          <>
            <Button variant="secondary" onClick={() => setPendingCleanup(false)}>
              {t('common.cancel')}
            </Button>
            <Button variant="danger" loading={cleaning} onClick={handleCleanup}>
              {t('common.confirm')}
            </Button>
          </>
        }
      >
        <p className="text-sm leading-relaxed text-stone-600">
          {t('admin.cleanupConfirm')}
        </p>
      </Modal>
    </>
  )
}

function isValidJson(raw) {
  try {
    JSON.parse(raw)

    return true
  } catch {
    return false
  }
}

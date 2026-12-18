import {
  BadgeCheck,
  Camera,
  KeyRound,
  ShieldAlert,
  UserRound,
} from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import LocationPicker from '../components/LocationPicker'
import Seo from '../components/Seo'
import {
  Badge,
  Button,
  Card,
  Field,
  Input,
  Select,
} from '../components/ui'
import { useAuth } from '../contexts/auth-context'
import { useToast } from '../contexts/toast-context'
import { api, apiError } from '../lib/api'
import { initials, toEnglishDigits } from '../lib/format'
import { compressImage, MAX_UPLOAD_BYTES } from '../lib/images'

const OTP_LENGTH = 6

export default function ProfilePage() {
  const { t } = useTranslation()
  const { user, refreshUser } = useAuth()
  const toast = useToast()
  const fileInputRef = useRef(null)

  const [form, setForm] = useState({
    name: user?.name ?? '',
    email: user?.email ?? '',
    preferred_language: user?.preferred_language ?? 'bn',
  })
  const [location, setLocation] = useState({
    divisionId: user?.division_id ?? '',
    districtId: user?.district_id ?? '',
    upazilaId: user?.upazila_id ?? '',
    unionId: user?.union_id ?? '',
  })
  const [village, setVillage] = useState(user?.village ?? '')
  const [avatarFile, setAvatarFile] = useState(null)
  const [avatarPreview, setAvatarPreview] = useState(null)
  const [removeAvatar, setRemoveAvatar] = useState(false)
  const [errors, setErrors] = useState({})
  const [saving, setSaving] = useState(false)

  const [editingPhone, setEditingPhone] = useState(!user?.phone_verified)
  const [phoneStep, setPhoneStep] = useState(
    user?.pending_phone ? 'otp' : 'enter',
  )
  const [pendingPhone, setPendingPhone] = useState(user?.pending_phone ?? '')
  const [phoneInput, setPhoneInput] = useState(
    user?.pending_phone || user?.phone || '',
  )
  const [otp, setOtp] = useState('')
  const [devCode, setDevCode] = useState(null)
  const [resendAt, setResendAt] = useState(0)
  const [now, setNow] = useState(() => Date.now())
  const [phoneErrors, setPhoneErrors] = useState({})
  const [sendingPhone, setSendingPhone] = useState(false)
  const [verifyingPhone, setVerifyingPhone] = useState(false)

  useEffect(
    () => () => {
      if (avatarPreview) {
        URL.revokeObjectURL(avatarPreview)
      }
    },
    [avatarPreview],
  )

  useEffect(() => {
    if (phoneStep !== 'otp' || resendAt <= Date.now()) {
      return undefined
    }

    const timer = window.setInterval(() => {
      const current = Date.now()

      if (current >= resendAt) {
        window.clearInterval(timer)
      }

      setNow(current)
    }, 1000)

    return () => window.clearInterval(timer)
  }, [resendAt, phoneStep])

  const avatarSrc =
    avatarPreview || (!removeAvatar ? user?.avatar : null)

  const updateField = (key, value) => {
    setForm((current) => ({ ...current, [key]: value }))
    setErrors((current) => ({ ...current, [key]: undefined }))
  }

  const handleAvatarChange = async (event) => {
    const file = event.target.files?.[0]

    if (fileInputRef.current) {
      fileInputRef.current.value = ''
    }

    if (!file) {
      return
    }

    if (!file.type.startsWith('image/')) {
      toast.error(t('validation.images'))

      return
    }

    if (file.size > MAX_UPLOAD_BYTES) {
      toast.error(t('listingForm.tooLarge'))

      return
    }

    try {
      const compressed = await compressImage(file)
      setAvatarFile(compressed)
      setAvatarPreview(URL.createObjectURL(compressed))
    } catch {
      setAvatarFile(file)
      setAvatarPreview(URL.createObjectURL(file))
    }

    setRemoveAvatar(false)
    setErrors((current) => ({ ...current, avatar: undefined }))
  }

  const handleRemoveAvatar = () => {
    setAvatarFile(null)
    setAvatarPreview(null)
    setRemoveAvatar(true)
  }

  const handleProfileSubmit = async (event) => {
    event.preventDefault()
    setSaving(true)
    setErrors({})

    const payload = new FormData()
    payload.append('_method', 'PATCH')
    payload.append('name', form.name.trim())
    payload.append('email', form.email.trim())
    payload.append('preferred_language', form.preferred_language)
    payload.append('division_id', location.divisionId || '')
    payload.append('district_id', location.districtId || '')
    payload.append('upazila_id', location.upazilaId || '')
    payload.append('union_id', location.unionId || '')
    payload.append('village', village.trim())

    if (avatarFile) {
      payload.append('avatar', avatarFile)
    }

    if (removeAvatar) {
      payload.append('remove_avatar', '1')
    }

    try {
      await api.post('/user', payload)
      await refreshUser()
      setAvatarFile(null)
      setAvatarPreview(null)
      setRemoveAvatar(false)
      toast.success(t('profile.saved'))
    } catch (error) {
      const validation = error?.response?.data?.errors

      if (validation) {
        setErrors(validation)
        toast.error(t('validation.generic'))
      } else {
        toast.error(apiError(error))
      }
    } finally {
      setSaving(false)
    }
  }

  const applyPhoneSent = (result) => {
    setPendingPhone(result.phone)
    setPhoneInput(result.phone)
    setOtp('')
    setDevCode(result.debug_code ?? null)
    const current = Date.now()
    setNow(current)
    setResendAt(current + Number(result.retry_after ?? 0) * 1000)
    setPhoneStep('otp')
    refreshUser()
    toast.success(result.sent ? t('auth.otpSent') : t('auth.otpCooldown'))
  }

  const handlePhoneError = (error) => {
    const fieldErrors = error?.response?.data?.errors
    const next = {}

    if (fieldErrors?.phone?.[0]) {
      next.phone = fieldErrors.phone[0]
    }

    if (fieldErrors?.otp?.[0]) {
      next.otp = fieldErrors.otp[0]
    }

    if (Object.keys(next).length > 0) {
      setPhoneErrors(next)
    } else {
      toast.error(apiError(error))
    }
  }

  const handleSendPhone = async (event) => {
    event.preventDefault()
    const phone = phoneInput.trim()

    if (!phone) {
      return
    }

    setSendingPhone(true)
    setPhoneErrors({})

    try {
      const { data } = await api.post('/user/phone', { phone })
      applyPhoneSent(data.data)
    } catch (error) {
      handlePhoneError(error)
    } finally {
      setSendingPhone(false)
    }
  }

  const handleResendPhone = async () => {
    setSendingPhone(true)
    setPhoneErrors({})

    try {
      const { data } = await api.post('/user/phone', { phone: pendingPhone })
      const result = data.data
      setDevCode(result.debug_code ?? null)
      const current = Date.now()
      setNow(current)
      setResendAt(current + Number(result.retry_after ?? 0) * 1000)
      refreshUser()
      toast.success(result.sent ? t('auth.otpSent') : t('auth.otpCooldown'))
    } catch (error) {
      handlePhoneError(error)
    } finally {
      setSendingPhone(false)
    }
  }

  const handleVerifyPhone = async (event) => {
    event.preventDefault()
    setVerifyingPhone(true)
    setPhoneErrors({})

    try {
      await api.post('/user/phone/verify', { otp: otp.trim() })
      await refreshUser()
      toast.success(t('profile.phoneSuccess'))
      setEditingPhone(false)
      setPhoneStep('enter')
      setOtp('')
      setDevCode(null)
      setResendAt(0)
      setPendingPhone('')
    } catch (error) {
      handlePhoneError(error)
    } finally {
      setVerifyingPhone(false)
    }
  }

  const resetPhoneFlow = useCallback(
    async (closeEditor) => {
      try {
        await api.delete('/user/phone')
      } catch {
        // Ignore cancellation failures; the pending code expires on its own.
      }

      const previousPending = pendingPhone
      setPendingPhone('')
      setOtp('')
      setDevCode(null)
      setResendAt(0)
      setPhoneErrors({})
      setPhoneStep('enter')
      refreshUser()

      if (closeEditor) {
        setEditingPhone(false)
      } else {
        setPhoneInput(previousPending || user?.phone || '')
      }
    },
    [pendingPhone, refreshUser, user?.phone],
  )

  const resendSeconds = Math.max(0, Math.ceil((resendAt - now) / 1000))

  return (
    <>
      <Seo title={t('profile.title')} noIndex />

      <div className="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <div className="flex items-center gap-3">
          <span className="flex size-11 items-center justify-center rounded-2xl bg-brand-700 text-white">
            <UserRound className="size-5" />
          </span>
          <div>
            <h1 className="text-2xl font-extrabold text-stone-900">
              {t('profile.title')}
            </h1>
            <p className="mt-0.5 text-sm text-stone-500">
              {t('profile.subtitle')}
            </p>
          </div>
        </div>

        {user?.provider && !user?.phone_verified && (
          <div className="mt-5 flex items-start gap-2.5 rounded-xl border border-harvest-400/70 bg-harvest-100 px-4 py-3 text-harvest-600">
            <ShieldAlert className="mt-0.5 size-4 shrink-0" />
            <div>
              <p className="text-sm font-semibold">
                {t('profile.phoneVerifyTitle')}
              </p>
              <p className="mt-0.5 text-xs leading-relaxed">
                {t('profile.phoneVerifyBanner', {
                  provider: user.provider === 'google' ? 'Google' : 'Facebook',
                })}
              </p>
            </div>
          </div>
        )}

        <form onSubmit={handleProfileSubmit} className="mt-5 space-y-5">
          <Card className="p-5">
            <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
              {t('profile.personal')}
            </h2>

            <div className="mt-4 flex flex-wrap items-center gap-4">
              {avatarSrc ? (
                <img
                  src={avatarSrc}
                  alt=""
                  className="size-20 shrink-0 rounded-full border border-stone-200 object-cover"
                />
              ) : (
                <span className="flex size-20 shrink-0 items-center justify-center rounded-full bg-brand-100 text-2xl font-bold text-brand-800">
                  {initials(form.name || user?.name)}
                </span>
              )}

              <div>
                <div className="flex flex-wrap gap-2">
                  <Button
                    type="button"
                    variant="secondary"
                    size="sm"
                    onClick={() => fileInputRef.current?.click()}
                  >
                    <Camera className="size-4" />
                    {t('profile.chooseAvatar')}
                  </Button>
                  {avatarSrc && (
                    <Button
                      type="button"
                      variant="ghost"
                      size="sm"
                      onClick={handleRemoveAvatar}
                    >
                      {t('profile.removeAvatar')}
                    </Button>
                  )}
                </div>
                <p className="mt-1.5 text-xs text-stone-500">
                  {t('profile.avatarHint')}
                </p>
                <input
                  ref={fileInputRef}
                  type="file"
                  accept="image/*"
                  className="sr-only"
                  onChange={handleAvatarChange}
                />
              </div>
            </div>
            {errors.avatar?.[0] && (
              <p className="mt-2 text-xs font-medium text-red-600">
                {errors.avatar[0]}
              </p>
            )}

            <div className="mt-5 grid grid-cols-1 gap-4">
              <Field
                label={t('auth.name')}
                htmlFor="profile-name"
                error={errors.name?.[0]}
                required
              >
                <Input
                  id="profile-name"
                  value={form.name}
                  onChange={(event) => updateField('name', event.target.value)}
                  invalid={Boolean(errors.name)}
                  maxLength={100}
                  autoComplete="name"
                  required
                />
              </Field>

              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Field
                  label={t('profile.email')}
                  htmlFor="profile-email"
                  error={errors.email?.[0]}
                  hint={t('profile.emailHint')}
                >
                  <Input
                    id="profile-email"
                    type="email"
                    value={form.email}
                    onChange={(event) => updateField('email', event.target.value)}
                    invalid={Boolean(errors.email)}
                    maxLength={255}
                    autoComplete="email"
                  />
                </Field>

                <Field
                  label={t('profile.preferredLanguage')}
                  htmlFor="profile-language"
                  error={errors.preferred_language?.[0]}
                >
                  <Select
                    id="profile-language"
                    value={form.preferred_language}
                    onChange={(event) =>
                      updateField('preferred_language', event.target.value)
                    }
                  >
                    <option value="bn">{t('profile.languageBn')}</option>
                    <option value="en">{t('profile.languageEn')}</option>
                  </Select>
                </Field>
              </div>
            </div>
          </Card>

          <Card className="p-5">
            <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
              {t('profile.location')}
            </h2>
            <p className="mt-1 text-xs text-stone-500">
              {t('listingForm.locationHint')}
            </p>

            <div className="mt-4">
              <LocationPicker value={location} onChange={setLocation} idPrefix="profile" />
              {(errors.division_id ||
                errors.district_id ||
                errors.upazila_id ||
                errors.union_id ||
                errors.village) && (
                <p className="mt-2 text-xs font-medium text-red-600">
                  {errors.division_id?.[0] ||
                    errors.district_id?.[0] ||
                    errors.upazila_id?.[0] ||
                    errors.union_id?.[0] ||
                    errors.village?.[0]}
                </p>
              )}
            </div>

            <div className="mt-4">
              <Field
                label={t('listingForm.village')}
                htmlFor="profile-village"
                error={errors.village?.[0]}
              >
                <Input
                  id="profile-village"
                  value={village}
                  onChange={(event) => {
                    setVillage(event.target.value)
                    setErrors((current) => ({ ...current, village: undefined }))
                  }}
                  invalid={Boolean(errors.village)}
                  maxLength={100}
                />
              </Field>
            </div>
          </Card>

          <div className="flex justify-end">
            <Button type="submit" size="lg" loading={saving}>
              {saving ? t('common.saving') : t('profile.save')}
            </Button>
          </div>
        </form>

        <Card className="mt-6 p-5">
          <div className="flex items-center gap-2">
            <KeyRound className="size-4 text-brand-700" />
            <h2 className="text-sm font-bold tracking-wide text-stone-900 uppercase">
              {t('profile.phoneTitle')}
            </h2>
          </div>
          <p className="mt-1 text-xs text-stone-500">
            {t('profile.phoneSubtitle')}
          </p>

          {user?.phone_verified && !editingPhone ? (
            <div className="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-3">
              <div>
                <p className="text-sm font-semibold text-stone-900" dir="ltr">
                  {user.phone}
                </p>
                <Badge tone="brand" className="mt-1">
                  <BadgeCheck className="size-3.5" />
                  {t('profile.phoneVerified')}
                </Badge>
              </div>
              <Button
                type="button"
                variant="secondary"
                size="sm"
                onClick={() => {
                  setEditingPhone(true)
                  setPhoneStep('enter')
                  setPhoneInput('')
                  setPhoneErrors({})
                }}
              >
                {t('profile.phoneChange')}
              </Button>
            </div>
          ) : phoneStep === 'otp' ? (
            <form className="mt-4 space-y-3" onSubmit={handleVerifyPhone}>
              <p className="text-xs leading-relaxed text-stone-500">
                {t('auth.otpSubtitle', { phone: pendingPhone })}
              </p>

              <Field
                label={t('auth.otpLabel')}
                htmlFor="profile-otp"
                error={phoneErrors.otp || phoneErrors.phone}
                required
              >
                <Input
                  id="profile-otp"
                  inputMode="numeric"
                  autoComplete="one-time-code"
                  maxLength={OTP_LENGTH}
                  placeholder={t('auth.otpPlaceholder')}
                  value={otp}
                  onChange={(event) => {
                    setOtp(toEnglishDigits(event.target.value).replace(/\D/g, '').slice(0, OTP_LENGTH))
                    setPhoneErrors((current) => ({
                      ...current,
                      otp: undefined,
                      phone: undefined,
                    }))
                  }}
                  invalid={Boolean(phoneErrors.otp || phoneErrors.phone)}
                  dir="ltr"
                  required
                  className="text-center text-lg font-bold tracking-[0.4em]"
                />
              </Field>

              {devCode && (
                <div className="rounded-xl border border-dashed border-harvest-400 bg-harvest-100 px-3.5 py-3 text-center">
                  <p className="text-xs font-semibold text-harvest-600">
                    {t('auth.devCode', { code: devCode })}
                  </p>
                  <p className="mt-1 text-[11px] leading-relaxed text-stone-600">
                    {t('auth.devCodeHint')}
                  </p>
                </div>
              )}

              <Button
                type="submit"
                size="lg"
                className="w-full"
                loading={verifyingPhone}
                disabled={otp.length !== OTP_LENGTH}
              >
                {t('profile.phoneVerify')}
              </Button>

              <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
                <Button
                  type="button"
                  variant="secondary"
                  loading={sendingPhone}
                  disabled={resendSeconds > 0}
                  onClick={handleResendPhone}
                >
                  {resendSeconds > 0
                    ? t('auth.resendIn', { seconds: resendSeconds })
                    : t('auth.resendCode')}
                </Button>

                <Button
                  type="button"
                  variant="ghost"
                  onClick={() => resetPhoneFlow(Boolean(user?.phone_verified))}
                >
                  {t('auth.changePhone')}
                </Button>
              </div>
            </form>
          ) : (
            <form className="mt-4 space-y-3" onSubmit={handleSendPhone}>
              <Field
                label={t('auth.phone')}
                htmlFor="profile-phone"
                hint={t('profile.phoneChangeHint')}
                error={phoneErrors.phone}
                required
              >
                <Input
                  id="profile-phone"
                  type="tel"
                  inputMode="tel"
                  autoComplete="tel"
                  maxLength={17}
                  placeholder={t('auth.phonePlaceholder')}
                  value={phoneInput}
                  onChange={(event) => {
                    setPhoneInput(toEnglishDigits(event.target.value))
                    setPhoneErrors((current) => ({ ...current, phone: undefined }))
                  }}
                  invalid={Boolean(phoneErrors.phone)}
                  dir="ltr"
                  required
                />
              </Field>

              <div className="flex flex-wrap gap-2">
                <Button type="submit" loading={sendingPhone}>
                  {t('profile.phoneSendCode')}
                </Button>
                {user?.phone_verified && (
                  <Button
                    type="button"
                    variant="secondary"
                    onClick={() => resetPhoneFlow(true)}
                  >
                    {t('common.cancel')}
                  </Button>
                )}
              </div>
            </form>
          )}
        </Card>
      </div>
    </>
  )
}

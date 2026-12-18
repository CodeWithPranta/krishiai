import { ArrowLeft, KeyRound, Leaf, Sprout } from 'lucide-react'
import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { Link, Navigate, useLocation, useNavigate } from 'react-router-dom'
import Seo from '../components/Seo'
import { Button, Card, Field, Input } from '../components/ui'
import { useAuth } from '../contexts/auth-context'
import { useToast } from '../contexts/toast-context'
import { api, apiError, oauthUrl } from '../lib/api'
import { toEnglishDigits } from '../lib/format'

const OTP_LENGTH = 6

export default function LoginPage() {
  const { t } = useTranslation()
  const { isAuthenticated, applyToken } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()

  const [mode, setMode] = useState('login')
  const [step, setStep] = useState('form')
  const [form, setForm] = useState({ name: '', phone: '', password: '' })
  const [agreed, setAgreed] = useState(false)
  const [otp, setOtp] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [submitting, setSubmitting] = useState(false)
  const [verifying, setVerifying] = useState(false)
  const [resending, setResending] = useState(false)
  const [pendingPhone, setPendingPhone] = useState('')
  const [devCode, setDevCode] = useState(null)
  const [resendAt, setResendAt] = useState(0)
  const [now, setNow] = useState(() => Date.now())

  const destination = location.state?.from || '/'

  useEffect(() => {
    if ((step !== 'otp' && step !== 'reset') || resendAt <= Date.now()) {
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
  }, [resendAt, step])

  const updateField = (key, value) => {
    setForm((current) => ({ ...current, [key]: value }))
    setFieldErrors((current) => ({ ...current, [key]: undefined }))
  }

  const handleApiError = (error, allowedFields) => {
    const errors = error?.response?.data?.errors

    if (errors) {
      const next = {}

      for (const key of allowedFields) {
        if (errors[key]?.[0]) {
          next[key] = errors[key][0]
        }
      }

      if (Object.keys(next).length > 0) {
        setFieldErrors(next)
      }

      const unmatched = Object.entries(errors).filter(
        ([key]) => !allowedFields.includes(key),
      )

      if (unmatched.length > 0) {
        toast.error(unmatched.flatMap(([, messages]) => messages).join(' '))
      }

      return
    }

    toast.error(apiError(error))
  }

  const applyOtpFeedback = (result) => {
    if (result.debug_code) {
      setDevCode(result.debug_code)
    } else if (result.sent) {
      setDevCode(null)
    }
  }

  const enterOtpStep = (result) => {
    const retryAfter = Number(result.retry_after ?? 0)
    const current = Date.now()

    setPendingPhone(result.phone || form.phone)
    setOtp('')
    setFieldErrors({})
    applyOtpFeedback(result)
    setNow(current)
    setResendAt(current + retryAfter * 1000)
    setStep('otp')
  }

  const handleSubmit = async (event) => {
    event.preventDefault()

    if (mode === 'register' && !agreed) {
      toast.error(t('auth.agreeRequired'))

      return
    }

    setSubmitting(true)
    setFieldErrors({})

    try {
      const { data } = await api.post(
        mode === 'register' ? '/auth/register' : '/auth/login',
        {
          ...(mode === 'register' ? { name: form.name.trim() } : {}),
          phone: form.phone.trim(),
          password: form.password,
        },
      )
      const result = data.data

      if (result.token) {
        await applyToken(result.token)
        toast.success(t('auth.loggedIn'))
        navigate(destination, { replace: true })

        return
      }

      enterOtpStep(result)
      toast.success(result.sent ? t('auth.otpSent') : t('auth.otpCooldown'))
    } catch (error) {
      handleApiError(
        error,
        mode === 'register' ? ['name', 'phone', 'password'] : ['phone', 'password'],
      )
    } finally {
      setSubmitting(false)
    }
  }

  const handleVerify = async (event) => {
    event.preventDefault()
    setVerifying(true)
    setFieldErrors({})

    try {
      const { data } = await api.post('/auth/otp/verify', {
        phone: pendingPhone,
        otp: otp.trim(),
      })

      await applyToken(data.data.token)
      toast.success(t('auth.loggedIn'))
      navigate(destination, { replace: true })
    } catch (error) {
      handleApiError(error, ['otp'])
    } finally {
      setVerifying(false)
    }
  }

  const handleForgotSubmit = async (event) => {
    event.preventDefault()
    setSubmitting(true)
    setFieldErrors({})

    try {
      const { data } = await api.post('/auth/password/forgot', {
        phone: form.phone.trim(),
      })
      const result = data.data
      const retryAfter = Number(result.retry_after ?? 0)
      const current = Date.now()

      setPendingPhone(result.phone || form.phone.trim())
      setOtp('')
      setForm((currentForm) => ({ ...currentForm, password: '' }))
      setDevCode(result.debug_code ?? null)
      setNow(current)
      setResendAt(current + retryAfter * 1000)
      setStep('reset')
      toast.success(result.sent ? t('auth.otpSent') : t('auth.otpCooldown'))
    } catch (error) {
      handleApiError(error, ['phone'])
    } finally {
      setSubmitting(false)
    }
  }

  const handleResetSubmit = async (event) => {
    event.preventDefault()
    setVerifying(true)
    setFieldErrors({})

    try {
      await api.post('/auth/password/reset', {
        phone: pendingPhone,
        otp: otp.trim(),
        password: form.password,
      })

      setMode('login')
      setStep('form')
      setOtp('')
      setDevCode(null)
      setResendAt(0)
      setFieldErrors({})
      setForm({ name: '', phone: pendingPhone, password: '' })
      toast.success(t('auth.resetSuccess'))
    } catch (error) {
      handleApiError(error, ['otp', 'password'])
    } finally {
      setVerifying(false)
    }
  }

  const handleResend = async () => {
    setResending(true)
    setFieldErrors({})

    try {
      if (step === 'reset') {
        const { data } = await api.post('/auth/password/forgot', {
          phone: pendingPhone,
        })
        const result = data.data

        applyOtpFeedback(result)

        const current = Date.now()
        setNow(current)
        setResendAt(current + Number(result.retry_after ?? 0) * 1000)
        toast.success(result.sent ? t('auth.otpSent') : t('auth.otpCooldown'))

        return
      }

      const { data } = await api.post('/auth/otp/send', { phone: pendingPhone })
      const result = data.data

      if (result.already_verified) {
        setMode('login')
        setStep('form')
        setDevCode(null)
        toast.success(t('auth.phoneVerified'))

        return
      }

      applyOtpFeedback(result)

      const current = Date.now()
      setNow(current)
      setResendAt(current + Number(result.retry_after ?? 0) * 1000)
      toast.success(result.sent ? t('auth.otpSent') : t('auth.otpCooldown'))
    } catch (error) {
      handleApiError(error, ['phone'])
    } finally {
      setResending(false)
    }
  }

  const resetOtpStep = () => {
    setStep('form')
    setOtp('')
    setDevCode(null)
    setResendAt(0)
    setFieldErrors({})
  }

  if (isAuthenticated) {
    return <Navigate to={destination} replace />
  }

  const resendSeconds = Math.max(0, Math.ceil((resendAt - now) / 1000))
  const isOtpStep = step === 'otp'
  const isForgotStep = step === 'forgot'
  const isResetStep = step === 'reset'
  const heading = isOtpStep
    ? t('auth.otpTitle')
    : isForgotStep
      ? t('auth.forgotTitle')
      : isResetStep
        ? t('auth.resetTitle')
        : t('auth.loginTitle')
  const subheading = isOtpStep
    ? t('auth.otpSubtitle', { phone: pendingPhone })
    : isForgotStep
      ? t('auth.forgotSubtitle')
      : isResetStep
        ? t('auth.resetSubtitle', { phone: pendingPhone })
        : t('auth.loginSubtitle')

  return (
    <>
      <Seo title={t('auth.loginTitle')} noIndex />

      <div className="mx-auto flex max-w-md flex-col justify-center px-4 py-14 sm:py-20">
        <Card className="p-6 sm:p-8">
          <div className="text-center">
            <span className="mx-auto flex size-12 items-center justify-center rounded-2xl bg-brand-700 text-white">
              {isOtpStep || isForgotStep || isResetStep ? (
                <KeyRound className="size-6" />
              ) : (
                <Leaf className="size-6" />
              )}
            </span>
            <h1 className="mt-4 text-xl font-extrabold text-stone-900">
              {heading}
            </h1>
            <p className="mt-1.5 text-sm leading-relaxed text-stone-500">
              {subheading}
            </p>
          </div>

          {isOtpStep ? (
            <form className="mt-6 space-y-4" onSubmit={handleVerify}>
              <Field label={t('auth.otpLabel')} htmlFor="auth-otp" error={fieldErrors.otp} required>
                <Input
                  id="auth-otp"
                  name="otp"
                  inputMode="numeric"
                  autoComplete="one-time-code"
                  maxLength={OTP_LENGTH}
                  placeholder={t('auth.otpPlaceholder')}
                  value={otp}
                  onChange={(event) => {
                    setOtp(toEnglishDigits(event.target.value).replace(/\D/g, '').slice(0, OTP_LENGTH))
                    setFieldErrors((current) => ({ ...current, otp: undefined }))
                  }}
                  invalid={Boolean(fieldErrors.otp)}
                  autoFocus
                  required
                  dir="ltr"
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
                loading={verifying}
                disabled={otp.length !== OTP_LENGTH}
              >
                {t('auth.verify')}
              </Button>

              <Button
                type="button"
                variant="secondary"
                className="w-full"
                loading={resending}
                disabled={resendSeconds > 0}
                onClick={handleResend}
              >
                {resendSeconds > 0
                  ? t('auth.resendIn', { seconds: resendSeconds })
                  : t('auth.resendCode')}
              </Button>

              <button
                type="button"
                onClick={resetOtpStep}
                className="mx-auto flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:underline"
              >
                <ArrowLeft className="size-3.5" />
                {t('auth.changePhone')}
              </button>
            </form>
          ) : isForgotStep ? (
            <form className="mt-6 space-y-4" onSubmit={handleForgotSubmit}>
              <Field
                label={t('auth.phone')}
                htmlFor="auth-forgot-phone"
                error={fieldErrors.phone}
                required
              >
                <Input
                  id="auth-forgot-phone"
                  name="phone"
                  type="tel"
                  inputMode="tel"
                  autoComplete="tel"
                  maxLength={17}
                  placeholder={t('auth.phonePlaceholder')}
                  value={form.phone}
                  onChange={(event) =>
                    updateField('phone', toEnglishDigits(event.target.value))
                  }
                  invalid={Boolean(fieldErrors.phone)}
                  dir="ltr"
                  autoFocus
                  required
                />
              </Field>

              <Button type="submit" size="lg" className="w-full" loading={submitting}>
                {t('auth.sendResetCode')}
              </Button>

              <button
                type="button"
                onClick={resetOtpStep}
                className="mx-auto flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:underline"
              >
                <ArrowLeft className="size-3.5" />
                {t('auth.backToLogin')}
              </button>
            </form>
          ) : isResetStep ? (
            <form className="mt-6 space-y-4" onSubmit={handleResetSubmit}>
              <Field
                label={t('auth.otpLabel')}
                htmlFor="auth-reset-otp"
                error={fieldErrors.otp}
                required
              >
                <Input
                  id="auth-reset-otp"
                  name="otp"
                  inputMode="numeric"
                  autoComplete="one-time-code"
                  maxLength={OTP_LENGTH}
                  placeholder={t('auth.otpPlaceholder')}
                  value={otp}
                  onChange={(event) => {
                    setOtp(toEnglishDigits(event.target.value).replace(/\D/g, '').slice(0, OTP_LENGTH))
                    setFieldErrors((current) => ({ ...current, otp: undefined }))
                  }}
                  invalid={Boolean(fieldErrors.otp)}
                  autoFocus
                  required
                  dir="ltr"
                  className="text-center text-lg font-bold tracking-[0.4em]"
                />
              </Field>

              <Field
                label={t('auth.newPassword')}
                htmlFor="auth-reset-password"
                error={fieldErrors.password}
                hint={t('auth.passwordHint')}
                required
              >
                <Input
                  id="auth-reset-password"
                  name="password"
                  type="password"
                  autoComplete="new-password"
                  placeholder={t('auth.newPasswordPlaceholder')}
                  value={form.password}
                  onChange={(event) => updateField('password', event.target.value)}
                  invalid={Boolean(fieldErrors.password)}
                  minLength={8}
                  required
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
                loading={verifying}
                disabled={otp.length !== OTP_LENGTH || !form.password}
              >
                {t('auth.resetAction')}
              </Button>

              <Button
                type="button"
                variant="secondary"
                className="w-full"
                loading={resending}
                disabled={resendSeconds > 0}
                onClick={handleResend}
              >
                {resendSeconds > 0
                  ? t('auth.resendIn', { seconds: resendSeconds })
                  : t('auth.resendCode')}
              </Button>

              <button
                type="button"
                onClick={resetOtpStep}
                className="mx-auto flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:underline"
              >
                <ArrowLeft className="size-3.5" />
                {t('auth.backToLogin')}
              </button>
            </form>
          ) : (
            <>
              <div className="mt-6 grid grid-cols-2 gap-1 rounded-xl bg-stone-100 p-1">
                {['login', 'register'].map((tab) => (
                  <button
                    key={tab}
                    type="button"
                    aria-pressed={mode === tab}
                    onClick={() => {
                      setMode(tab)
                      setAgreed(false)
                      setFieldErrors({})
                    }}
                    className={`rounded-lg px-3 py-2 text-sm font-semibold transition ${
                      mode === tab
                        ? 'bg-white text-brand-800 shadow-sm'
                        : 'text-stone-500 hover:text-stone-800'
                    }`}
                  >
                    {tab === 'login' ? t('auth.signIn') : t('auth.registerTab')}
                  </button>
                ))}
              </div>

              <form className="mt-4 space-y-3.5" onSubmit={handleSubmit}>
                {mode === 'register' && (
                  <Field
                    label={t('auth.name')}
                    htmlFor="auth-name"
                    error={fieldErrors.name}
                    required
                  >
                    <Input
                      id="auth-name"
                      name="name"
                      autoComplete="name"
                      maxLength={100}
                      placeholder={t('auth.namePlaceholder')}
                      value={form.name}
                      onChange={(event) => updateField('name', event.target.value)}
                      invalid={Boolean(fieldErrors.name)}
                      required
                    />
                  </Field>
                )}

                <Field
                  label={t('auth.phone')}
                  htmlFor="auth-phone"
                  error={fieldErrors.phone}
                  hint={mode === 'register' ? t('auth.phoneHint') : undefined}
                  required
                >
                  <Input
                    id="auth-phone"
                    name="phone"
                    type="tel"
                    inputMode="tel"
                    autoComplete="tel"
                    maxLength={17}
                    placeholder={t('auth.phonePlaceholder')}
                    value={form.phone}
                    onChange={(event) =>
                      updateField('phone', toEnglishDigits(event.target.value))
                    }
                    invalid={Boolean(fieldErrors.phone)}
                    dir="ltr"
                    required
                  />
                </Field>

                <Field
                  label={t('auth.password')}
                  htmlFor="auth-password"
                  error={fieldErrors.password}
                  hint={mode === 'register' ? t('auth.passwordHint') : undefined}
                  required
                >
                  <Input
                    id="auth-password"
                    name="password"
                    type="password"
                    autoComplete={mode === 'register' ? 'new-password' : 'current-password'}
                    placeholder={t('auth.passwordPlaceholder')}
                    value={form.password}
                    onChange={(event) => updateField('password', event.target.value)}
                    invalid={Boolean(fieldErrors.password)}
                    minLength={mode === 'register' ? 8 : undefined}
                    required
                  />
                </Field>

                {mode === 'register' && (
                  <div className="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-3">
                    <div className="flex items-start gap-2.5">
                      <input
                        id="auth-agree"
                        type="checkbox"
                        checked={agreed}
                        onChange={(event) => setAgreed(event.target.checked)}
                        required={mode === 'register'}
                        className="mt-0.5 size-4 shrink-0 rounded border-stone-300 accent-brand-700"
                      />
                      <label
                        htmlFor="auth-agree"
                        className="text-xs leading-relaxed text-stone-600"
                      >
                        {t('auth.agreePrefix')}{' '}
                        <Link
                          to="/terms-and-conditions"
                          target="_blank"
                          rel="noreferrer"
                          className="font-semibold text-brand-700 hover:underline"
                        >
                          {t('auth.agreeTerms')}
                        </Link>{' '}
                        {t('auth.agreeJoin')}{' '}
                        <Link
                          to="/privacy-policy"
                          target="_blank"
                          rel="noreferrer"
                          className="font-semibold text-brand-700 hover:underline"
                        >
                          {t('auth.agreePrivacy')}
                        </Link>{' '}
                        {t('auth.agreeSuffix')}
                      </label>
                    </div>
                  </div>
                )}

                {mode === 'login' && (
                  <div className="flex justify-end">
                    <button
                      type="button"
                      onClick={() => {
                        setStep('forgot')
                        setFieldErrors({})
                        setOtp('')
                        setDevCode(null)
                      }}
                      className="text-xs font-semibold text-brand-700 hover:underline"
                    >
                      {t('auth.forgotPassword')}
                    </button>
                  </div>
                )}

                <Button type="submit" size="lg" className="w-full" loading={submitting}>
                  {mode === 'register' ? t('auth.createAccount') : t('auth.loginAction')}
                </Button>
              </form>

              <div className="mt-5 flex items-center gap-3 py-1">
                <span className="h-px flex-1 bg-stone-200" />
                <span className="text-xs font-medium text-stone-400">{t('auth.or')}</span>
                <span className="h-px flex-1 bg-stone-200" />
              </div>

              <div className="mt-3 space-y-2.5">
                <Button
                  as="a"
                  href={oauthUrl('google')}
                  variant="secondary"
                  size="lg"
                  className="w-full"
                >
                  <GoogleIcon />
                  {t('auth.google')}
                </Button>

                <Button
                  as="a"
                  href={oauthUrl('facebook')}
                  variant="secondary"
                  size="lg"
                  className="w-full border-[#1877F2]/30 text-[#1877F2]"
                >
                  <FacebookIcon />
                  {t('auth.facebook')}
                </Button>
              </div>
            </>
          )}

          <div className="mt-6 flex items-start gap-2 rounded-xl bg-brand-50 px-3.5 py-3 text-[11px] leading-relaxed text-brand-900">
            <Sprout className="mt-0.5 size-4 shrink-0" />
            {t('footer.about')}
          </div>
        </Card>
      </div>
    </>
  )
}

function FacebookIcon() {
  return (
    <svg viewBox="0 0 24 24" className="size-5 fill-current" aria-hidden="true">
      <path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047v-2.66c0-3.026 1.792-4.697 4.533-4.697 1.313 0 2.686.236 2.686.236v2.971H15.83c-1.491 0-1.956.93-1.956 1.886v2.264h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z" />
    </svg>
  )
}

function GoogleIcon() {
  return (
    <svg viewBox="0 0 24 24" className="size-5" aria-hidden="true">
      <path
        fill="#4285F4"
        d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47a5.54 5.54 0 0 1-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82z"
      />
      <path
        fill="#34A853"
        d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09A11.99 11.99 0 0 0 12 24z"
      />
      <path
        fill="#FBBC05"
        d="M5.27 14.29a7.2 7.2 0 0 1 0-4.58V6.62H1.29a12 12 0 0 0 0 10.76l3.98-3.09z"
      />
      <path
        fill="#EA4335"
        d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.69 1.29 6.62l3.98 3.09C6.22 6.86 8.87 4.75 12 4.75z"
      />
    </svg>
  )
}

import { ChevronLeft, ChevronRight, Loader2, X } from 'lucide-react'

const VARIANTS = {
  primary:
    'bg-brand-700 text-white shadow-sm hover:bg-brand-800 active:bg-brand-900 disabled:bg-brand-300',
  secondary:
    'border border-stone-300 bg-white text-stone-800 shadow-sm hover:bg-stone-50 active:bg-stone-100',
  ghost: 'text-stone-700 hover:bg-stone-100 active:bg-stone-200',
  danger:
    'bg-red-600 text-white shadow-sm hover:bg-red-700 active:bg-red-800 disabled:bg-red-300',
  harvest:
    'bg-harvest-500 text-stone-900 shadow-sm hover:bg-harvest-400 active:bg-harvest-600',
}

const SIZES = {
  sm: 'px-3 py-1.5 text-sm gap-1.5',
  md: 'px-4 py-2.5 text-sm gap-2',
  lg: 'px-6 py-3 text-base gap-2',
}

export function Button({
  as: Component = 'button',
  variant = 'primary',
  size = 'md',
  loading = false,
  className = '',
  children,
  ...props
}) {
  return (
    <Component
      className={`inline-flex items-center justify-center rounded-xl font-semibold transition disabled:cursor-not-allowed disabled:opacity-70 ${VARIANTS[variant]} ${SIZES[size]} ${className}`}
      {...(Component === 'button' ? { type: props.type ?? 'button' } : {})}
      {...props}
      {...(Component === 'button' && loading ? { disabled: true } : {})}
    >
      {loading && <Loader2 className="size-4 animate-spin" />}
      {children}
    </Component>
  )
}

export function Field({
  label,
  hint,
  error,
  htmlFor,
  required,
  className = '',
  children,
}) {
  return (
    <div className={className}>
      {label && (
        <label className="field-label" htmlFor={htmlFor}>
          {label}
          {required && <span className="ml-0.5 text-red-600">*</span>}
        </label>
      )}
      {children}
      {hint && !error && (
        <p className="mt-1 text-xs text-stone-500">{hint}</p>
      )}
      {error && <p className="mt-1 text-xs font-medium text-red-600">{error}</p>}
    </div>
  )
}

const controlBase =
  'w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 shadow-sm transition placeholder:text-stone-400 focus:border-brand-500 focus:outline-none focus:ring-4 focus:ring-brand-500/15 disabled:bg-stone-100'

export function Input({ className = '', invalid = false, ...props }) {
  return (
    <input
      className={`${controlBase} ${invalid ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : ''} ${className}`}
      {...props}
    />
  )
}

export function Textarea({ className = '', invalid = false, rows = 4, ...props }) {
  return (
    <textarea
      rows={rows}
      className={`${controlBase} resize-y ${invalid ? 'border-red-400 focus:border-red-500 focus:ring-red-500/15' : ''} ${className}`}
      {...props}
    />
  )
}

export function Select({ className = '', invalid = false, children, ...props }) {
  return (
    <select
      className={`${controlBase} appearance-none bg-[url('data:image/svg+xml;charset=utf-8,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2020%2020%22%20fill%3D%22%2378716c%22%3E%3Cpath%20fill-rule%3D%22evenodd%22%20d%3D%22M5.23%207.21a.75.75%200%20011.06.02L10%2011.168l3.71-3.938a.75.75%200%20111.08%201.04l-4.25%204.5a.75.75%200%2001-1.08%200l-4.25-4.5a.75.75%200%2001.02-1.06z%22%20clip-rule%3D%22evenodd%22%2F%3E%3C%2Fsvg%3E')] bg-[length:18px_18px] bg-[right_0.75rem_center] bg-no-repeat pr-10 ${invalid ? 'border-red-400' : ''} ${className}`}
      {...props}
    >
      {children}
    </select>
  )
}

export function Toggle({ checked, onChange, label, disabled = false }) {
  return (
    <label className="flex cursor-pointer items-center gap-3 text-sm font-medium text-stone-700">
      <button
        type="button"
        role="switch"
        aria-checked={checked}
        disabled={disabled}
        onClick={() => onChange(!checked)}
        className={`relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition ${
          checked ? 'bg-brand-600' : 'bg-stone-300'
        } ${disabled ? 'cursor-not-allowed opacity-60' : ''}`}
      >
        <span
          className={`inline-block size-5 transform rounded-full bg-white shadow transition ${
            checked ? 'translate-x-5' : 'translate-x-0.5'
          }`}
        />
      </button>
      {label && <span>{label}</span>}
    </label>
  )
}

export function Badge({ children, tone = 'brand', className = '' }) {
  const tones = {
    brand: 'bg-brand-100 text-brand-800',
    amber: 'bg-harvest-100 text-harvest-600',
    red: 'bg-red-100 text-red-700',
    stone: 'bg-stone-100 text-stone-600',
    sky: 'bg-sky-100 text-sky-700',
  }

  return (
    <span
      className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ${tones[tone]} ${className}`}
    >
      {children}
    </span>
  )
}

export function Card({ className = '', children, ...props }) {
  return (
    <div className={`surface-card ${className}`} {...props}>
      {children}
    </div>
  )
}

export function Spinner({ className = '' }) {
  return (
    <div className={`flex items-center justify-center py-12 ${className}`}>
      <Loader2 className="size-7 animate-spin text-brand-600" />
      <span className="sr-only">Loading</span>
    </div>
  )
}

export function EmptyState({ icon: Icon, title, text, action }) {
  return (
    <div className="flex flex-col items-center justify-center rounded-2xl border border-dashed border-stone-300 bg-white/70 px-6 py-14 text-center">
      {Icon && (
        <div className="mb-4 rounded-full bg-brand-50 p-3 text-brand-700">
          <Icon className="size-7" />
        </div>
      )}
      <h3 className="text-lg font-semibold text-stone-900">{title}</h3>
      {text && <p className="mt-1 max-w-md text-sm text-stone-500">{text}</p>}
      {action && <div className="mt-5">{action}</div>}
    </div>
  )
}

export function Pagination({ meta, onPageChange }) {
  if (!meta || meta.last_page <= 1) {
    return null
  }

  const current = meta.current_page
  const last = meta.last_page
  const windowStart = Math.max(1, Math.min(current - 2, last - 4))
  const pages = Array.from(
    { length: Math.min(5, last) },
    (_, index) => windowStart + index,
  )

  return (
    <nav
      className="mt-10 flex flex-wrap items-center justify-center gap-1.5"
      aria-label="Pagination"
    >
      <button
        type="button"
        onClick={() => onPageChange(current - 1)}
        disabled={current <= 1}
        className="rounded-lg border border-stone-300 bg-white p-2 text-stone-600 transition hover:bg-stone-50 disabled:opacity-40"
        aria-label="Previous page"
      >
        <ChevronLeft className="size-4" />
      </button>

      {pages.map((page) => (
        <button
          key={page}
          type="button"
          onClick={() => onPageChange(page)}
          className={`min-w-9 rounded-lg border px-3 py-2 text-sm font-semibold transition ${
            page === current
              ? 'border-brand-700 bg-brand-700 text-white'
              : 'border-stone-300 bg-white text-stone-700 hover:bg-stone-50'
          }`}
        >
          {page}
        </button>
      ))}

      <button
        type="button"
        onClick={() => onPageChange(current + 1)}
        disabled={current >= last}
        className="rounded-lg border border-stone-300 bg-white p-2 text-stone-600 transition hover:bg-stone-50 disabled:opacity-40"
        aria-label="Next page"
      >
        <ChevronRight className="size-4" />
      </button>
    </nav>
  )
}

export function Modal({ open, onClose, title, children, footer }) {
  if (!open) {
    return null
  }

  return (
    <div className="fixed inset-0 z-50 flex items-end justify-center bg-stone-950/50 p-0 sm:items-center sm:p-4">
      <div className="animate-float-in w-full max-w-xl rounded-t-3xl bg-white shadow-2xl sm:rounded-2xl">
        <div className="flex items-center justify-between border-b border-stone-200 px-5 py-4">
          <h3 className="text-base font-semibold text-stone-900">{title}</h3>
          <button
            type="button"
            onClick={onClose}
            className="rounded-lg p-1.5 text-stone-500 transition hover:bg-stone-100"
            aria-label="Close"
          >
            <X className="size-5" />
          </button>
        </div>
        <div className="max-h-[70vh] overflow-y-auto px-5 py-5">{children}</div>
        {footer && (
          <div className="flex justify-end gap-2 border-t border-stone-200 px-5 py-4">
            {footer}
          </div>
        )}
      </div>
    </div>
  )
}

export function StatCard({ label, value, icon: Icon, tone = 'brand' }) {
  const tones = {
    brand: 'bg-brand-50 text-brand-700',
    amber: 'bg-harvest-100 text-harvest-600',
    sky: 'bg-sky-50 text-sky-600',
    stone: 'bg-stone-100 text-stone-600',
  }

  return (
    <div className="surface-card flex items-center gap-4 p-4">
      {Icon && (
        <div className={`rounded-xl p-2.5 ${tones[tone]}`}>
          <Icon className="size-5" />
        </div>
      )}
      <div>
        <p className="text-xs font-medium uppercase tracking-wide text-stone-500">
          {label}
        </p>
        <p className="text-2xl font-bold text-stone-900">{value}</p>
      </div>
    </div>
  )
}

export function SectionHeading({ eyebrow, title, subtitle, action }) {
  return (
    <div className="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        {eyebrow && (
          <p className="mb-1 text-xs font-bold uppercase tracking-widest text-brand-700">
            {eyebrow}
          </p>
        )}
        <h2 className="text-2xl font-bold text-stone-900 sm:text-3xl">{title}</h2>
        {subtitle && (
          <p className="mt-1 max-w-2xl text-sm text-stone-500">{subtitle}</p>
        )}
      </div>
      {action}
    </div>
  )
}

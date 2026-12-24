const BANGLA_DIGITS = '০১২৩৪৫৬৭৮৯'

/**
 * Convert Bengali numerals to English digits so phone and OTP fields accept
 * numbers typed on a Bangla keyboard.
 */
export const toEnglishDigits = (value = '') =>
  String(value).replace(/[০-৯]/g, (digit) => String(BANGLA_DIGITS.indexOf(digit)))

export const localeFor = (language) => (language === 'bn' ? 'bn-BD' : 'en-GB')

export const formatPrice = (value, language = 'en') => {
  const amount = Number(value)

  if (!Number.isFinite(amount)) {
    return '—'
  }

  return `৳${new Intl.NumberFormat(localeFor(language), {
    maximumFractionDigits: amount % 1 === 0 ? 0 : 2,
  }).format(amount)}`
}

export const formatNumber = (value, language = 'en') =>
  new Intl.NumberFormat(localeFor(language)).format(Number(value) || 0)

export const formatYear = (value, language = 'en') =>
  new Intl.NumberFormat(localeFor(language), { useGrouping: false }).format(
    Number(value),
  )

export const formatDate = (value, language = 'en', options = {}) => {
  if (!value) {
    return '—'
  }

  try {
    return new Intl.DateTimeFormat(localeFor(language), {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      ...options,
    }).format(new Date(value))
  } catch {
    return '—'
  }
}

/**
 * Today's date as `YYYY-MM-DD` in local time, the form a date input expects.
 */
export const toDateInputValue = (date = new Date()) =>
  `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(
    date.getDate(),
  ).padStart(2, '0')}`

export const localizedName = (entity, language = 'en') => {
  if (!entity) {
    return null
  }

  return (
    entity[`name_${language}`] ||
    entity.name_en ||
    entity.name_bn ||
    entity.name ||
    null
  )
}

export const listingTitle = (listing, language = 'en') => {
  if (!listing) {
    return ''
  }

  return language === 'bn'
    ? listing.title_bn || listing.title_en
    : listing.title_en || listing.title_bn
}

export const listingDescription = (listing, language = 'en') => {
  if (!listing) {
    return ''
  }

  return language === 'bn'
    ? listing.description_bn || listing.description_en
    : listing.description_en || listing.description_bn
}

/**
 * Build a compact "Village, Union, Upazila, Zila" label from a listing location.
 */
export const locationLabel = (location, language = 'en') => {
  if (!location) {
    return ''
  }

  return [
    location.village,
    localizedName(location.union, language),
    localizedName(location.upazila, language),
    localizedName(location.district, language),
    localizedName(location.division, language),
  ]
    .filter(Boolean)
    .join(', ')
}

/**
 * Format an ISO timestamp as a short local time (for chat bubbles).
 */
export const formatTime = (value, language = 'en') => {
  if (!value) {
    return ''
  }

  try {
    return new Intl.DateTimeFormat(localeFor(language), {
      hour: '2-digit',
      minute: '2-digit',
    }).format(new Date(value))
  } catch {
    return ''
  }
}

export const telHref = (phone) =>
  phone ? `tel:${String(phone).replace(/[^\d+]/g, '')}` : null

export const initials = (name = '') =>
  name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('') || 'ক'

/**
 * Drop empty query values so axios does not send `?category=`.
 */
export const cleanParams = (params = {}) =>
  Object.fromEntries(
    Object.entries(params).filter(
      ([, value]) => value !== '' && value !== null && value !== undefined,
    ),
  )

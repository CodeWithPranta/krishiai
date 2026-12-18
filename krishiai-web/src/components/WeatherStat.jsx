import {
  Cloud,
  CloudDrizzle,
  CloudFog,
  CloudLightning,
  CloudRain,
  CloudSnow,
  CloudSun,
  Droplets,
  MapPin,
  Sun,
  Thermometer,
  Umbrella,
  Wind,
} from 'lucide-react'
import { useEffect, useState } from 'react'
import { useTranslation } from 'react-i18next'
import { formatNumber, localeFor } from '../lib/format'

const CONDITIONS = [
  { codes: [0], icon: Sun, key: 'clear' },
  { codes: [1, 2], icon: CloudSun, key: 'partly' },
  { codes: [3], icon: Cloud, key: 'cloudy' },
  { codes: [45, 48], icon: CloudFog, key: 'fog' },
  { codes: [51, 53, 55, 56, 57], icon: CloudDrizzle, key: 'drizzle' },
  { codes: [61, 63, 65, 66, 67, 80, 81, 82], icon: CloudRain, key: 'rain' },
  { codes: [71, 73, 75, 77, 85, 86], icon: CloudSnow, key: 'snow' },
  { codes: [95, 96, 99], icon: CloudLightning, key: 'storm' },
]

const FALLBACK_CONDITION = { icon: CloudSun, key: 'partly' }

const resolveCondition = (code) =>
  CONDITIONS.find((condition) => condition.codes.includes(code)) ??
  FALLBACK_CONDITION

const currentPosition = () =>
  new Promise((resolve, reject) => {
    if (!navigator.geolocation) {
      reject(new Error('Geolocation is not supported'))

      return
    }

    navigator.geolocation.getCurrentPosition(resolve, reject, {
      timeout: 8000,
      maximumAge: 10 * 60 * 1000,
    })
  })

/**
 * Find the visitor's coordinates. An already-granted precise location wins;
 * otherwise the approximate location from the IP address is used, and the
 * browser prompt is only the last resort.
 */
const locate = async (signal) => {
  let permissionGranted = false

  try {
    permissionGranted =
      (await navigator.permissions?.query({ name: 'geolocation' }))?.state ===
      'granted'
  } catch {
    // Permission state is unavailable; fall back to the IP lookup.
  }

  if (permissionGranted) {
    const position = await currentPosition()

    return {
      latitude: position.coords.latitude,
      longitude: position.coords.longitude,
      place: null,
    }
  }

  try {
    const response = await fetch('https://ipwho.is/', { signal })
    const data = await response.json()

    if (
      data?.success !== false &&
      Number.isFinite(data?.latitude) &&
      Number.isFinite(data?.longitude)
    ) {
      return {
        latitude: data.latitude,
        longitude: data.longitude,
        place: data.city || data.region || null,
      }
    }
  } catch {
    // Fall back to the browser's precise location below.
  }

  const position = await currentPosition()

  return {
    latitude: position.coords.latitude,
    longitude: position.coords.longitude,
    place: null,
  }
}

/**
 * Hero weather panel with the visitor's current conditions and the next
 * 24 hours at a glance.
 */
export default function WeatherStat() {
  const { t, i18n } = useTranslation()
  const language = i18n.language === 'bn' ? 'bn' : 'en'
  const [weather, setWeather] = useState(null)
  const [failed, setFailed] = useState(false)

  useEffect(() => {
    const controller = new AbortController()
    let active = true

    const load = async () => {
      try {
        const { latitude, longitude, place } = await locate(controller.signal)
        const params = new URLSearchParams({
          latitude: String(latitude),
          longitude: String(longitude),
          current:
            'temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m',
          hourly: 'temperature_2m,weather_code,precipitation_probability',
          daily:
            'temperature_2m_max,temperature_2m_min,precipitation_probability_max',
          timezone: 'auto',
          forecast_days: '2',
        })
        const response = await fetch(
          `https://api.open-meteo.com/v1/forecast?${params}`,
          { signal: controller.signal },
        )
        const data = await response.json()

        if (!active) {
          return
        }

        if (!Number.isFinite(data?.current?.temperature_2m)) {
          setFailed(true)

          return
        }

        const hours = data.hourly?.time ?? []
        const currentHour = `${String(data.current.time ?? '').slice(0, 13)}:00`
        let start = hours.indexOf(currentHour)

        if (start < 0) {
          start = 0
        }

        const next24 = hours
          .slice(start, start + 24)
          .map((time, index) => ({
            time,
            temperature: data.hourly.temperature_2m?.[start + index],
            rain: data.hourly.precipitation_probability?.[start + index],
          }))

        setWeather({
          temperature: data.current.temperature_2m,
          code: data.current.weather_code ?? 0,
          feels: data.current.apparent_temperature,
          humidity: data.current.relative_humidity_2m,
          wind: data.current.wind_speed_10m,
          max: data.daily?.temperature_2m_max?.[0],
          min: data.daily?.temperature_2m_min?.[0],
          rain: data.daily?.precipitation_probability_max?.[0],
          place,
          next24,
        })
      } catch {
        if (active) {
          setFailed(true)
        }
      }
    }

    load()

    return () => {
      active = false
      controller.abort()
    }
  }, [])

  const number = (value) =>
    Number.isFinite(value) ? formatNumber(Math.round(value), language) : '–'
  const percent = (value) =>
    Number.isFinite(value) ? `${number(value)}%` : '–'
  const hourLabel = (time) =>
    new Intl.DateTimeFormat(localeFor(language), { hour: 'numeric' }).format(
      new Date(time),
    )

  if (failed) {
    return (
      <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-sky-500 via-sky-600 to-sky-800 p-6 text-white shadow-lg">
        <div
          aria-hidden="true"
          className="pointer-events-none absolute -top-10 -right-10 size-40 rounded-full bg-white/10 blur-2xl"
        />
        <CloudSun className="relative size-12 text-harvest-400" />
        <p className="relative mt-4 text-lg font-bold">
          {t('home.weather.title')}
        </p>
        <p className="relative mt-1 text-sm leading-relaxed text-sky-100">
          {t('home.weather.unavailable')}
        </p>
      </div>
    )
  }

  const { icon: Icon, key } = weather
    ? resolveCondition(weather.code)
    : FALLBACK_CONDITION
  const condition = t(`home.weather.conditions.${key}`)
  const place = weather?.place || t('home.weather.yourArea')

  const details = [
    {
      icon: Umbrella,
      label: t('home.weather.rain'),
      value: weather ? percent(weather.rain) : null,
    },
    {
      icon: Droplets,
      label: t('home.weather.humidity'),
      value: weather ? percent(weather.humidity) : null,
    },
    {
      icon: Wind,
      label: t('home.weather.wind'),
      value:
        weather && Number.isFinite(weather.wind)
          ? `${number(weather.wind)} km/h`
          : weather
            ? '–'
            : null,
    },
    {
      icon: Thermometer,
      label: t('home.weather.feelsLike'),
      value:
        weather && Number.isFinite(weather.feels)
          ? `${number(weather.feels)}°C`
          : weather
            ? '–'
            : null,
    },
  ]

  const hourly = weather?.next24 ?? []
  const hourlyTemps = hourly
    .map((hour) => hour.temperature)
    .filter((value) => Number.isFinite(value))
  const hourlyMin = hourlyTemps.length ? Math.min(...hourlyTemps) : 0
  const hourlyMax = hourlyTemps.length ? Math.max(...hourlyTemps) : 0
  const barHeight = (value) => {
    if (!Number.isFinite(value) || hourlyMax === hourlyMin) {
      return 55
    }

    return 25 + ((value - hourlyMin) / (hourlyMax - hourlyMin)) * 75
  }
  const labelIndexes = hourly.length
    ? [0, 6, 12, 18, hourly.length - 1].filter(
        (index, position, list) =>
          index < hourly.length && list.indexOf(index) === position,
      )
    : []

  return (
    <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-sky-500 via-sky-600 to-sky-800 p-6 text-white shadow-lg">
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -top-10 -right-10 size-40 rounded-full bg-white/10 blur-2xl"
      />
      <div
        aria-hidden="true"
        className="pointer-events-none absolute -bottom-16 -left-12 size-44 rounded-full bg-harvest-400/20 blur-2xl"
      />

      <div className="relative flex items-center justify-between gap-3">
        <p className="flex min-w-0 items-center gap-1.5 text-xs font-semibold text-sky-100">
          <MapPin className="size-3.5 shrink-0" />
          <span className="truncate">{place}</span>
        </p>
        <span className="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold text-sky-50">
          <span className="size-1.5 animate-pulse rounded-full bg-harvest-400" />
          {t('home.weather.now')}
        </span>
      </div>

      <div className="relative mt-4 flex items-center gap-4">
        <Icon
          className={`size-12 shrink-0 text-harvest-400 ${
            weather ? '' : 'animate-pulse'
          }`}
        />
        <div className="min-w-0">
          <p className="text-4xl leading-none font-extrabold">
            {weather ? `${number(weather.temperature)}°C` : '…'}
          </p>
          <p className="mt-1.5 truncate text-sm font-medium text-sky-100">
            {weather ? condition : t('home.weather.loading')}
            {weather && Number.isFinite(weather.max) && Number.isFinite(weather.min)
              ? ` · ↑${number(weather.max)}° ↓${number(weather.min)}°`
              : ''}
          </p>
        </div>
      </div>

      <div className="relative mt-4">
        <div className="flex h-7 items-end gap-[2px]">
          {hourly.length === 0
            ? Array.from({ length: 24 }, (_, index) => (
                <span
                  key={index}
                  className="h-3 flex-1 animate-pulse rounded-sm bg-white/15"
                />
              ))
            : hourly.map((hour, index) => (
                <span
                  key={hour.time}
                  title={`${hourLabel(hour.time)} · ${number(hour.temperature)}°C${
                    Number.isFinite(hour.rain) ? ` · ${number(hour.rain)}%` : ''
                  }`}
                  className={`w-full flex-1 rounded-sm ${
                    index === 0
                      ? 'bg-harvest-400'
                      : hour.rain >= 50
                        ? 'bg-sky-300'
                        : 'bg-white/40'
                  }`}
                  style={{ height: `${barHeight(hour.temperature)}%` }}
                />
              ))}
        </div>
        {hourly.length > 0 && (
          <div className="mt-1 flex justify-between text-[9px] font-semibold text-sky-100/90">
            {labelIndexes.map((index) => (
              <span key={index}>{hourLabel(hourly[index].time)}</span>
            ))}
          </div>
        )}
      </div>

      <div className="relative mt-4 grid grid-cols-2 gap-2">
        {details.map(({ icon: DetailIcon, label, value }) => (
          <div key={label} className="rounded-xl bg-white/10 px-3 py-1.5">
            <p className="flex items-center gap-1 text-[10px] font-semibold text-sky-100">
              <DetailIcon className="size-3" />
              {label}
            </p>
            {value === null ? (
              <span className="mt-1 block h-4 w-12 animate-pulse rounded bg-white/20" />
            ) : (
              <p className="mt-0.5 text-sm font-bold">{value}</p>
            )}
          </div>
        ))}
      </div>
    </div>
  )
}

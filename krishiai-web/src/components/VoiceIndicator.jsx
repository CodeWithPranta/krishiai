const BARS = [
  { className: 'h-3', delay: '0ms' },
  { className: 'h-4', delay: '150ms' },
  { className: 'h-3', delay: '300ms' },
  { className: 'h-2', delay: '450ms' },
]

/**
 * Animated audio bars shown while the browser speech recognizer is listening.
 */
export default function VoiceIndicator({ className = 'size-5' }) {
  return (
    <span
      aria-hidden="true"
      className={`inline-flex items-center justify-center gap-[2px] ${className}`}
    >
      {BARS.map((bar, index) => (
        <span
          key={index}
          className={`voice-bar w-[2px] rounded-full bg-current ${bar.className}`}
          style={{ animationDelay: bar.delay }}
        />
      ))}
    </span>
  )
}

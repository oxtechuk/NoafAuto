import { useEffect, useRef, useState, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import Icon from './ui/Icon'

/**
 * Horizontal scroll-snap carousel with auto-play, navigation arrows, "01 — 05" counter and progress bar.
 */
export default function Carousel({ children, count, bleed = false }: { children: ReactNode; count: number; bleed?: boolean }) {
  const { t } = useTranslation()
  const ref = useRef<HTMLDivElement>(null)
  const resumeTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null)
  const [progress, setProgress] = useState(0)
  const [activeIndex, setActiveIndex] = useState(0)
  const [isPaused, setIsPaused] = useState(false)

  const getStep = (el: HTMLDivElement): number => {
    const first = el.children[0] as HTMLElement | undefined
    if (!first) return el.clientWidth
    const styles = window.getComputedStyle(el)
    const gap = parseFloat(styles.columnGap || styles.gap || '0') || 0
    return first.getBoundingClientRect().width + gap
  }

  const scrollToIndex = (index: number) => {
    const el = ref.current
    if (!el) return
    const isRTL = document.dir === 'rtl' || document.documentElement.dir === 'rtl'
    const step = getStep(el)
    const max = Math.max(0, el.scrollWidth - el.clientWidth)
    const target = Math.min(Math.max(0, index * step), max)
    el.scrollTo({ left: isRTL ? -target : target, behavior: 'smooth' })
  }

  const pauseTemporarily = (delayMs = 5000) => {
    setIsPaused(true)
    if (resumeTimerRef.current) clearTimeout(resumeTimerRef.current)
    resumeTimerRef.current = setTimeout(() => setIsPaused(false), delayMs)
  }

  useEffect(() => {
    const el = ref.current
    if (!el) return
    const onScroll = () => {
      const max = el.scrollWidth - el.clientWidth
      const current = Math.abs(el.scrollLeft)
      setProgress(max > 0 ? Math.min(1, current / max) : 0)
      const step = getStep(el)
      if (step > 0) {
        const idx = Math.round(current / step)
        setActiveIndex(Math.min(Math.max(0, idx), Math.max(0, count - 1)))
      }
    }
    onScroll()
    el.addEventListener('scroll', onScroll, { passive: true })
    window.addEventListener('resize', onScroll)
    return () => {
      el.removeEventListener('scroll', onScroll)
      window.removeEventListener('resize', onScroll)
      if (resumeTimerRef.current) clearTimeout(resumeTimerRef.current)
    }
  }, [count])

  // Auto-scroll cars carousel smoothly every 6.5s
  useEffect(() => {
    if (isPaused || count <= 1) return
    const timer = setInterval(() => {
      const el = ref.current
      if (!el) return
      const max = el.scrollWidth - el.clientWidth
      if (max <= 5) return

      const step = getStep(el)
      const current = Math.abs(el.scrollLeft)
      const currentIdx = step > 0 ? Math.round(current / step) : 0

      if (current >= max - 20) {
        scrollToIndex(0)
      } else {
        scrollToIndex(currentIdx + 1)
      }
    }, 6500)
    return () => clearInterval(timer)
  }, [isPaused, count])

  const scrollNext = () => {
    const el = ref.current
    if (!el) return
    const step = getStep(el)
    const max = Math.max(0, el.scrollWidth - el.clientWidth)
    const current = Math.abs(el.scrollLeft)
    const currentIdx = step > 0 ? Math.round(current / step) : 0
    pauseTemporarily()
    if (current >= max - 20) {
      scrollToIndex(0)
    } else {
      scrollToIndex(currentIdx + 1)
    }
  }

  const scrollPrev = () => {
    const el = ref.current
    if (!el) return
    const step = getStep(el)
    const current = Math.abs(el.scrollLeft)
    const currentIdx = step > 0 ? Math.round(current / step) : 0
    pauseTemporarily()
    scrollToIndex(Math.max(0, currentIdx - 1))
  }

  const pad = (n: number) => String(n).padStart(2, '0')
  const segment = 0.2

  return (
    <div
      onMouseEnter={() => {
        if (resumeTimerRef.current) clearTimeout(resumeTimerRef.current)
        setIsPaused(true)
      }}
      onMouseLeave={() => setIsPaused(false)}
      onTouchStart={() => {
        if (resumeTimerRef.current) clearTimeout(resumeTimerRef.current)
        setIsPaused(true)
      }}
      onTouchEnd={() => pauseTemporarily(6000)}
    >
      <div
        ref={ref}
        className={`no-scrollbar flex snap-x snap-mandatory scroll-ps-0 gap-4 overflow-x-auto pb-1 scroll-smooth sm:gap-6 xl:gap-[43px] ${bleed ? '-me-4 pe-4 md:-me-8 md:pe-8 xl:-me-16 xl:pe-16' : ''}`}
      >
        {children}
      </div>
      <div className="mt-9 flex items-center justify-between gap-4 sm:gap-8">
        <p className="text-small text-muted">{t('common.discoverMore')}</p>
        <div className="relative hidden h-0.5 max-w-[520px] flex-1 bg-line sm:block">
          <div
            className="absolute top-0 h-0.5 bg-bronze transition-[inset-inline-start] duration-150"
            style={{ width: `${segment * 100}%`, insetInlineStart: `${progress * (1 - segment) * 100}%` }}
          />
        </div>
        <div className="flex items-center gap-3">
          <button
            type="button"
            onClick={scrollPrev}
            aria-label="Previous"
            className="flex size-9 items-center justify-center rounded-full border border-line bg-white text-ink transition hover:border-gold hover:bg-sand active:scale-95"
          >
            <Icon name="chevron-left" size={18} />
          </button>
          <button
            type="button"
            onClick={scrollNext}
            aria-label="Next"
            className="flex size-9 items-center justify-center rounded-full border border-line bg-white text-ink transition hover:border-gold hover:bg-sand active:scale-95"
          >
            <Icon name="chevron-right" size={18} />
          </button>
          <p className="w-[80px] sm:w-[120px] text-end text-small text-bronze">
            <span dir="ltr">
              {pad(activeIndex + 1)} — {pad(count)}
            </span>
          </p>
        </div>
      </div>
    </div>
  )
}

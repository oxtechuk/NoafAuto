import { useEffect, useState } from 'react'
import { Link, useNavigate, useParams } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import Button from '@/components/ui/Button'
import Icon from '@/components/ui/Icon'
import CarCard from '@/components/CarCard'
import { CarDetailsSkeleton } from '@/components/skeletons/PageSkeletons'
import { SITE } from '@/lib/constants'
import { useApi } from '@/hooks/useApi'
import { useCompare } from '@/context/CompareContext'
import { getCar, getSimilarCars } from '@/services/cars'
import { monthlyPayment, num } from '@/lib/format'

const DURATIONS = [12, 24, 36, 48, 60]
const DOWN_PAYMENT_SHARE = 0.2

interface DescriptionSection {
  number: string
  title: string
  items: string[]
}

/** Parse structured numbered descriptions ("1. Title - item - item 2. Title ...") into clean sections. */
function parseDescriptionSections(text?: string | null): DescriptionSection[] | null {
  if (!text) return null
  const normalized = text.replace(/\r\n/g, '\n').trim()
  const markerRe = /(?:^|\s)(\d{1,2})\.\s+/g
  const matches = [...normalized.matchAll(markerRe)]
  if (matches.length < 2) return null

  const sections: DescriptionSection[] = []
  for (let i = 0; i < matches.length; i++) {
    const num = matches[i][1]
    const start = (matches[i].index ?? 0) + matches[i][0].length
    const end = i + 1 < matches.length ? (matches[i + 1].index ?? normalized.length) : normalized.length
    const chunk = normalized.slice(start, end).trim()
    if (!chunk) continue

    const parts = chunk
      .split(/\s+-\s+|\n+/)
      .map((s) => s.replace(/^[-•·\s]+|[.\s]+$/g, '').trim())
      .filter(Boolean)

    if (parts.length === 0) continue
    sections.push({
      number: num.padStart(2, '0'),
      title: parts[0],
      items: parts.slice(1),
    })
  }

  return sections.length >= 2 ? sections : null
}

export default function CarDetails() {
  const { id = '' } = useParams()
  const { t } = useTranslation()
  const navigate = useNavigate()
  const { set: setCompare, ids } = useCompare()
  const { data: car, loading } = useApi(() => getCar(id), [id])
  const { data: similar } = useApi(() => getSimilarCars(id), [id])
  const [months, setMonths] = useState(60)
  const [active, setActive] = useState(0)
  const [selectedExterior, setSelectedExterior] = useState<string | null>(null)
  const [selectedInterior, setSelectedInterior] = useState<string | null>(null)
  const [isPaused, setIsPaused] = useState(false)
  const [touchStartX, setTouchStartX] = useState<number | null>(null)
  const [touchEndX, setTouchEndX] = useState<number | null>(null)

  const exteriorColorImages = (car?.colors ?? []).map((c) => c.image).filter((img): img is string => Boolean(img))
  const baseSlides = (car?.gallery && car.gallery.length > 0) ? car.gallery : (car?.image ? [car.image] : [])
  const slides = Array.from(new Set([...baseSlides, ...exteriorColorImages]))

  // Reset active slide and color selection when switching cars
  useEffect(() => {
    setActive(0)
    setSelectedExterior(null)
    setSelectedInterior(null)
  }, [id])

  // Auto-play car gallery with smooth transition every 3.5s
  useEffect(() => {
    if (slides.length <= 1 || isPaused) return
    const timer = setInterval(() => {
      setActive((prev) => (prev + 1) % slides.length)
    }, 3500)
    return () => clearInterval(timer)
  }, [slides.length, isPaused])

  if (loading && !car) return <CarDetailsSkeleton />
  if (!car) return <p className="container-x py-32 text-center text-muted">{t('car.notFound')}</p>

  const nextSlide = () => {
    if (slides.length <= 1) return
    setActive((prev) => (prev + 1) % slides.length)
  }

  const prevSlide = () => {
    if (slides.length <= 1) return
    setActive((prev) => (prev - 1 + slides.length) % slides.length)
  }

  const handleTouchStart = (e: React.TouchEvent) => {
    setTouchEndX(null)
    setTouchStartX(e.targetTouches[0].clientX)
  }

  const handleTouchMove = (e: React.TouchEvent) => {
    setTouchEndX(e.targetTouches[0].clientX)
  }

  const handleTouchEnd = () => {
    if (touchStartX === null || touchEndX === null) return
    const diff = touchStartX - touchEndX
    if (diff > 40) {
      nextSlide()
    } else if (diff < -40) {
      prevSlide()
    }
  }

  const monthly = Math.round(monthlyPayment(car.cashPrice * (1 - DOWN_PAYMENT_SHARE), months))
  const fullName = `${car.brand} ${car.model}`
  const highlights = [
    { l: t('car.power'), v: `${car.horsepower} HP` },
    { l: t('car.engine'), v: car.engine },
    { l: t('car.transmission'), v: car.transmissionLabel },
    { l: t('car.seats'), v: t('common.seats', { count: car.seats }) },
  ]
  const specs = [
    { l: t('car.engine'), v: car.engine },
    { l: t('car.power'), v: `${car.horsepower} HP` },
    { l: t('car.fuel'), v: car.fuelLabel },
    { l: t('car.seatsCount'), v: t('common.seats', { count: car.seats }) },
    { l: t('car.transmission'), v: car.transmissionLabel },
    { l: t('car.category'), v: car.categoryLabel },
    { l: t('car.year'), v: String(car.year) },
    { l: t('car.availability'), v: car.available ? t('common.available') : t('common.unavailable'), accent: true },
  ]
  const compareWith = () => {
    const other = ids.find((x) => x !== car.id)
    setCompare(other ? [car.id, other] : [car.id])
    navigate('/compare')
  }
  const financeUrl = `/finance/calculator?car=${encodeURIComponent(car.id)}`
  const requestCarUrl = `/request-car?car=${encodeURIComponent(car.id)}${selectedExterior ? `&color=${encodeURIComponent(selectedExterior)}` : ''}`

  return (
    <>
      {/* Identity */}
      <section className="bg-ink">
        <div className="container-x pt-5 pb-6 sm:pt-6 sm:pb-7">
          <p className="flex flex-wrap items-center gap-x-2 gap-y-1 text-tiny text-silver sm:text-small">
            <Link to="/" className="hover:text-white">{t('nav.home')}</Link>
            <span>/</span>
            <Link to="/cars" className="hover:text-white">{t('nav.cars')}</Link>
            <span>/</span>
            <span className="text-white/90">{car.model}</span>
          </p>
          <p className="mt-5 text-body text-gold sm:mt-[30px] sm:text-lead">
            {car.brand} · {car.year}
          </p>
          <h1 className="mt-2 text-[28px] leading-[38px] font-extrabold text-white sm:mt-2.5 sm:text-[40px] sm:leading-[52px] md:text-display md:leading-[76px]">
            {car.model}
          </h1>
        </div>
      </section>

      {/* Gallery + ownership */}
      <section className="bg-ink pt-2 pb-8 sm:pt-4">
        <div className="container-x">
          <div className="grid gap-6 sm:gap-8 lg:grid-cols-[420px_1fr] lg:items-start xl:grid-cols-[460px_1fr] xl:gap-10">
            <div>
              <div
                className="group relative aspect-[5/4] w-full select-none overflow-hidden rounded-2xl border border-white/10 bg-ink-2 shadow-xl"
                dir="ltr"
                onMouseEnter={() => setIsPaused(true)}
                onMouseLeave={() => setIsPaused(false)}
                onTouchStart={(e) => {
                  setIsPaused(true)
                  handleTouchStart(e)
                }}
                onTouchMove={handleTouchMove}
                onTouchEnd={() => {
                  setTimeout(() => setIsPaused(false), 3500)
                  handleTouchEnd()
                }}
              >
                {/* Slides Track with smooth slide transition */}
                <div
                  className="flex size-full transition-transform duration-500 ease-out"
                  style={{ transform: `translateX(-${active * 100}%)` }}
                >
                  {slides.map((imgUrl, i) => (
                    <div key={i} className="relative size-full shrink-0 overflow-hidden bg-ink-2">
                      <img
                        src={imgUrl}
                        alt={`${fullName} - ${i + 1}`}
                        className="size-full object-cover object-center"
                        loading={i === 0 ? 'eager' : 'lazy'}
                      />
                    </div>
                  ))}
                </div>

                {/* Navigation arrows & indicators */}
                {slides.length > 1 && (
                  <>
                    <button
                      type="button"
                      onClick={prevSlide}
                      aria-label="Previous"
                      className="absolute start-3 top-1/2 -translate-y-1/2 z-10 flex size-9 sm:size-11 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-xs transition-all hover:bg-black/75 hover:scale-105 active:scale-95 sm:opacity-0 sm:group-hover:opacity-100"
                    >
                      <Icon name="chevron-left" size={20} />
                    </button>

                    <button
                      type="button"
                      onClick={nextSlide}
                      aria-label="Next"
                      className="absolute end-3 top-1/2 -translate-y-1/2 z-10 flex size-9 sm:size-11 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-xs transition-all hover:bg-black/75 hover:scale-105 active:scale-95 sm:opacity-0 sm:group-hover:opacity-100"
                    >
                      <Icon name="chevron-right" size={20} />
                    </button>

                    <div className="absolute end-3 bottom-3 z-10 rounded-full bg-black/50 px-2.5 py-1 text-[11px] font-medium text-white backdrop-blur-xs sm:text-xs">
                      {active + 1} / {slides.length}
                    </div>

                    <div className="absolute inset-x-0 bottom-3 z-10 flex justify-center gap-1.5 sm:hidden">
                      {slides.map((_, dotIdx) => (
                        <button
                          key={dotIdx}
                          type="button"
                          onClick={() => setActive(dotIdx)}
                          className={`h-1.5 rounded-full transition-all ${dotIdx === active ? 'w-5 bg-gold' : 'w-1.5 bg-white/60'}`}
                          aria-label={`Slide ${dotIdx + 1}`}
                        />
                      ))}
                    </div>
                  </>
                )}
              </div>

              {slides.length > 1 && (
                <div className="no-scrollbar mt-4 flex gap-3 overflow-x-auto sm:mt-5 sm:grid sm:grid-cols-4 sm:gap-4">
                  {slides.map((g, i) => (
                    <button
                      key={i}
                      type="button"
                      onClick={() => setActive(i)}
                      className={`relative aspect-[5/4] w-[96px] shrink-0 overflow-hidden rounded-xl bg-ink-2 sm:w-auto transition-all ${
                        i === active ? 'ring-2 ring-gold scale-[1.02]' : 'opacity-70 hover:opacity-100'
                      }`}
                    >
                      <img src={g} alt="" className="size-full object-cover object-center" />
                    </button>
                  ))}
                </div>
              )}
            </div>

            <aside className="rounded-2xl border border-white/10 bg-ink-2 p-6 shadow-xl sm:p-7 lg:order-first lg:self-start">
              <div className="flex items-center justify-between gap-3">
                <h2 className="text-body font-bold text-gold sm:text-lead">{t('car.ownership')}</h2>
                <span className="rounded-full border border-gold/30 bg-ink px-3 py-1 text-tiny font-bold text-gold">
                  {car.available ? t('common.available') : t('common.unavailable')} · {car.year}
                </span>
              </div>

              <div className="mt-5 rounded-xl border border-white/10 bg-ink/60 p-4 sm:p-5">
                <div className="grid grid-cols-2 divide-x divide-silver/20 rtl:divide-x-reverse">
                  <div className="pe-3">
                    <p className="text-tiny font-medium text-silver sm:text-small">{t('common.cash')}</p>
                    <p className="mt-1.5 text-[26px] leading-[34px] font-extrabold text-white sm:text-[32px] sm:leading-[40px]">{num(car.cashPrice)}</p>
                    <p className="mt-0.5 text-tiny text-silver sm:text-small">{t('common.currencyLong')}</p>
                  </div>
                  <div className="ps-4">
                    <p className="text-tiny font-medium text-silver sm:text-small">{t('car.estimatedMonthly')}</p>
                    <p className="mt-1.5 text-[26px] leading-[34px] font-extrabold text-gold sm:text-[32px] sm:leading-[40px]">{num(monthly)}</p>
                    <p className="mt-0.5 text-tiny text-silver sm:text-small">{t('common.perMonth')}</p>
                  </div>
                </div>
              </div>

              <div className="mt-4 grid grid-cols-2 gap-3">
                <span className="flex h-10 items-center justify-center rounded-lg bg-ink px-3 text-tiny font-medium text-silver">{t('common.monthsLong', { count: months })}</span>
                <span className="flex h-10 items-center justify-center rounded-lg bg-ink px-3 text-tiny font-medium text-silver">{t('car.rate')}</span>
              </div>

              <Button to={requestCarUrl} className="mt-6 h-[52px] w-full">{t('car.applyNow')}</Button>
              <Button to={requestCarUrl} variant="outline-dark" className="mt-3 h-[48px] w-full border-silver/50 text-white hover:border-gold hover:bg-white/5">{t('car.reserve')}</Button>

              <div className="mt-4 grid grid-cols-2 gap-3">
                <a href={SITE.whatsappHref} target="_blank" rel="noreferrer" className="flex h-11 items-center justify-center gap-2 rounded-lg bg-whatsapp text-small font-bold text-white transition hover:opacity-90">
                  <Icon name="whatsapp" size={20} />
                  {t('car.whatsapp')}
                </a>
                <a href={SITE.phoneHref} className="flex h-11 items-center justify-center gap-2 rounded-lg border border-white/10 bg-ink text-small font-bold text-white transition hover:border-gold/50">
                  <Icon name="phone" size={16} />
                  {t('car.call')}
                </a>
              </div>

              <div className="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-white/10 pt-4 text-tiny text-silver">
                <span>{car.fuelLabel}</span>
                <span>·</span>
                <span>{car.transmissionLabel}</span>
                <span>·</span>
                <span>{t('common.seats', { count: car.seats })}</span>
              </div>
            </aside>
          </div>
          <p className="mt-10 text-tiny font-medium text-silver">{t('car.disclaimer')}</p>
        </div>
      </section>

      {/* Highlights */}
      <section className="bg-cream">
        <div className="container-x">
          <div className="grid grid-cols-2 gap-y-5 border-b border-line py-5 md:grid-cols-4 md:py-[25px]">
            {highlights.map((h, i) => (
              <div key={i} className={`px-3 sm:px-5 ${i % 2 === 1 ? 'border-s border-line md:border-s' : ''} ${i ? 'md:border-s md:border-line' : ''}`}>
                <p className="text-tiny text-muted sm:text-small">{h.l}</p>
                <p className="mt-1.5 text-body font-bold sm:mt-2 sm:text-h3"><bdi>{h.v}</bdi></p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Exterior & Interior Colors */}
      {((car.colors && car.colors.length > 0) || (car.interiorColors && car.interiorColors.length > 0)) && (
        <section className="bg-cream">
          <div className="container-x">
            <div className="border-b border-line py-6">
              <div className={`grid gap-4 ${car.colors?.length && car.interiorColors?.length ? 'md:grid-cols-2' : 'grid-cols-1'}`}>
                {car.colors && car.colors.length > 0 && (
                  <div className="rounded-xl border border-line bg-white p-4 sm:p-5">
                    <p className="text-small font-bold text-ink">{t('car.exteriorColors')}</p>
                    <div className="mt-3 flex flex-wrap gap-2.5">
                      {car.colors.map((c, idx) => {
                        const label = c.name || c.hex
                        const isSelected = selectedExterior === label
                        return (
                          <button
                            key={`${label}-${idx}`}
                            type="button"
                            onClick={() => {
                              setSelectedExterior(isSelected ? null : label)
                              if (c.image) {
                                const imgIndex = slides.indexOf(c.image)
                                if (imgIndex >= 0) setActive(imgIndex)
                              }
                            }}
                            className={`inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-small font-medium transition ${
                              isSelected
                                ? 'border-gold bg-sand/70 text-ink ring-1 ring-gold'
                                : 'border-line bg-cream text-ink hover:border-gold/70'
                            }`}
                          >
                            <span
                              className="size-4 shrink-0 rounded-full border border-black/15 shadow-xs"
                              style={{ backgroundColor: c.hex }}
                            />
                            <span>{label}</span>
                          </button>
                        )
                      })}
                    </div>
                  </div>
                )}

                {car.interiorColors && car.interiorColors.length > 0 && (
                  <div className="rounded-xl border border-line bg-white p-4 sm:p-5">
                    <p className="text-small font-bold text-ink">{t('car.interiorColors')}</p>
                    <div className="mt-3 flex flex-wrap gap-2.5">
                      {car.interiorColors.map((c, idx) => {
                        const label = c.name || c.hex
                        const isSelected = selectedInterior === label
                        return (
                          <button
                            key={`${label}-${idx}`}
                            type="button"
                            onClick={() => setSelectedInterior(isSelected ? null : label)}
                            className={`inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-small font-medium transition ${
                              isSelected
                                ? 'border-gold bg-sand/70 text-ink ring-1 ring-gold'
                                : 'border-line bg-cream text-ink hover:border-gold/70'
                            }`}
                          >
                            <span
                              className="size-4 shrink-0 rounded-full border border-black/15 shadow-xs"
                              style={{ backgroundColor: c.hex }}
                            />
                            <span>{label}</span>
                          </button>
                        )
                      })}
                    </div>
                  </div>
                )}
              </div>
            </div>
          </div>
        </section>
      )}

      {/* Overview */}
      <section className="bg-cream py-8 sm:py-12">
        <div className="container-x">
          <div className="grid items-start gap-8 lg:grid-cols-[1fr_480px] lg:gap-12 xl:grid-cols-[1fr_540px]">
            {/* Visual side + Compare CTA (Sticky on desktop) */}
            <div className="lg:sticky lg:top-6 lg:order-2">
              <div className="relative aspect-[5/4] w-full overflow-hidden rounded-2xl border border-line bg-ink-2 shadow-sm">
                <img
                  src={car.gallery.find((g) => g.endsWith('.jpg')) ?? car.image}
                  alt={fullName}
                  className="size-full object-cover object-center"
                />
              </div>

              <div className="mt-5 rounded-xl border border-line bg-white p-4 sm:p-5">
                <button
                  type="button"
                  onClick={compareWith}
                  className="flex h-12 w-full items-center justify-between rounded-lg border border-line bg-cream px-4 text-small font-bold text-ink transition hover:border-gold hover:bg-sand/60 sm:h-[52px] sm:px-5 sm:text-body"
                >
                  <span>{t('car.compareWith')}</span>
                  <Icon name="compare" size={22} />
                </button>
                <p className="mt-3 text-tiny text-muted sm:text-small">{t('car.chooseCompare')}</p>
              </div>
            </div>

            {/* Structured Overview Details */}
            <div className="lg:order-1">
              <h2 className="text-[26px] leading-[36px] font-bold whitespace-pre-line sm:text-h2">{t('car.overviewTitle')}</h2>
              {(() => {
                const sections = parseDescriptionSections(car.description)
                if (sections) {
                  return (
                    <div className="mt-6 grid gap-4">
                      {sections.map((sec) => (
                        <div key={sec.number} className="rounded-xl border border-line bg-white p-4 shadow-xs sm:p-5">
                          <div className="flex items-center gap-3 border-b border-line/70 pb-3">
                            <span className="flex size-7 shrink-0 items-center justify-center rounded-md bg-ink text-tiny font-bold text-gold">
                              {sec.number}
                            </span>
                            <h3 className="text-body font-bold text-ink sm:text-lead">{sec.title}</h3>
                          </div>
                          {sec.items.length > 0 && (
                            <ul className="mt-3 grid gap-2 sm:grid-cols-2">
                              {sec.items.map((item, idx) => (
                                <li key={idx} className="flex items-start gap-2 text-small leading-relaxed text-ink/85">
                                  <span className="mt-2 size-1.5 shrink-0 rounded-full bg-gold" />
                                  <span>{item}</span>
                                </li>
                              ))}
                            </ul>
                          )}
                        </div>
                      ))}
                    </div>
                  )
                }

                return (
                  <p className="mt-5 text-body leading-relaxed whitespace-pre-line text-muted sm:mt-[26px] sm:text-lead">
                    {car.description ?? t('home.subtitle')}
                  </p>
                )
              })()}
            </div>
          </div>
        </div>
      </section>

      {/* Technical specs */}
      <section className="bg-white pt-8 pb-12 sm:pt-10 sm:pb-[68px]">
        <div className="container-x">
          <h2 className="text-[26px] leading-[36px] font-bold sm:text-h2">{t('car.specsTitle')}</h2>
          <div className="mt-6 grid grid-cols-2 gap-3 sm:mt-[42px] sm:gap-4 lg:grid-cols-4 lg:gap-6">
            {specs.map((s, i) => (
              <div key={i} className="rounded-lg border border-line bg-cream px-4 py-4 sm:px-6 sm:pt-5 sm:pb-6">
                <p className="text-tiny text-muted sm:text-small">{s.l}</p>
                <p className={`mt-2 text-body font-bold sm:mt-2.5 sm:text-h3 ${s.accent ? 'text-bronze' : ''}`}><bdi>{s.v}</bdi></p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Features */}
      {car.features && car.features.length > 0 && (
        <section className="bg-cream pt-8 pb-10">
          <div className="container-x">
            <div className="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
              <h2 className="text-[26px] leading-[36px] font-bold sm:text-h2">{t('car.featuresTitle')}</h2>
              <p className="text-small text-muted">{t('car.featuresSubtitle')}</p>
            </div>
            <div className="mt-6 grid gap-3 sm:mt-[26px] sm:gap-4 md:grid-cols-2 lg:grid-cols-3 lg:gap-6">
              {car.features.map((f, i) => (
                <div key={i} className="flex min-h-[84px] items-start justify-between gap-4 rounded-lg border border-line bg-white px-4 py-5 sm:px-5">
                  <p className="text-small font-bold sm:text-body">{f}</p>
                  <span className="text-tiny font-medium text-bronze">{String(i + 1).padStart(2, '0')}</span>
                </div>
              ))}
            </div>
          </div>
        </section>
      )}

      {/* Ownership options */}
      <section className="bg-sand py-8 sm:pt-9 sm:pb-9">
        <div className="container-x">
          <h2 className="text-[26px] leading-[36px] font-bold sm:text-h2">{t('car.planTitle')}</h2>
          <div className="mt-5 flex flex-col gap-6 sm:mt-[22px] sm:gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div>
              <p className="text-small text-muted">{t('car.duration')}</p>
              <div className="mt-3 flex flex-wrap gap-2.5 sm:mt-4 sm:gap-3">
                {DURATIONS.map((m) => (
                  <button key={m} onClick={() => setMonths(m)} className={`h-9 min-w-[54px] px-3 rounded-lg text-small font-bold transition sm:w-[62px] sm:text-body ${m === months ? 'bg-ink text-white' : 'bg-cream text-ink hover:bg-white'}`}>
                    {m}
                  </button>
                ))}
              </div>
            </div>
            <div className="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:gap-5">
              <Button to="/contact" variant="outline-bronze" className="h-11 px-3 text-small sm:h-[52px] sm:w-[202px] sm:text-body">{t('common.contactTeam')}</Button>
              <Button to={financeUrl} variant="dark" className="h-11 px-3 text-small sm:h-[52px] sm:w-[210px] sm:text-body">{t('common.calculator')}</Button>
            </div>
          </div>
        </div>
      </section>

      {/* Similar */}
      <section className="bg-cream pt-8 pb-8 sm:pt-10">
        <div className="container-x">
          <div className="flex flex-wrap items-center justify-between gap-4">
            <h2 className="text-[24px] leading-[32px] font-bold sm:text-h2">{t('car.similarTitle')}</h2>
            <Button to="/cars" variant="outline" className="h-10 px-4 text-small sm:h-12 sm:w-[176px] sm:text-body">{t('common.allCars')}</Button>
          </div>
          <div className="mt-6 grid gap-6 sm:mt-[30px] md:grid-cols-2 lg:grid-cols-3 lg:gap-[43px]">
            {(similar ?? []).map((c) => (
              <CarCard key={c.id} car={c} />
            ))}
          </div>
          <p className="mt-[18px] text-small text-muted">{t('car.similarHint')}</p>
        </div>
      </section>
    </>
  )
}

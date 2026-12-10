import { Link, useNavigate } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import type { Car } from '@/types'
import { sar, num } from '@/lib/format'
import { useCompare } from '@/context/CompareContext'

/** "Nawaf / Vehicle card" component (full-bleed showroom photo + dark details body). */
export default function CarCard({ car, className = '' }: { car: Car; className?: string }) {
  const { t } = useTranslation()
  const { has, toggle } = useCompare()
  const navigate = useNavigate()
  const inCompare = has(car.id)

  return (
    <article
      className={`group flex min-h-[450px] flex-col overflow-hidden rounded-2xl border border-ink-2 bg-ink shadow-sm transition-all duration-300 hover:-translate-y-0.5 hover:border-gold/50 hover:shadow-xl ${className}`}
    >
      {/* Full-bleed Showroom Photo */}
      <Link to={`/cars/${car.id}`} className="relative block h-[215px] w-full overflow-hidden bg-ink-2 sm:h-[232px]">
        <img
          src={car.image}
          alt={`${car.brand} ${car.model}`}
          loading="lazy"
          className="h-full w-full object-cover object-center transition-transform duration-500 group-hover:scale-105"
        />
        <div className="pointer-events-none absolute inset-x-0 bottom-0 h-14 bg-gradient-to-t from-ink to-transparent" />

        {(car.isNew || car.categoryLabel) && (
          <div className="pointer-events-none absolute inset-x-3 top-3 z-10 flex items-center justify-between gap-2">
            {car.isNew ? (
              <span className="rounded-full border border-gold/40 bg-ink/85 px-3 py-1 text-tiny font-bold text-gold backdrop-blur-xs">
                {t('common.newArrival')}
              </span>
            ) : (
              <span />
            )}
            {car.categoryLabel && (
              <span className="rounded-full bg-black/55 px-2.5 py-1 text-tiny font-medium text-white/90 backdrop-blur-xs">
                {car.categoryLabel}
              </span>
            )}
          </div>
        )}
      </Link>

      {/* Dark Details & Title Section */}
      <div className="flex flex-1 flex-col bg-ink px-5 pt-2.5 pb-5">
        <Link to={`/cars/${car.id}`} className="block">
          <p className="truncate text-tiny font-semibold text-gold">
            {car.brand} · {car.year}
          </p>
          <h3 className="mt-1 truncate text-[20px] leading-[28px] font-bold text-white transition-colors group-hover:text-gold">
            {car.model}
          </h3>
          <p className="mt-2 truncate text-tiny font-medium text-silver">
            {car.fuelLabel}&nbsp;&nbsp; · &nbsp;&nbsp;{t('common.seats', { count: car.seats })}&nbsp;&nbsp; · &nbsp;&nbsp;{car.transmissionLabel}
          </p>
        </Link>

        <div className="my-3.5 h-px bg-ink-2" />

        <div className="flex items-end justify-between gap-3">
          <div>
            <p className="text-tiny font-medium text-silver">{t('common.monthly')}</p>
            <p className="mt-0.5 text-h3 font-bold text-gold">{sar(car.monthlyPrice)}</p>
          </div>
          <div className="text-end">
            <p className="text-tiny font-medium text-silver">{t('common.cash')}</p>
            <p className="mt-0.5 text-lead font-bold text-white">{sar(car.cashPrice)}</p>
          </div>
        </div>

        <div className="mt-auto flex gap-3 pt-4">
          <button
            type="button"
            onClick={() => navigate(`/request-car?car=${encodeURIComponent(car.id)}`)}
            className="h-[44px] flex-1 rounded-lg bg-gold px-3 text-small font-bold whitespace-nowrap text-ink transition hover:bg-[#d4c49d] sm:text-body"
          >
            {t('common.requestNow')}
          </button>
          <button
            type="button"
            onClick={() => toggle(car.id)}
            aria-pressed={inCompare}
            title={num(car.cashPrice)}
            className={`h-[44px] flex-1 rounded-lg border px-3 text-small font-bold whitespace-nowrap transition sm:text-body ${
              inCompare ? 'border-gold bg-gold/10 text-gold' : 'border-ink-2 text-gold hover:bg-ink-2/50'
            }`}
          >
            {inCompare ? t('common.inCompare') : t('common.addToCompare')}
          </button>
        </div>
      </div>
    </article>
  )
}

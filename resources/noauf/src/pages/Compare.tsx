import { Fragment, useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useTranslation } from 'react-i18next'
import type { Car } from '@/types'
import Button from '@/components/ui/Button'
import Icon from '@/components/ui/Icon'
import Skeleton from '@/components/ui/Skeleton'
import { useCarPool } from '@/hooks/useCarPool'
import { useCompare } from '@/context/CompareContext'
import { num, sar } from '@/lib/format'

export default function Compare() {
  const { t, i18n } = useTranslation()
  const isEn = i18n.language === 'en'
  const { ids, set, clear } = useCompare()
  const { cars: all, loading } = useCarPool(ids)

  // Keep independent two-slot state so picking slot 2 first doesn't jump to slot 1,
  // and empty slots remain empty when the customer hasn't selected anything.
  const [slotIds, setSlotIds] = useState<[string, string]>(() => [ids[0] ?? '', ids[1] ?? ''])

  // Sync slotIds if CompareContext changes externally (e.g. from CarCard or CarDetails),
  // while preserving independent empty positions and removing stale/deleted IDs once loaded.
  useEffect(() => {
    setSlotIds((prev) => {
      const uniqueIds = Array.from(new Set(ids)).slice(0, 2)
      const validIds = !loading && all.length > 0 ? uniqueIds.filter((id) => all.some((c) => c.id === id)) : uniqueIds

      if (!loading && all.length > 0 && validIds.length !== ids.length) {
        set(validIds)
      }

      if (validIds.length === 0) return ['', '']
      if (validIds.length === 1) {
        if (prev[1] === validIds[0] && !prev[0]) return ['', validIds[0]]
        return [validIds[0], '']
      }
      return [validIds[0], validIds[1]]
    })
  }, [ids, loading, all, set])

  const slots: (Car | undefined)[] = slotIds.map((slotId) => (slotId ? all.find((c) => c.id === slotId) : undefined))
  const [a, b] = slots

  const choose = (i: 0 | 1, id: string) => {
    if (!id) return
    const otherIndex = i === 0 ? 1 : 0
    const next: [string, string] = [...slotIds] as [string, string]
    // Prevent selecting the same car in both slots
    if (next[otherIndex] === id) {
      next[otherIndex] = ''
    }
    next[i] = id
    setSlotIds(next)
    set(next.filter(Boolean))
  }

  const remove = (i: 0 | 1) => {
    const next: [string, string] = [...slotIds] as [string, string]
    next[i] = ''
    setSlotIds(next)
    set(next.filter(Boolean))
  }

  const clearAll = () => {
    setSlotIds(['', ''])
    clear()
  }

  return (
    <>
      <section className="bg-ink">
        <div className="container-x pt-7 pb-8 sm:pt-[34px]">
          <p className="text-small text-gold">
            <Link to="/cars" className="hover:underline">{t('nav.cars')}</Link> / {t('footer.compareCars')}
          </p>
          <div className="mt-6 flex flex-wrap items-end justify-between gap-4 sm:mt-9">
            <div>
              <h1 className="text-[32px] leading-[42px] font-extrabold text-white sm:text-[40px] sm:leading-[52px] md:text-display md:leading-[76px]">
                {t('compare.title')}
              </h1>
              <p className="mt-3 text-small text-gold">{t('compare.subtitle')}</p>
            </div>
            {(a || b) && (
              <button
                type="button"
                onClick={clearAll}
                className="rounded-lg border border-ink-2 px-4 py-2 text-small font-bold text-silver transition hover:border-gold hover:text-gold"
              >
                {isEn ? 'Clear selection' : 'مسح الاختيار'}
              </button>
            )}
          </div>
        </div>
      </section>

      {/* Selectors */}
      <section className="bg-cream py-8 pb-12 sm:py-10 sm:pb-16">
        <div className="container-x">
          <div className="mx-auto grid max-w-[960px] gap-6 md:grid-cols-2 md:gap-12 lg:gap-16">
            {loading
              ? [0, 1].map((i) => <Skeleton key={i} className="h-[380px] rounded-2xl" />)
              : ([0, 1] as const).map((i) => {
                  const otherId = slotIds[i === 0 ? 1 : 0]
                  const options = all.filter((c) => c.id !== otherId)
                  return (
                    <SelectorCard
                      key={i}
                      index={i}
                      car={slots[i]}
                      options={options}
                      onChoose={(id) => choose(i, id)}
                      onRemove={() => remove(i)}
                    />
                  )
                })}
          </div>
        </div>
      </section>

      {a && b ? (
        <Comparison a={a} b={b} />
      ) : (
        !loading && (
          <div className="bg-cream px-4 pb-20 text-center">
            <p className="mx-auto max-w-md rounded-xl border border-line bg-white px-6 py-5 text-body font-medium text-muted">
              {t('compare.pick')}
            </p>
          </div>
        )
      )}
    </>
  )
}

function SelectorCard({
  index,
  car,
  options,
  onChoose,
  onRemove,
}: {
  index: 0 | 1
  car?: Car
  options: Car[]
  onChoose: (id: string) => void
  onRemove: () => void
}) {
  const { t } = useTranslation()
  const picker = (label: string, cls: string) => (
    <label className={`relative flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-line text-body font-bold transition hover:border-gold hover:bg-sand/60 ${cls}`}>
      <span>{label}</span>
      <Icon name="chevron-down" size={16} className="text-muted" />
      <select
        value={car?.id ?? ''}
        onChange={(e) => {
          if (e.target.value) onChoose(e.target.value)
        }}
        className="absolute inset-0 cursor-pointer opacity-0"
        aria-label={label}
      >
        <option value="" disabled>
          {t('compare.choose')}
        </option>
        {options.map((c) => (
          <option key={c.id} value={c.id}>
            {c.brand} {c.model} ({c.year})
          </option>
        ))}
      </select>
    </label>
  )

  return (
    <div className="flex flex-col rounded-2xl border border-line bg-white px-4 pt-5 pb-4 shadow-xs">
      <div className="flex items-center justify-between px-2 text-tiny font-medium text-muted">
        <span>{index === 0 ? t('compare.first') : t('compare.second')}</span>
        {car && (
          <button type="button" onClick={onRemove} className="font-bold text-bronze hover:text-ink">
            {t('common.remove')}
          </button>
        )}
      </div>
      <div
        className={`relative mt-4 flex aspect-[4/3] w-full items-center justify-center overflow-hidden rounded-xl ${
          car ? 'bg-ink-2' : 'border border-dashed border-line bg-sand/50'
        }`}
      >
        {car ? (
          <>
            <img
              src={car.image}
              alt=""
              aria-hidden="true"
              className="pointer-events-none absolute inset-0 size-full scale-110 object-cover opacity-35 blur-xl"
            />
            <img src={car.image} alt={car.model} className="relative z-10 max-h-full max-w-full object-contain" />
          </>
        ) : (
          <Icon name="compare" size={44} className="text-line" />
        )}
      </div>
      {car ? (
        <div className="px-2">
          <p className="mt-3 text-tiny font-medium text-bronze">
            {car.brand} · {car.year}
          </p>
          <p className="mt-1.5 truncate text-h3 font-bold text-ink">{car.model}</p>
          <p className="mt-1.5 text-tiny font-medium text-muted">
            <bdi>{car.horsepower} HP</bdi>&nbsp;&nbsp; · &nbsp;&nbsp;{car.fuelLabel}&nbsp;&nbsp; · &nbsp;&nbsp;{t('common.seats', { count: car.seats })}
          </p>
          {picker(t('compare.change'), 'mt-3.5 h-10')}
        </div>
      ) : (
        <div className="px-2 pt-5">{picker(t('compare.choose'), 'h-12')}</div>
      )}
    </div>
  )
}

type Row = { label: string; a: string; b: string; win?: 'a' | 'b' }

function Comparison({ a, b }: { a: Car; b: Car }) {
  const { t } = useTranslation()
  const name = (c: Car) => `${c.brand} ${c.model}`
  const lower = (x: number, y: number): 'a' | 'b' | undefined => (x === y ? undefined : x < y ? 'a' : 'b')
  const higher = (x: number, y: number): 'a' | 'b' | undefined => (x === y ? undefined : x > y ? 'a' : 'b')
  const pick = (w: 'a' | 'b' | undefined) => (w === 'a' ? a : w === 'b' ? b : undefined)

  const diffs = [
    { v: num(Math.abs(a.cashPrice - b.cashPrice)), l: t('compare.lessCash'), w: pick(lower(a.cashPrice, b.cashPrice)) },
    { v: num(Math.abs(a.monthlyPrice - b.monthlyPrice)), l: t('compare.lessMonthly'), w: pick(lower(a.monthlyPrice, b.monthlyPrice)) },
    { v: `${Math.abs(a.horsepower - b.horsepower)} HP`, l: t('compare.morePower'), w: pick(higher(a.horsepower, b.horsepower)) },
    { v: String(Math.abs(a.seats - b.seats)), l: t('compare.moreSeats'), w: pick(higher(a.seats, b.seats)) },
  ].filter((d) => d.w)

  const groups: { title: string; rows: Row[] }[] = [
    {
      title: t('compare.groupCost'),
      rows: [
        { label: t('compare.rowCash'), a: num(a.cashPrice), b: num(b.cashPrice), win: lower(a.cashPrice, b.cashPrice) },
        { label: t('compare.rowMonthly'), a: num(a.monthlyPrice), b: num(b.monthlyPrice), win: lower(a.monthlyPrice, b.monthlyPrice) },
      ],
    },
    {
      title: t('compare.groupEngine'),
      rows: [
        { label: t('compare.rowEngine'), a: a.engine, b: b.engine },
        { label: t('compare.rowPower'), a: `${a.horsepower} HP`, b: `${b.horsepower} HP`, win: higher(a.horsepower, b.horsepower) },
      ],
    },
    {
      title: t('compare.groupSpace'),
      rows: [
        { label: t('compare.rowCategory'), a: a.categoryLabel, b: b.categoryLabel },
        { label: t('compare.rowSeats'), a: t('common.seats', { count: a.seats }), b: t('common.seats', { count: b.seats }), win: higher(a.seats, b.seats) },
        { label: t('compare.rowFuel'), a: a.fuelLabel, b: b.fuelLabel },
        { label: t('compare.rowTransmission'), a: a.transmissionLabel, b: b.transmissionLabel },
      ],
    },
    {
      title: t('compare.groupData'),
      rows: [
        { label: t('compare.rowBrand'), a: a.brand, b: b.brand },
        { label: t('compare.rowYear'), a: String(a.year), b: String(b.year) },
        { label: t('compare.rowAvailability'), a: a.available ? t('common.available') : t('common.unavailable'), b: b.available ? t('common.available') : t('common.unavailable') },
      ],
    },
  ]

  const cell = (v: string, win: boolean) => (
    <div className="flex items-center justify-center p-2">
      <span className={`flex h-12 w-full items-center justify-center rounded-lg text-center text-small font-bold sm:text-body ${win ? 'bg-sand text-bronze' : ''}`}><bdi>{v}</bdi></span>
    </div>
  )

  let rowIndex = 0
  return (
    <>
      {/* Differences */}
      <section className="bg-cream pb-[60px]">
        <div className="container-x">
          <div className="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
            <h2 className="text-h2 font-bold">{t('compare.diffTitle')}</h2>
            <p className="text-small text-muted">{t('compare.diffSubtitle')}</p>
          </div>
          <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:mt-[42px] lg:grid-cols-4 lg:gap-6">
            {diffs.map((d, i) => (
              <div key={i} className="rounded-2xl bg-ink px-6 pt-6 pb-7">
                <p className="text-h1 font-extrabold text-gold"><bdi>{d.v}</bdi></p>
                <p className="mt-2.5 text-small text-white">{d.l}</p>
                <p className="mt-6 text-tiny font-medium text-silver">{name(d.w!)}</p>
              </div>
            ))}
          </div>
        </div>
      </section>

      {/* Matrix */}
      <section className="bg-white pt-9 pb-5">
        <div className="container-x">
          <h2 className="text-h2 font-bold">{t('compare.detailTitle')}</h2>
          <div className="overflow-x-auto">
            <div className="min-w-[540px] sm:min-w-[640px]">
              <div className="mt-[30px] grid grid-cols-[160px_1fr_1fr] items-end pb-4 sm:grid-cols-[220px_1fr_1fr]">
                <p className="text-body font-bold">{t('compare.criterion')}</p>
                {[a, b].map((c, i) => (
                  <div key={c.id} className="px-2 text-center">
                    <p className="text-small text-muted">{i === 0 ? t('compare.firstAlt') : t('compare.second')}</p>
                    <p className="mt-1.5 truncate text-small font-bold sm:text-body">{name(c)}</p>
                  </div>
                ))}
              </div>
              <div className="overflow-hidden rounded-2xl border border-line">
                {groups.map((g, gi) => (
                  <Fragment key={g.title}>
                    <div className="flex h-11 items-center justify-between bg-sand px-4 ps-4 pe-6">
                      <p className="text-body font-bold">{g.title}</p>
                      <p className="text-tiny font-medium text-bronze">{String(gi + 1).padStart(2, '0')}</p>
                    </div>
                    {g.rows.map((r) => {
                      const odd = rowIndex++ % 2 === 1
                      return (
                        <div key={r.label} className={`grid min-h-16 grid-cols-[160px_1fr_1fr] border-b border-line last:border-b-0 sm:grid-cols-[220px_1fr_1fr] ${odd ? 'bg-cream' : 'bg-white'}`}>
                          <p className="flex items-center border-e border-line px-3 text-tiny text-muted sm:px-4 sm:text-small">{r.label}</p>
                          <div className="border-e border-line">{cell(r.a, r.win === 'a')}</div>
                          {cell(r.b, r.win === 'b')}
                        </div>
                      )
                    })}
                  </Fragment>
                ))}
              </div>
            </div>
          </div>
          <p className="mt-6 text-small text-muted">{t('compare.note1')}</p>
          <p className="mt-3.5 text-tiny font-medium text-muted">{t('compare.note2')}</p>
        </div>
      </section>

      {/* Decision actions */}
      <section className="bg-cream pt-7 pb-[22px]">
        <div className="container-x">
          <h2 className="text-h2 font-bold">{t('compare.nextTitle')}</h2>
          <div className="mt-9 grid gap-8 md:grid-cols-2">
            {[a, b].map((c) => (
              <div key={c.id} className="rounded-2xl bg-ink px-6 pt-5 pb-6">
                <p className="text-h3 font-bold text-white">{name(c)}</p>
                <div className="mt-[18px] flex justify-between gap-4">
                  <div>
                    <p className="text-tiny font-medium text-silver">{t('common.cash')}</p>
                    <p className="mt-2 text-h3 font-bold text-white">{sar(c.cashPrice)}</p>
                  </div>
                  <div className="text-end">
                    <p className="text-tiny font-medium text-silver">{t('compare.fromMonthly')}</p>
                    <p className="mt-2 text-h3 font-bold text-gold">{sar(c.monthlyPrice)}</p>
                  </div>
                </div>
                <div className="mt-5 grid grid-cols-2 gap-3 sm:gap-6">
                  <Button to={`/request-car?car=${encodeURIComponent(c.id)}`} className="h-[46px] px-3 text-small sm:text-body">{t('compare.requestNow')}</Button>
                  <Button to={`/cars/${encodeURIComponent(c.id)}`} variant="outline-dark" className="h-[46px] px-3 text-small sm:text-body">{t('compare.details')}</Button>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>
    </>
  )
}

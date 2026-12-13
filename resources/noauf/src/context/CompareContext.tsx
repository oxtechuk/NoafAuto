import { createContext, useCallback, useContext, useEffect, useState, type ReactNode } from 'react'

/** Up to two unique car ids selected for comparison, persisted in localStorage. */
type Ctx = {
  ids: string[]
  toggle: (id: string) => void
  has: (id: string) => boolean
  set: (ids: string[]) => void
  clear: () => void
}

const CompareContext = createContext<Ctx | null>(null)
const KEY = 'compare'

function sanitizeIds(list: unknown): string[] {
  if (!Array.isArray(list)) return []
  return Array.from(new Set(list.filter((x): x is string => typeof x === 'string' && x.trim().length > 0))).slice(0, 2)
}

export function CompareProvider({ children }: { children: ReactNode }) {
  const [ids, setIdsState] = useState<string[]>(() => {
    try {
      return sanitizeIds(JSON.parse(localStorage.getItem(KEY) ?? '[]'))
    } catch {
      return []
    }
  })

  useEffect(() => {
    try {
      localStorage.setItem(KEY, JSON.stringify(ids))
    } catch {
      /* storage unavailable */
    }
  }, [ids])

  const set = useCallback((next: string[]) => {
    setIdsState(sanitizeIds(next))
  }, [])

  const clear = useCallback(() => {
    setIdsState([])
  }, [])

  const toggle = useCallback(
    (id: string) =>
      setIdsState((cur) => {
        const clean = sanitizeIds(cur)
        return clean.includes(id) ? clean.filter((x) => x !== id) : [...clean, id].slice(-2)
      }),
    [],
  )

  return (
    <CompareContext.Provider value={{ ids, toggle, has: (id) => ids.includes(id), set, clear }}>
      {children}
    </CompareContext.Provider>
  )
}

export function useCompare() {
  const ctx = useContext(CompareContext)
  if (!ctx) throw new Error('useCompare must be used inside CompareProvider')
  return ctx
}

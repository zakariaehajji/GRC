import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from 'react'
import { getFieldDict, type FieldDict, type FieldLocale, tf } from '@/i18n/field'

type Ctx = {
  locale: FieldLocale
  setLocale: (locale: FieldLocale) => void
  t: FieldDict
  tr: (key: string, vars?: Record<string, string | number>) => string
  dir: 'ltr' | 'rtl'
}

const FieldLocaleContext = createContext<Ctx | undefined>(undefined)
const STORAGE_KEY = 'grc_field_locale'

export function FieldLocaleProvider({ children }: { children: ReactNode }) {
  const [locale, setLocaleState] = useState<FieldLocale>(() => {
    const saved = localStorage.getItem(STORAGE_KEY)
    return saved === 'ar' || saved === 'fr' ? saved : 'fr'
  })

  const setLocale = useCallback((next: FieldLocale) => {
    setLocaleState(next)
    localStorage.setItem(STORAGE_KEY, next)
  }, [])

  useEffect(() => {
    document.documentElement.lang = locale
  }, [locale])

  const value = useMemo<Ctx>(
    () => ({
      locale,
      setLocale,
      t: getFieldDict(locale),
      tr: (key, vars) => tf(locale, key, vars),
      dir: locale === 'ar' ? 'rtl' : 'ltr',
    }),
    [locale, setLocale],
  )

  return <FieldLocaleContext.Provider value={value}>{children}</FieldLocaleContext.Provider>
}

export function useFieldLocale() {
  const ctx = useContext(FieldLocaleContext)
  if (!ctx) throw new Error('useFieldLocale must be used within FieldLocaleProvider')
  return ctx
}

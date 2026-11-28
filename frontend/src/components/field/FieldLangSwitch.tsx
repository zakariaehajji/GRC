import { fieldLocales } from '@/i18n/field'
import { useFieldLocale } from '@/context/FieldLocaleContext'

export function FieldLangSwitch({
  className = '',
  tone = 'dark',
}: {
  className?: string
  tone?: 'dark' | 'light'
}) {
  const { locale, setLocale, t } = useFieldLocale()
  const shell =
    tone === 'dark'
      ? 'border-white/20 bg-black/20'
      : 'border-slate-300 bg-slate-100'
  const idle = tone === 'dark' ? 'text-white/80 hover:bg-white/10' : 'text-slate-700 hover:bg-white'
  const active = tone === 'dark' ? 'bg-white text-slate-900' : 'bg-accent text-white'

  return (
    <div className={`inline-flex items-center gap-1 rounded-full border p-1 ${shell} ${className}`}>
      <span className="sr-only">{t.language}</span>
      {fieldLocales.map((item) => (
        <button
          key={item.code}
          type="button"
          onClick={() => setLocale(item.code)}
          className={`rounded-full px-2.5 py-1 text-xs font-semibold transition ${
            locale === item.code ? active : idle
          }`}
          aria-pressed={locale === item.code}
        >
          {item.short}
        </button>
      ))}
    </div>
  )
}

import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { ArrowLeft } from 'lucide-react'
import { useFieldLocale } from '@/context/FieldLocaleContext'
import { FieldLangSwitch } from '@/components/field/FieldLangSwitch'
import { fieldApi } from '@/lib/api'
import { apiErrorMessage } from '@/lib/errors'
import { Spinner } from '@/components/ui/Spinner'

export function FieldRemainingPage() {
  const { locale, t, tr, dir } = useFieldLocale()
  const { data, isLoading, isError, error } = useQuery({
    queryKey: ['field-remaining', locale],
    queryFn: () => fieldApi.remaining(locale),
  })

  if (isLoading) return <div className="p-8"><Spinner /></div>
  if (isError) {
    return <div className="p-6 text-sm text-red-600">{apiErrorMessage(error)}</div>
  }

  return (
    <div className="mx-auto min-h-dvh max-w-lg bg-slate-50 px-4 py-4 dark:bg-slate-950">
      <div className="mb-3 flex items-center justify-between gap-2">
        <Link to="/field" className="inline-flex items-center gap-1 text-sm text-accent">
          <ArrowLeft className={`h-4 w-4 ${dir === 'rtl' ? 'rotate-180' : ''}`} /> {t.today}
        </Link>
        <FieldLangSwitch tone="light" />
      </div>
      <h1 className="text-xl font-semibold">{t.remainingTitle}</h1>
      <p className="mt-1 text-sm text-neutral">
        {tr('remainingIntro', { day: data?.current_day ?? 1, max: data?.max_day ?? 7 })}
      </p>

      <div className="mt-4 rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
        <div className="text-3xl font-semibold">{data?.open_count ?? 0}</div>
        <div className="text-xs uppercase tracking-wide text-neutral">{t.openTasks}</div>
        {data?.ready_to_advance && (
          <div className="mt-2 text-sm text-emerald-700">{t.dayComplete}</div>
        )}
      </div>

      {(data?.system_inputs_still_needed?.length ?? 0) > 0 && (
        <section className="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-800 dark:bg-amber-950/30">
          <h2 className="text-xs font-semibold uppercase tracking-wide">{t.systemStillNeeded}</h2>
          <ul className="mt-2 list-disc space-y-1 ps-5 text-sm">
            {data?.system_inputs_still_needed?.map((item: string) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
        </section>
      )}

      <div className="mt-4 space-y-3">
        {data?.by_role?.map((group: any) => (
          <section key={group.role} className="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
            <h2 className="font-medium">{group.role_label}</h2>
            <p className="text-xs text-neutral">
              {group.count} {t.open}
            </p>
            <ul className="mt-2 space-y-2">
              {group.tasks.map((task: any) => (
                <li key={task.id}>
                  <Link to={`/field/tasks/${task.id}`} className="text-sm text-accent">
                    {t.day} {task.day_number} · {task.title}
                  </Link>
                  <div className="text-xs text-neutral">
                    {tr(`status.${task.status}`)} · {task.module_target}
                  </div>
                </li>
              ))}
            </ul>
          </section>
        ))}
      </div>
    </div>
  )
}

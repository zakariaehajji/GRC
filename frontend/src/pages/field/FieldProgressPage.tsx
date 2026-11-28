import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { ArrowLeft } from 'lucide-react'
import { useFieldLocale } from '@/context/FieldLocaleContext'
import { FieldLangSwitch } from '@/components/field/FieldLangSwitch'
import { fieldApi } from '@/lib/api'
import { apiErrorMessage } from '@/lib/errors'
import { Button } from '@/components/ui/Button'
import { Spinner } from '@/components/ui/Spinner'

export function FieldProgressPage() {
  const qc = useQueryClient()
  const { locale, t, tr, dir } = useFieldLocale()
  const { data, isLoading, isError, error } = useQuery({
    queryKey: ['field-progress', locale],
    queryFn: () => fieldApi.progress(locale),
  })

  const advance = useMutation({
    mutationFn: () => fieldApi.advanceDay(locale),
    onSuccess: (res) => {
      toast.success(res.message || t.advanced)
      void qc.invalidateQueries({ queryKey: ['field-progress'] })
      void qc.invalidateQueries({ queryKey: ['field-today'] })
      void qc.invalidateQueries({ queryKey: ['field-remaining'] })
      void qc.invalidateQueries({ queryKey: ['field-stage-report'] })
    },
    onError: (err) => toast.error(apiErrorMessage(err, t.cannotAdvance)),
  })

  if (isLoading) return <div className="p-8"><Spinner /></div>
  if (isError) return <div className="p-6 text-sm text-red-600">{apiErrorMessage(error)}</div>

  return (
    <div className="mx-auto min-h-dvh max-w-lg bg-slate-50 px-4 py-4 dark:bg-slate-950">
      <div className="mb-3 flex items-center justify-between gap-2">
        <Link to="/field" className="inline-flex items-center gap-1 text-sm text-accent">
          <ArrowLeft className={`h-4 w-4 ${dir === 'rtl' ? 'rotate-180' : ''}`} /> {t.today}
        </Link>
        <FieldLangSwitch tone="light" />
      </div>
      <h1 className="text-xl font-semibold">
        {tr('teamBoardTitle', { day: data?.state?.current_day ?? 1 })}
      </h1>
      <p className="mt-1 text-sm text-neutral">{t.teamBoardIntro}</p>

      <div className="mt-4 grid grid-cols-4 gap-2 text-center">
        {(['todo', 'in_progress', 'done', 'blocked'] as const).map((key) => (
          <div key={key} className="rounded-xl bg-white p-3 shadow-sm dark:bg-slate-900">
            <div className="text-lg font-semibold">{data?.summary?.[key] ?? 0}</div>
            <div className="text-[10px] uppercase text-neutral">{tr(`status.${key}`)}</div>
          </div>
        ))}
      </div>

      <div className="mt-4 space-y-2">
        {data?.tasks?.map((task: any) => (
          <Link
            key={task.id}
            to={`/field/tasks/${task.id}`}
            className="block rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-slate-800 dark:bg-slate-900"
          >
            <div className="font-medium">{task.title}</div>
            <div className="text-xs text-neutral">
              {task.role_label || tr(`roles.${task.field_role}`)} · {tr(`status.${task.status}`)} ·{' '}
              {task.assignee?.name?.split('—')[0]}
            </div>
          </Link>
        ))}
      </div>

      <div className="mt-6 space-y-2">
        <Link to="/field/report">
          <Button variant="secondary" className="w-full">{t.stageReport}</Button>
        </Link>
        <Button
          className="w-full"
          disabled={advance.isPending || !data?.remaining?.ready_to_advance}
          onClick={() => advance.mutate()}
        >
          {data?.remaining?.ready_to_advance ? t.advanceDay : t.finishToAdvance}
        </Button>
        <p className="text-center text-[11px] text-neutral">{t.proHint}</p>
        <Link to="/field/remaining" className="block text-center text-sm text-accent">
          {t.viewRemaining}
        </Link>
      </div>
    </div>
  )
}

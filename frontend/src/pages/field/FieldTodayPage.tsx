import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { CheckCircle2, Circle, Clock3, FileText, LogOut, Shield } from 'lucide-react'
import { useAuth } from '@/context/AuthContext'
import { useFieldLocale } from '@/context/FieldLocaleContext'
import { FieldLangSwitch } from '@/components/field/FieldLangSwitch'
import { fieldApi } from '@/lib/api'
import { apiErrorMessage } from '@/lib/errors'
import { Button } from '@/components/ui/Button'
import { Spinner } from '@/components/ui/Spinner'

function statusIcon(status: string) {
  if (status === 'done') return <CheckCircle2 className="h-5 w-5 text-emerald-600" />
  if (status === 'in_progress') return <Clock3 className="h-5 w-5 text-amber-600" />
  return <Circle className="h-5 w-5 text-slate-400" />
}

export function FieldTodayPage() {
  const { user, logout } = useAuth()
  const { locale, t } = useFieldLocale()
  const { data, isLoading, isError, error, refetch } = useQuery({
    queryKey: ['field-today', locale],
    queryFn: () => fieldApi.today(locale),
  })

  if (isLoading) return <div className="p-8"><Spinner /></div>
  if (isError) {
    return (
      <div className="mx-auto max-w-lg space-y-3 p-6">
        <p className="text-sm text-red-600">{apiErrorMessage(error, t.loadTodayFailed)}</p>
        <Button onClick={() => void refetch()}>{t.retry}</Button>
      </div>
    )
  }

  const tasks = data?.tasks ?? []
  const done = tasks.filter((task: { status: string }) => task.status === 'done').length
  const day = Number(data?.day || 1)

  return (
    <div className="mx-auto min-h-dvh max-w-lg bg-[#eef2f7] pb-24">
      <header className="relative overflow-hidden border-b border-white/10 bg-[#0f1c33] px-4 pt-4 pb-5 text-white">
        <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(37,99,235,0.35),transparent_45%)]" />
        <div className="relative flex items-start justify-between gap-3">
          <div>
            <div className="text-[11px] font-semibold tracking-[0.18em] text-sky-300 uppercase">
              {t.day} {day} / 7
            </div>
            <h1 className="font-display mt-1 text-xl font-semibold">{data?.role_label}</h1>
            <p className="mt-1 text-xs text-slate-300">
              {data?.engagement?.client} · {data?.engagement?.reference}
            </p>
          </div>
          <div className="flex flex-col items-end gap-2">
            <FieldLangSwitch />
            <Button variant="ghost" size="sm" className="text-white hover:bg-white/10" onClick={() => void logout()}>
              <LogOut className="h-4 w-4" />
            </Button>
          </div>
        </div>

        <div className="relative mt-4 flex gap-1.5">
          {Array.from({ length: 7 }, (_, i) => {
            const n = i + 1
            const active = n === day
            const past = n < day
            return (
              <div
                key={n}
                className={`h-1.5 flex-1 rounded-full ${
                  active ? 'bg-sky-400' : past ? 'bg-emerald-400/80' : 'bg-white/20'
                }`}
                title={`${t.day} ${n}`}
              />
            )
          })}
        </div>

        <div className="relative mt-4 flex flex-wrap gap-2 text-xs">
          <span className="rounded-full bg-white/10 px-2.5 py-1 backdrop-blur">
            {done}/{tasks.length} {t.doneCount}
          </span>
          <span className="rounded-full bg-white/10 px-2.5 py-1 backdrop-blur">
            {user?.name?.split('—')[0]}
          </span>
        </div>
        <p className="relative mt-3 text-[11px] text-slate-300">{t.proHint}</p>
      </header>

      <main className="space-y-3 px-4 py-4">
        {tasks.length === 0 ? (
          <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-neutral">
            {t.noTasks}
          </div>
        ) : (
          tasks.map((task: any) => (
            <Link
              key={task.id}
              to={`/field/tasks/${task.id}`}
              className="block rounded-2xl border border-slate-200/80 bg-white p-4 shadow-[0_10px_30px_rgba(15,23,42,0.06)] transition hover:-translate-y-0.5 hover:shadow-[0_16px_40px_rgba(15,23,42,0.1)]"
            >
              <div className="flex items-start gap-3">
                {statusIcon(task.status)}
                <div className="min-w-0 flex-1">
                  <div className="font-medium text-slate-900">{task.title}</div>
                  <div className="mt-1 text-xs text-neutral">
                    ~{task.estimated_minutes} {t.min} · {task.module_target || 'field'} · {task.proofs_count || 0}{' '}
                    {t.proofs}
                  </div>
                  <p className="mt-2 line-clamp-2 text-sm text-slate-600">{task.objective}</p>
                </div>
              </div>
            </Link>
          ))
        )}

        <div className="grid grid-cols-2 gap-2 pt-1">
          <Link to="/field/remaining">
            <Button variant="secondary" className="w-full">{t.stillNeeded}</Button>
          </Link>
          <Link to="/field/report">
            <Button className="w-full">
              <FileText className="h-4 w-4" />
              {t.stageReport}
            </Button>
          </Link>
        </div>
        {data?.role === 'project_manager' && (
          <Link to="/field/progress">
            <Button variant="secondary" className="w-full">
              <Shield className="h-4 w-4" />
              {t.teamBoard}
            </Button>
          </Link>
        )}
      </main>
    </div>
  )
}

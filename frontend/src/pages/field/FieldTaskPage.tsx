import { useMemo, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { ArrowLeft, Camera, CheckCircle2 } from 'lucide-react'
import { useFieldLocale } from '@/context/FieldLocaleContext'
import { FieldLangSwitch } from '@/components/field/FieldLangSwitch'
import { fieldApi } from '@/lib/api'
import { apiErrorMessage } from '@/lib/errors'
import { Button } from '@/components/ui/Button'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'

export function FieldTaskPage() {
  const { taskId } = useParams()
  const qc = useQueryClient()
  const { locale, t, dir } = useFieldLocale()
  const [notes, setNotes] = useState('')
  const [proofLabel, setProofLabel] = useState('')

  const { data: task, isLoading, isError, error } = useQuery({
    queryKey: ['field-task', taskId, locale],
    queryFn: () => fieldApi.task(taskId!, locale),
    enabled: Boolean(taskId),
  })

  const checklist = useMemo(() => (task?.checklist as string[]) || [], [task])
  const progress = useMemo(
    () => (task?.checklist_progress as Record<string, boolean>) || {},
    [task],
  )

  const start = useMutation({
    mutationFn: () => fieldApi.start(taskId!),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['field-task', taskId] })
      void qc.invalidateQueries({ queryKey: ['field-today'] })
    },
  })

  const saveChecklist = useMutation({
    mutationFn: (next: Record<string, boolean>) => fieldApi.updateChecklist(taskId!, next),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['field-task', taskId] })
    },
    onError: (err) => toast.error(apiErrorMessage(err)),
  })

  const upload = useMutation({
    mutationFn: async (file: File) => {
      const form = new FormData()
      form.append('file', file)
      if (proofLabel) form.append('label', proofLabel)
      if (notes) form.append('notes', notes)
      return fieldApi.uploadProof(taskId!, form)
    },
    onSuccess: () => {
      toast.success(t.proofUploaded)
      setProofLabel('')
      void qc.invalidateQueries({ queryKey: ['field-task', taskId] })
      void qc.invalidateQueries({ queryKey: ['field-today'] })
    },
    onError: (err) => toast.error(apiErrorMessage(err, t.uploadFailed)),
  })

  const complete = useMutation({
    mutationFn: () =>
      fieldApi.complete(taskId!, {
        completion_notes: notes || undefined,
        checklist_progress: progress,
      }),
    onSuccess: () => {
      toast.success(t.taskCompleted)
      void qc.invalidateQueries({ queryKey: ['field-task', taskId] })
      void qc.invalidateQueries({ queryKey: ['field-today'] })
    },
    onError: (err) => toast.error(apiErrorMessage(err, t.cannotComplete)),
  })

  if (isLoading) return <div className="p-8"><Spinner /></div>
  if (isError || !task) {
    return <div className="p-6 text-sm text-red-600">{apiErrorMessage(error, t.taskNotFound)}</div>
  }

  const toggleItem = (index: number) => {
    const next = { ...progress, [String(index)]: !progress[String(index)] }
    saveChecklist.mutate(next)
  }

  return (
    <div className="mx-auto min-h-dvh max-w-lg bg-slate-50 pb-28 dark:bg-slate-950">
      <header className="sticky top-0 z-10 border-b border-slate-200 bg-white/95 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/95">
        <div className="mb-2 flex items-center justify-between gap-2">
          <Link to="/field" className="inline-flex items-center gap-1 text-sm text-accent">
            <ArrowLeft className={`h-4 w-4 ${dir === 'rtl' ? 'rotate-180' : ''}`} /> {t.today}
          </Link>
          <FieldLangSwitch tone="light" />
        </div>
        <div className="text-[11px] font-semibold uppercase tracking-wide text-neutral">
          {t.day} {task.day_number} · {task.code}
        </div>
        <h1 className="text-lg font-semibold text-slate-900 dark:text-white">{task.title}</h1>
      </header>

      <main className="space-y-4 px-4 py-4">
        <section className="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
          <h2 className="text-xs font-semibold uppercase tracking-wide text-neutral">{t.objective}</h2>
          <p className="mt-2 text-sm text-slate-700 dark:text-slate-200">{task.objective}</p>
        </section>

        <section className="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
          <h2 className="text-xs font-semibold uppercase tracking-wide text-neutral">{t.method}</h2>
          <pre className="mt-2 whitespace-pre-wrap font-sans text-sm leading-relaxed text-slate-700 dark:text-slate-200">
            {task.method}
          </pre>
        </section>

        {checklist.length > 0 && (
          <section className="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
            <h2 className="text-xs font-semibold uppercase tracking-wide text-neutral">{t.checklist}</h2>
            <ul className="mt-3 space-y-2">
              {checklist.map((item, index) => (
                <li key={`${item}-${index}`}>
                  <button
                    type="button"
                    onClick={() => toggleItem(index)}
                    className="flex w-full items-start gap-3 rounded-xl border border-slate-200 px-3 py-2 text-left text-sm dark:border-slate-700"
                  >
                    {progress[String(index)] ? (
                      <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                    ) : (
                      <span className="mt-0.5 h-5 w-5 shrink-0 rounded-full border border-slate-300" />
                    )}
                    <span>{item}</span>
                  </button>
                </li>
              ))}
            </ul>
          </section>
        )}

        {(task.expected_proofs?.length ?? 0) > 0 && (
          <section className="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-100">
            <h2 className="text-xs font-semibold uppercase tracking-wide">{t.expectedProofs}</h2>
            <ul className="mt-2 list-disc space-y-1 ps-5">
              {task.expected_proofs.map((p: string) => (
                <li key={p}>{p}</li>
              ))}
            </ul>
          </section>
        )}

        {(task.system_inputs?.length ?? 0) > 0 && (
          <section className="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
            <h2 className="text-xs font-semibold uppercase tracking-wide text-neutral">{t.systemInputs}</h2>
            <ul className="mt-2 list-disc space-y-1 ps-5 text-sm">
              {task.system_inputs.map((p: string) => (
                <li key={p}>{p}</li>
              ))}
            </ul>
          </section>
        )}

        <section className="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
          <h2 className="text-xs font-semibold uppercase tracking-wide text-neutral">{t.uploadProof}</h2>
          <input
            className="mt-2 w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-950"
            placeholder={t.proofLabel}
            value={proofLabel}
            onChange={(e) => setProofLabel(e.target.value)}
          />
          <label className="mt-3 flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 px-4 py-6 text-sm dark:border-slate-700">
            <Camera className="h-5 w-5" />
            {t.takePhoto}
            <input
              type="file"
              accept="image/*,application/pdf,text/plain,.doc,.docx,.xlsx,.csv"
              capture="environment"
              className="hidden"
              onChange={(e) => {
                const file = e.target.files?.[0]
                if (file) upload.mutate(file)
              }}
            />
          </label>
          <div className="mt-3 space-y-1 text-xs text-neutral">
            {(task.proofs || []).map((p: any) => (
              <div key={p.id}>✓ {p.label || p.original_filename}</div>
            ))}
          </div>
        </section>

        <section className="rounded-2xl bg-white p-4 shadow-sm dark:bg-slate-900">
          <h2 className="text-xs font-semibold uppercase tracking-wide text-neutral">{t.completionNotes}</h2>
          <Textarea
            className="mt-2"
            rows={4}
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            placeholder={t.notesPlaceholder}
          />
        </section>
      </main>

      <div className="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white/95 p-3 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95">
        <div className="mx-auto flex max-w-lg gap-2">
          {task.status === 'todo' && (
            <Button className="flex-1" onClick={() => start.mutate()} disabled={start.isPending}>
              {t.startTask}
            </Button>
          )}
          {task.status !== 'done' && (
            <Button
              className="flex-1"
              variant={task.status === 'todo' ? 'secondary' : 'primary'}
              onClick={() => complete.mutate()}
              disabled={complete.isPending}
            >
              {t.markDone}
            </Button>
          )}
          {task.status === 'done' && (
            <Button className="flex-1" variant="secondary" disabled>
              {t.completed}
            </Button>
          )}
        </div>
      </div>
    </div>
  )
}

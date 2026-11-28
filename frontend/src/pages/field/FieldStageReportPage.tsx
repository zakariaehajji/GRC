import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { ArrowLeft, FileText, Printer, Sparkles } from 'lucide-react'
import { useFieldLocale } from '@/context/FieldLocaleContext'
import { FieldLangSwitch } from '@/components/field/FieldLangSwitch'
import { fieldApi } from '@/lib/api'
import { apiErrorMessage } from '@/lib/errors'
import { Button } from '@/components/ui/Button'
import { Spinner } from '@/components/ui/Spinner'

export function FieldStageReportPage() {
  const { locale, t, dir } = useFieldLocale()
  const qc = useQueryClient()
  const { data, isLoading, isError, error } = useQuery({
    queryKey: ['field-stage-report', locale],
    queryFn: () => fieldApi.stageReport(undefined, locale),
  })

  const generate = useMutation({
    mutationFn: () => fieldApi.generateStageReport(data?.day, locale),
    onSuccess: () => {
      toast.success(t.reportGenerated)
      void qc.invalidateQueries({ queryKey: ['field-stage-report'] })
    },
    onError: (err) => toast.error(apiErrorMessage(err)),
  })

  if (isLoading) return <div className="p-8"><Spinner /></div>
  if (isError || !data) {
    return <div className="p-6 text-sm text-red-600">{apiErrorMessage(error)}</div>
  }

  return (
    <div className="mx-auto min-h-dvh max-w-3xl bg-[#eef2f7] pb-24">
      <header className="sticky top-0 z-10 border-b border-slate-200 bg-[#0f1c33] px-4 py-3 text-white print:hidden">
        <div className="flex items-start justify-between gap-3">
          <div>
            <Link to="/field" className="mb-2 inline-flex items-center gap-1 text-sm text-sky-300">
              <ArrowLeft className={`h-4 w-4 ${dir === 'rtl' ? 'rotate-180' : ''}`} /> {t.today}
            </Link>
            <h1 className="font-display text-lg font-semibold">{t.stageReport}</h1>
            <p className="text-xs text-slate-300">{t.proHint}</p>
          </div>
          <FieldLangSwitch />
        </div>
        <div className="mt-3 flex flex-wrap gap-2">
          <Button size="sm" variant="secondary" onClick={() => window.print()}>
            <Printer className="h-4 w-4" />
            {t.printReport}
          </Button>
          <Button size="sm" onClick={() => generate.mutate()} disabled={generate.isPending}>
            <FileText className="h-4 w-4" />
            {t.generateReport}
          </Button>
        </div>
      </header>

      <article className="field-report mx-auto my-4 max-w-3xl rounded-2xl bg-white p-5 shadow-[0_20px_60px_rgba(15,23,42,0.12)] sm:p-8 print:my-0 print:max-w-none print:rounded-none print:shadow-none">
        <div className="flex flex-wrap items-start justify-between gap-4 border-b-4 border-[#14213d] pb-4">
          <div>
            <div className="text-[11px] font-semibold tracking-[0.18em] text-slate-500 uppercase">
              GRC Consultant OS
            </div>
            <h2 className="font-display mt-1 text-2xl font-semibold text-[#14213d]">{data.meta.title}</h2>
            <p className="mt-1 text-sm text-slate-600">{data.meta.subtitle}</p>
            <span className="mt-3 inline-flex rounded-full bg-[#14213d] px-3 py-1 text-[11px] font-semibold text-white">
              {data.classification}
            </span>
          </div>
          <div className="text-xs text-slate-500 sm:text-end">
            <div className="font-semibold text-slate-700">{data.client?.name}</div>
            <div>{data.engagement?.reference}</div>
            <div>
              {t.day} {data.day}
            </div>
            <div className="mt-1">{new Date(data.generated_at).toLocaleString()}</div>
          </div>
        </div>

        <section className="mt-6">
          <h3 className="text-xs font-semibold tracking-[0.14em] text-[#1f3a5f] uppercase">{t.executive}</h3>
          <p className="mt-2 text-sm leading-relaxed text-slate-700">{data.executive_summary}</p>
        </section>

        <section className="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
          {[
            [`${data.summary.done}/${data.summary.total}`, t.doneCount],
            [data.summary.proofs, t.proofs],
            [data.metrics.assets, locale === 'ar' ? 'أصول' : 'Actifs'],
            [data.metrics.risks, locale === 'ar' ? 'مخاطر' : 'Risques'],
          ].map(([value, label]) => (
            <div key={String(label)} className="rounded-xl border border-slate-200 bg-slate-50 p-3">
              <div className="text-2xl font-semibold text-[#14213d]">{value}</div>
              <div className="text-[10px] tracking-wide text-slate-500 uppercase">{label}</div>
            </div>
          ))}
        </section>

        <section className="mt-6">
          <h3 className="text-xs font-semibold tracking-[0.14em] text-[#1f3a5f] uppercase">{t.scope}</h3>
          <div className="mt-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
            <div>
              <strong>{locale === 'ar' ? 'ضمن النطاق' : 'Dans le périmètre'} :</strong>{' '}
              {data.engagement?.scope || '—'}
            </div>
            <div className="mt-2">
              <strong>{locale === 'ar' ? 'الاستثناءات' : 'Exclusions'} :</strong>{' '}
              {data.engagement?.exclusions || '—'}
            </div>
          </div>
        </section>

        <section className="mt-6">
          <h3 className="text-xs font-semibold tracking-[0.14em] text-[#1f3a5f] uppercase">
            {t.progressByRole}
          </h3>
          <div className="mt-3 space-y-3">
            {data.by_role?.map((group: any) => (
              <div key={group.role} className="rounded-xl border border-slate-200 p-3">
                <div className="flex items-center justify-between gap-2">
                  <div className="font-medium text-slate-900">{group.role_label}</div>
                  <div className="text-xs text-slate-500">
                    {group.done}/{group.total}
                  </div>
                </div>
                <ul className="mt-2 space-y-1 text-sm text-slate-700">
                  {group.tasks.map((task: any) => (
                    <li key={task.id}>
                      <span className="font-medium">{task.title}</span>
                      <span className="text-slate-500">
                        {' '}
                        — {task.status} · {task.proofs_count || 0} {t.proofs}
                      </span>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
          </div>
        </section>

        <section className="mt-6">
          <h3 className="text-xs font-semibold tracking-[0.14em] text-[#1f3a5f] uppercase">
            {t.recommendations}
          </h3>
          <ul className="mt-2 list-disc space-y-1 ps-5 text-sm text-slate-700">
            {data.recommendations?.map((item: string) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
        </section>

        <section className="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-3">
          <h3 className="text-xs font-semibold tracking-[0.14em] text-amber-900 uppercase">
            {t.disclaimers}
          </h3>
          <ul className="mt-2 list-disc space-y-1 ps-5 text-sm text-amber-950">
            {data.disclaimers?.map((item: string) => (
              <li key={item}>{item}</li>
            ))}
          </ul>
        </section>

        <footer className="mt-8 border-t border-slate-200 pt-3 text-[11px] text-slate-500">
          <div className="inline-flex items-center gap-1">
            <Sparkles className="h-3.5 w-3.5" />
            GRC Consultant OS · {data.engagement?.reference}
          </div>
        </footer>
      </article>
    </div>
  )
}

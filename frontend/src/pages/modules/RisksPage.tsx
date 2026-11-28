import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { useState } from 'react'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { modulesApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'

export function RisksPage() {
  return (
    <EngagementGate title="Risk Management" description="5×5 inherent/residual scoring. Implemented controls do not auto-reduce residual risk.">
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [form, setForm] = useState({
    title: '',
    description: '',
    likelihood: '3',
    impact: '3',
    treatment_strategy: 'mitigate',
  })
  const { data, isLoading } = useQuery({
    queryKey: ['risks', engagementId],
    queryFn: () => modulesApi.risks(engagementId),
  })

  const create = useMutation({
    mutationFn: () =>
      modulesApi.createRisk(engagementId, {
        ...form,
        likelihood: Number(form.likelihood),
        impact: Number(form.impact),
      }),
    onSuccess: () => {
      setForm({ title: '', description: '', likelihood: '3', impact: '3', treatment_strategy: 'mitigate' })
      void qc.invalidateQueries({ queryKey: ['risks', engagementId] })
      toast.success('Risk recorded')
    },
  })

  if (isLoading || !data) return <Spinner />

  return (
    <div className="space-y-4">
      <div className="grid gap-4 sm:grid-cols-4">
        {Object.entries(data.distribution).map(([key, value]) => (
          <Card key={key}>
            <div className="text-xs uppercase text-neutral">{key}</div>
            <div className="mt-1 text-2xl font-semibold">{value as number}</div>
          </Card>
        ))}
      </div>
      <Card className="grid gap-2 md:grid-cols-2">
        <Input placeholder="Risk title" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
        <Select value={form.treatment_strategy} onChange={(e) => setForm({ ...form, treatment_strategy: e.target.value })}>
          {['mitigate', 'avoid', 'transfer', 'accept'].map((s) => <option key={s} value={s}>{s}</option>)}
        </Select>
        <Select value={form.likelihood} onChange={(e) => setForm({ ...form, likelihood: e.target.value })}>
          {[1, 2, 3, 4, 5].map((n) => <option key={n} value={n}>Likelihood {n}</option>)}
        </Select>
        <Select value={form.impact} onChange={(e) => setForm({ ...form, impact: e.target.value })}>
          {[1, 2, 3, 4, 5].map((n) => <option key={n} value={n}>Impact {n}</option>)}
        </Select>
        <Textarea className="md:col-span-2" rows={2} placeholder="Description" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
        <Button className="md:col-span-2" disabled={!form.title} onClick={() => create.mutate()}>Add risk</Button>
      </Card>
      <Card className="space-y-2">
        {data.risks.map((risk: any) => (
          <div key={risk.id} className="flex items-center justify-between rounded border border-slate-200 px-3 py-2 text-sm dark:border-slate-800">
            <div>
              <div className="font-medium">{risk.reference} · {risk.title}</div>
              <div className="text-xs text-neutral">
                Score {risk.inherent_score} · L{risk.likelihood}×I{risk.impact}
              </div>
            </div>
            <Badge status={risk.classification} />
          </div>
        ))}
      </Card>
    </div>
  )
}

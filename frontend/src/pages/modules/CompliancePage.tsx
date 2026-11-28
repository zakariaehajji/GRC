import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { useState } from 'react'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { modulesApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'
import { apiErrorMessage } from '@/lib/errors'

export function CompliancePage() {
  return (
    <EngagementGate
      title="Frameworks & Compliance"
      description="Assess applicable controls. Scores are implementation metrics, not certification claims."
    >
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [versionId, setVersionId] = useState('')
  const frameworks = useQuery({ queryKey: ['frameworks'], queryFn: modulesApi.frameworks })
  const compliance = useQuery({
    queryKey: ['compliance', engagementId],
    queryFn: () => modulesApi.compliance(engagementId),
  })

  const init = useMutation({
    mutationFn: () => modulesApi.initCompliance(engagementId, versionId),
    onSuccess: (res) => {
      void qc.invalidateQueries({ queryKey: ['compliance', engagementId] })
      toast.success(res.message || 'Initialized')
    },
    onError: (err) => toast.error(apiErrorMessage(err, 'Initialize failed')),
  })

  const update = useMutation({
    mutationFn: ({ id, status }: { id: string; status: string }) =>
      modulesApi.updateCompliance(engagementId, id, {
        implementation_status: status,
        implementation_percentage:
          status === 'fully_implemented' ? 100 : status === 'largely_implemented' ? 75 : status === 'partially_implemented' ? 40 : 0,
      }),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['compliance', engagementId] })
      toast.success('Control assessment updated')
    },
    onError: (err) => toast.error(apiErrorMessage(err, 'Update failed')),
  })

  if (frameworks.isLoading || compliance.isLoading) return <Spinner />
  if (frameworks.isError || compliance.isError) {
    return (
      <EmptyState
        title="Could not load compliance data"
        description={apiErrorMessage(frameworks.error || compliance.error, 'Verify the API is running and retry.')}
      />
    )
  }

  const versions = frameworks.data?.flatMap((f: any) =>
    (f.versions || []).map((v: any) => ({
      id: v.id,
      label: `${f.is_demo || !f.is_licensed_content ? '[DEMO] ' : ''}${f.name} (${v.version})`,
    })),
  )

  return (
    <div className="space-y-4">
      <div className="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-100">
        Seeded frameworks are <strong>demo placeholders</strong> — not official ISO, NIST, CIS, or GDPR control text.
        Import licensed content before client delivery.
      </div>
      <Card className="flex flex-wrap gap-2">
        <Select className="min-w-[280px]" value={versionId} onChange={(e) => setVersionId(e.target.value)}>
          <option value="">Select framework version</option>
          {versions?.map((v: any) => <option key={v.id} value={v.id}>{v.label}</option>)}
        </Select>
        <Button disabled={!versionId} onClick={() => init.mutate()}>Initialize control assessments</Button>
      </Card>
      {compliance.data && (
        <div className="grid gap-4 sm:grid-cols-4">
          <Card><div className="text-xs uppercase text-neutral">Total</div><div className="text-2xl font-semibold">{compliance.data.summary.total}</div></Card>
          <Card><div className="text-xs uppercase text-neutral">Assessed</div><div className="text-2xl font-semibold">{compliance.data.summary.assessed}</div></Card>
          <Card><div className="text-xs uppercase text-neutral">Fully implemented</div><div className="text-2xl font-semibold">{compliance.data.summary.fully_implemented}</div></Card>
          <Card><div className="text-xs uppercase text-neutral">Avg %</div><div className="text-2xl font-semibold">{compliance.data.summary.average_implementation_percentage}</div></Card>
        </div>
      )}
      <Card className="space-y-2">
        {compliance.data?.assessments?.map((row: any) => (
          <div key={row.id} className="grid gap-2 rounded border border-slate-200 p-3 text-sm md:grid-cols-[1fr_220px] dark:border-slate-800">
            <div>
              <div className="font-medium">{row.control?.reference} · {row.control?.title}</div>
              <Badge status={row.implementation_status} />
            </div>
            <Select
              value={row.implementation_status}
              onChange={(e) => update.mutate({ id: row.id, status: e.target.value })}
            >
              {['not_assessed', 'not_implemented', 'partially_implemented', 'largely_implemented', 'fully_implemented', 'not_applicable'].map((s) => (
                <option key={s} value={s}>{s}</option>
              ))}
            </Select>
          </div>
        ))}
      </Card>
    </div>
  )
}

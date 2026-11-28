import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Card } from '@/components/ui/Card'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { modulesApi } from '@/lib/api'

export function MaturityPage() {
  return (
    <EngagementGate title="Maturity Assessment" description="Five-level maturity by domain. Maturity is not ISO compliance.">
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const { data, isLoading } = useQuery({
    queryKey: ['maturity', engagementId],
    queryFn: () => modulesApi.maturity(engagementId),
  })

  const upsert = useMutation({
    mutationFn: (payload: { maturity_domain_id: string; current_level: number }) =>
      modulesApi.upsertMaturity(engagementId, payload),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['maturity', engagementId] })
      toast.success('Maturity updated')
    },
  })

  if (isLoading || !data) return <Spinner />

  return (
    <div className="space-y-4">
      <Card>
        <div className="text-xs uppercase text-neutral">Overall maturity</div>
        <div className="text-3xl font-semibold">{data.overall_score}</div>
        <p className="mt-1 text-xs text-neutral">{data.note}</p>
      </Card>
      <div className="grid gap-3 md:grid-cols-2">
        {data.domains.map((domain: any) => (
          <Card key={domain.domain_id} className="space-y-2">
            <div className="font-medium">{domain.name}</div>
            <div className="text-xs text-neutral">Target: {domain.target_level}</div>
            <Select
              value={String(domain.current_level)}
              onChange={(e) =>
                upsert.mutate({
                  maturity_domain_id: domain.domain_id,
                  current_level: Number(e.target.value),
                })
              }
            >
              {[0, 1, 2, 3, 4, 5].map((level) => (
                <option key={level} value={level}>Level {level}</option>
              ))}
            </Select>
          </Card>
        ))}
      </div>
    </div>
  )
}

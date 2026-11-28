import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { useState } from 'react'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { modulesApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'

export function AiPage() {
  return (
    <EngagementGate title="AI Assistant" description="Human-reviewed suggestions only. AI never auto-creates official findings.">
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [jobType, setJobType] = useState('gap_identification')
  const [topic, setTopic] = useState('')
  const { data, isLoading } = useQuery({
    queryKey: ['ai', engagementId],
    queryFn: () => modulesApi.aiSuggestions(engagementId),
  })

  const request = useMutation({
    mutationFn: () =>
      modulesApi.requestAi({
        engagement_id: engagementId,
        job_type: jobType,
        input: { topic },
      }),
    onSuccess: () => {
      setTopic('')
      void qc.invalidateQueries({ queryKey: ['ai', engagementId] })
      toast.success('Suggestion ready for review')
    },
  })

  const review = useMutation({
    mutationFn: ({ id, decision }: { id: string; decision: string }) => modulesApi.reviewAi(id, decision),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['ai', engagementId] })
      toast.success('Review recorded')
    },
  })

  if (isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <Card className="grid gap-2">
        <Select value={jobType} onChange={(e) => setJobType(e.target.value)}>
          {['document_classification', 'gap_identification', 'risk_scenario', 'corrective_action', 'policy_draft', 'executive_summary', 'interview_summary'].map((t) => (
            <option key={t} value={t}>{t}</option>
          ))}
        </Select>
        <Textarea rows={3} placeholder="Topic or context" value={topic} onChange={(e) => setTopic(e.target.value)} />
        <Button disabled={!topic} onClick={() => request.mutate()}>Request AI suggestion</Button>
      </Card>
      <Card className="space-y-3">
        {data?.map((item: any) => (
          <div key={item.id} className="rounded border border-slate-200 p-3 text-sm dark:border-slate-800">
            <div className="mb-1 flex items-center justify-between">
              <div className="font-medium">{item.suggestion_type}</div>
              <Badge status={item.review_status} />
            </div>
            <p>{item.description}</p>
            <p className="mt-1 text-xs text-neutral">Confidence: {item.confidence} · {item.reasoning_summary}</p>
            {item.review_status === 'pending' && (
              <div className="mt-2 flex gap-2">
                <Button size="sm" onClick={() => review.mutate({ id: item.id, decision: 'accepted' })}>Accept</Button>
                <Button size="sm" variant="secondary" onClick={() => review.mutate({ id: item.id, decision: 'modified' })}>Modified</Button>
                <Button size="sm" variant="danger" onClick={() => review.mutate({ id: item.id, decision: 'rejected' })}>Reject</Button>
              </div>
            )}
          </div>
        ))}
      </Card>
    </div>
  )
}

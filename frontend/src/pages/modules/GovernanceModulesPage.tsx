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

type Mode = 'policies' | 'audits' | 'findings' | 'actions'

export function GovernancePage() {
  return <Module mode="policies" title="Governance & Policies" description="Draft and version security policies for the engagement." />
}
export function AuditsPage() {
  return <Module mode="audits" title="Audit Management" description="Plan and track internal cybersecurity audits." />
}
export function FindingsPage() {
  return <Module mode="findings" title="Findings" description="Record non-conformities, observations and weaknesses." />
}
export function ActionsPage() {
  return <Module mode="actions" title="Corrective Actions" description="Track remediation. Completion requires validation before findings can close." />
}

function Module({ mode, title, description }: { mode: Mode; title: string; description: string }) {
  return (
    <EngagementGate title={title} description={description}>
      {(engagementId) => <Body engagementId={engagementId} mode={mode} />}
    </EngagementGate>
  )
}

function Body({ engagementId, mode }: { engagementId: string; mode: Mode }) {
  const qc = useQueryClient()
  const [title, setTitle] = useState('')
  const [extra, setExtra] = useState('')
  const [type, setType] = useState('observation')

  const query = useQuery({
    queryKey: [mode, engagementId],
    queryFn: () => {
      if (mode === 'policies') return modulesApi.policies(engagementId)
      if (mode === 'audits') return modulesApi.audits(engagementId)
      if (mode === 'findings') return modulesApi.findings(engagementId)
      return modulesApi.actions(engagementId)
    },
  })

  const create = useMutation({
    mutationFn: async () => {
      if (mode === 'policies') return modulesApi.createPolicy(engagementId, { title, category: 'Information Security Policy', content: extra })
      if (mode === 'audits') return modulesApi.createAudit(engagementId, { title, objectives: extra })
      if (mode === 'findings') {
        return modulesApi.createFinding(engagementId, {
          title,
          description: extra,
          finding_type: type,
          severity: type === 'non_conformity' ? 'high' : 'medium',
        })
      }
      return modulesApi.createAction(engagementId, { title, description: extra, priority: 'medium' })
    },
    onSuccess: () => {
      setTitle('')
      setExtra('')
      void qc.invalidateQueries({ queryKey: [mode, engagementId] })
      toast.success('Created')
    },
  })

  const updateAction = useMutation({
    mutationFn: ({ id, status }: { id: string; status: string }) =>
      modulesApi.updateAction(engagementId, id, { status }),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['actions', engagementId] })
      toast.success('Action updated')
    },
  })

  if (query.isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <Card className="grid gap-2">
        <Input placeholder="Title" value={title} onChange={(e) => setTitle(e.target.value)} />
        {mode === 'findings' && (
          <Select value={type} onChange={(e) => setType(e.target.value)}>
            <option value="non_conformity">Non-conformity</option>
            <option value="observation">Observation</option>
            <option value="opportunity_for_improvement">Opportunity for improvement</option>
            <option value="security_weakness">Security weakness</option>
          </Select>
        )}
        <Textarea rows={3} placeholder="Details" value={extra} onChange={(e) => setExtra(e.target.value)} />
        <Button disabled={!title} onClick={() => create.mutate()}>Create</Button>
      </Card>
      <Card className="space-y-2">
        {(query.data || []).map((item: any) => (
          <div key={item.id} className="rounded border border-slate-200 px-3 py-2 text-sm dark:border-slate-800">
            <div className="flex items-center justify-between gap-2">
              <div className="font-medium">{item.reference ? `${item.reference} · ` : ''}{item.title}</div>
              {item.status && <Badge status={item.status} />}
            </div>
            {mode === 'actions' && (
              <Select
                className="mt-2"
                value={item.status}
                onChange={(e) => updateAction.mutate({ id: item.id, status: e.target.value })}
              >
                {['open', 'planned', 'in_progress', 'blocked', 'pending_validation', 'completed', 'rejected'].map((s) => (
                  <option key={s} value={s}>{s}</option>
                ))}
              </Select>
            )}
          </div>
        ))}
      </Card>
    </div>
  )
}

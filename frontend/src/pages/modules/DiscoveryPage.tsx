import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { modulesApi } from '@/lib/api'
import { useState } from 'react'

export function DiscoveryPage() {
  return (
    <EngagementGate
      title="Enterprise Discovery"
      description="Collect organization, operations, IT and security context for the engagement."
    >
      {(engagementId) => <DiscoveryBody engagementId={engagementId} />}
    </EngagementGate>
  )
}

function DiscoveryBody({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const { data, isLoading } = useQuery({
    queryKey: ['discovery', engagementId],
    queryFn: () => modulesApi.discovery(engagementId),
  })
  const [processName, setProcessName] = useState('')
  const [deptName, setDeptName] = useState('')

  const saveRecord = useMutation({
    mutationFn: ({ id, content, completion_percent }: { id: string; content: string; completion_percent: number }) =>
      modulesApi.updateDiscovery(engagementId, id, { content, completion_percent }),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['discovery', engagementId] })
      toast.success('Discovery section saved')
    },
  })

  const addProcess = useMutation({
    mutationFn: () => modulesApi.addProcess(engagementId, { name: processName, criticality: 'high' }),
    onSuccess: () => {
      setProcessName('')
      void qc.invalidateQueries({ queryKey: ['discovery', engagementId] })
      toast.success('Process added')
    },
  })

  const addDepartment = useMutation({
    mutationFn: () => modulesApi.addDepartment(engagementId, { name: deptName }),
    onSuccess: () => {
      setDeptName('')
      void qc.invalidateQueries({ queryKey: ['discovery', engagementId] })
      toast.success('Department added')
    },
  })

  if (isLoading || !data) return <Spinner />

  return (
    <div className="grid gap-4 lg:grid-cols-2">
      {data.records.map((record: { id: string; title: string; content?: string; completion_percent: number }) => (
        <Card key={record.id} className="space-y-3">
          <div className="flex items-center justify-between">
            <h2 className="font-semibold">{record.title}</h2>
            <span className="text-xs text-neutral">{record.completion_percent}%</span>
          </div>
          <Textarea
            rows={5}
            defaultValue={record.content ?? ''}
            id={`record-${record.id}`}
          />
          <Input
            type="number"
            min={0}
            max={100}
            defaultValue={record.completion_percent}
            id={`pct-${record.id}`}
          />
          <Button
            size="sm"
            onClick={() => {
              const content = (document.getElementById(`record-${record.id}`) as HTMLTextAreaElement).value
              const completion_percent = Number(
                (document.getElementById(`pct-${record.id}`) as HTMLInputElement).value || 0,
              )
              saveRecord.mutate({ id: record.id, content, completion_percent })
            }}
          >
            Save section
          </Button>
        </Card>
      ))}

      <Card className="space-y-3">
        <h2 className="font-semibold">Departments ({data.departments.length})</h2>
        <ul className="space-y-1 text-sm">
          {data.departments.map((d: { id: string; name: string }) => (
            <li key={d.id}>{d.name}</li>
          ))}
        </ul>
        <div className="flex gap-2">
          <Input value={deptName} onChange={(e) => setDeptName(e.target.value)} placeholder="New department" />
          <Button size="sm" disabled={!deptName} onClick={() => addDepartment.mutate()}>Add</Button>
        </div>
      </Card>

      <Card className="space-y-3">
        <h2 className="font-semibold">Business processes ({data.business_processes.length})</h2>
        <ul className="space-y-1 text-sm">
          {data.business_processes.map((p: { id: string; name: string; criticality: string }) => (
            <li key={p.id}>{p.name} · {p.criticality}</li>
          ))}
        </ul>
        <div className="flex gap-2">
          <Input value={processName} onChange={(e) => setProcessName(e.target.value)} placeholder="New process" />
          <Button size="sm" disabled={!processName} onClick={() => addProcess.mutate()}>Add</Button>
        </div>
      </Card>
    </div>
  )
}

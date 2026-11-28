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

export function InterviewsPage() {
  return (
    <EngagementGate title="Assessments / Interviews" description="Record on-site and remote interviews with notes.">
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [title, setTitle] = useState('')
  const [mode, setMode] = useState('on_site')
  const [note, setNote] = useState('')
  const [active, setActive] = useState<string | null>(null)

  const { data, isLoading } = useQuery({
    queryKey: ['interviews', engagementId],
    queryFn: () => modulesApi.interviews(engagementId),
  })

  const create = useMutation({
    mutationFn: () => modulesApi.addInterview(engagementId, { title, mode, status: 'completed', interviewed_at: new Date().toISOString() }),
    onSuccess: (item) => {
      setTitle('')
      setActive(item.id)
      void qc.invalidateQueries({ queryKey: ['interviews', engagementId] })
      toast.success('Interview recorded')
    },
  })

  const addNote = useMutation({
    mutationFn: () => modulesApi.addInterviewNote(engagementId, active!, note),
    onSuccess: () => {
      setNote('')
      void qc.invalidateQueries({ queryKey: ['interviews', engagementId] })
      toast.success('Note added')
    },
  })

  if (isLoading) return <Spinner />

  return (
    <div className="grid gap-4 lg:grid-cols-2">
      <Card className="space-y-2">
        <Input placeholder="Interview title" value={title} onChange={(e) => setTitle(e.target.value)} />
        <Select value={mode} onChange={(e) => setMode(e.target.value)}>
          <option value="on_site">On-site</option>
          <option value="remote">Remote</option>
        </Select>
        <Button disabled={!title} onClick={() => create.mutate()}>Create interview</Button>
        <div className="space-y-2 pt-3">
          {data?.map((item: any) => (
            <button
              key={item.id}
              type="button"
              className="block w-full rounded border border-slate-200 px-3 py-2 text-left text-sm dark:border-slate-800"
              onClick={() => setActive(item.id)}
            >
              {item.title} · {item.mode}
            </button>
          ))}
        </div>
      </Card>
      <Card className="space-y-2">
        <h2 className="font-semibold">Notes</h2>
        {!active && <p className="text-sm text-neutral">Select an interview.</p>}
        {active && (
          <>
            <Textarea rows={4} value={note} onChange={(e) => setNote(e.target.value)} placeholder="Interview note" />
            <Button disabled={!note} onClick={() => addNote.mutate()}>Add note</Button>
            <div className="space-y-2 pt-2 text-sm">
              {data?.find((i: any) => i.id === active)?.notes?.map((n: any) => (
                <div key={n.id} className="rounded border border-slate-200 px-3 py-2 dark:border-slate-800">{n.content}</div>
              ))}
            </div>
          </>
        )}
      </Card>
    </div>
  )
}

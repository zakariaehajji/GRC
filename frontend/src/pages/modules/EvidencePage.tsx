import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { useState } from 'react'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Spinner } from '@/components/ui/Spinner'
import { modulesApi } from '@/lib/api'
import { apiErrorMessage } from '@/lib/errors'

export function EvidencePage() {
  return (
    <EngagementGate title="Evidence Repository" description="Upload and track engagement evidence. Files stay private (local or MinIO).">
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [title, setTitle] = useState('')
  const [file, setFile] = useState<File | null>(null)
  const { data, isLoading, isError, error } = useQuery({
    queryKey: ['evidence', engagementId],
    queryFn: () => modulesApi.evidence(engagementId),
  })

  const upload = useMutation({
    mutationFn: async () => {
      if (!file) throw new Error('Select a file first')
      const form = new FormData()
      form.append('title', title)
      form.append('file', file)
      return modulesApi.uploadEvidence(engagementId, form)
    },
    onSuccess: () => {
      setTitle('')
      setFile(null)
      void qc.invalidateQueries({ queryKey: ['evidence', engagementId] })
      toast.success('Evidence uploaded')
    },
    onError: (err) => toast.error(apiErrorMessage(err, 'Upload failed')),
  })

  const download = useMutation({
    mutationFn: (evidenceId: string) => modulesApi.downloadEvidence(engagementId, evidenceId),
    onSuccess: (payload) => {
      window.open(payload.url, '_blank', 'noopener,noreferrer')
      toast.success(`Download ready (${payload.expires_in_seconds}s signed link)`)
    },
    onError: (err) => toast.error(apiErrorMessage(err, 'Download failed')),
  })

  if (isLoading) return <Spinner />
  if (isError) {
    return (
      <EmptyState
        title="Could not load evidence"
        description={apiErrorMessage(error, 'Verify the API is running and retry.')}
      />
    )
  }

  const rows = Array.isArray(data) ? data : data?.data ?? []

  return (
    <div className="space-y-4">
      <Card className="grid gap-2 md:grid-cols-3">
        <Input placeholder="Evidence title" value={title} onChange={(e) => setTitle(e.target.value)} />
        <Input type="file" onChange={(e) => setFile(e.target.files?.[0] ?? null)} />
        <Button disabled={!title || !file || upload.isPending} onClick={() => upload.mutate()}>
          Upload evidence
        </Button>
      </Card>

      {rows.length === 0 ? (
        <EmptyState
          title="No evidence yet"
          description="Upload policies, screenshots, logs, or interview exports. Objects are stored privately and downloaded via short-lived URLs."
        />
      ) : (
        <Card className="space-y-2">
          {rows.map((item: { id: string; title: string; status?: string; document?: { name?: string } }) => (
            <div
              key={item.id}
              className="flex flex-wrap items-center justify-between gap-2 rounded border border-slate-200 px-3 py-2 text-sm dark:border-slate-800"
            >
              <div>
                <div className="font-medium">{item.title}</div>
                <div className="text-xs text-neutral">
                  {item.document?.name} · {item.status}
                </div>
              </div>
              <Button
                variant="secondary"
                size="sm"
                disabled={download.isPending}
                onClick={() => download.mutate(item.id)}
              >
                Download
              </Button>
            </div>
          ))}
        </Card>
      )}
    </div>
  )
}

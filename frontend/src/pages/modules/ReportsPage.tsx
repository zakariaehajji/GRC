import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { useState } from 'react'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { modulesApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'

export function ReportsPage() {
  return (
    <EngagementGate title="Reports" description="Generate immutable report snapshots. Approved reports cannot be silently changed.">
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [templateId, setTemplateId] = useState('')
  const [format, setFormat] = useState('pdf')
  const templates = useQuery({ queryKey: ['report-templates'], queryFn: modulesApi.reportTemplates })
  const reports = useQuery({
    queryKey: ['reports', engagementId],
    queryFn: () => modulesApi.reports(engagementId),
  })

  const generate = useMutation({
    mutationFn: () => modulesApi.generateReport(engagementId, { report_template_id: templateId, format }),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['reports', engagementId] })
      toast.success('Report snapshot generated')
    },
  })

  const approve = useMutation({
    mutationFn: (id: string) => modulesApi.approveReport(engagementId, id),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['reports', engagementId] })
      toast.success('Report approved')
    },
  })

  if (templates.isLoading || reports.isLoading) return <Spinner />

  return (
    <div className="space-y-4">
      <Card className="grid gap-2 md:grid-cols-3">
        <Select value={templateId} onChange={(e) => setTemplateId(e.target.value)}>
          <option value="">Select template</option>
          {templates.data?.map((t: any) => <option key={t.id} value={t.id}>{t.name}</option>)}
        </Select>
        <Select value={format} onChange={(e) => setFormat(e.target.value)}>
          <option value="pdf">PDF</option>
          <option value="docx">DOCX</option>
          <option value="xlsx">XLSX</option>
        </Select>
        <Button disabled={!templateId} onClick={() => generate.mutate()}>Generate</Button>
      </Card>
      <Card className="space-y-2">
        {reports.data?.map((report: any) => (
          <div key={report.id} className="flex items-center justify-between rounded border border-slate-200 px-3 py-2 text-sm dark:border-slate-800">
            <div>
              <div className="font-medium">{report.reference} · {report.title}</div>
              <div className="text-xs text-neutral">{report.format.toUpperCase()} · v{report.version}</div>
            </div>
            <div className="flex items-center gap-2">
              <Badge status={report.status} />
              {report.status !== 'approved' && (
                <Button size="sm" variant="secondary" onClick={() => approve.mutate(report.id)}>Approve</Button>
              )}
            </div>
          </div>
        ))}
      </Card>
    </div>
  )
}

import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { EngagementGate } from '@/components/engagement/EngagementGate'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { modulesApi } from '@/lib/api'
import { useState } from 'react'
import { Badge } from '@/components/ui/Badge'

export function QuestionnairesPage() {
  return (
    <EngagementGate
      title="Questionnaires & Assessments"
      description="Start template-based assessments. Answers are not automatic proof of control implementation."
    >
      {(engagementId) => <Body engagementId={engagementId} />}
    </EngagementGate>
  )
}

function Body({ engagementId }: { engagementId: string }) {
  const qc = useQueryClient()
  const [selected, setSelected] = useState('')
  const [activeAssessment, setActiveAssessment] = useState<string | null>(null)

  const templates = useQuery({ queryKey: ['questionnaires'], queryFn: modulesApi.questionnaires })
  const assessments = useQuery({
    queryKey: ['assessments', engagementId],
    queryFn: () => modulesApi.assessments(engagementId),
  })
  const detail = useQuery({
    queryKey: ['assessment', engagementId, activeAssessment],
    queryFn: () => modulesApi.showAssessment(engagementId, activeAssessment!),
    enabled: Boolean(activeAssessment),
  })

  const start = useMutation({
    mutationFn: () => modulesApi.startAssessment(engagementId, selected),
    onSuccess: (assessment) => {
      void qc.invalidateQueries({ queryKey: ['assessments', engagementId] })
      setActiveAssessment(assessment.id)
      toast.success('Assessment started')
    },
  })

  const save = useMutation({
    mutationFn: (payload: { question_id: string; answer_status: string }) =>
      modulesApi.saveResponse(engagementId, activeAssessment!, payload),
    onSuccess: () => {
      void qc.invalidateQueries({ queryKey: ['assessment', engagementId, activeAssessment] })
      toast.success('Response saved')
    },
  })

  if (templates.isLoading || assessments.isLoading) return <Spinner />

  return (
    <div className="grid gap-4 lg:grid-cols-2">
      <Card className="space-y-3">
        <h2 className="font-semibold">Templates</h2>
        <Select value={selected} onChange={(e) => setSelected(e.target.value)}>
          <option value="">Select questionnaire</option>
          {templates.data?.map((q: { id: string; name: string; category: string }) => (
            <option key={q.id} value={q.id}>{q.name} ({q.category})</option>
          ))}
        </Select>
        <Button disabled={!selected} onClick={() => start.mutate()}>Start assessment</Button>
        <h3 className="pt-2 font-medium">Engagement assessments</h3>
        <div className="space-y-2">
          {assessments.data?.map((a: { id: string; title: string; status: string }) => (
            <button
              key={a.id}
              type="button"
              className="flex w-full items-center justify-between rounded border border-slate-200 px-3 py-2 text-left text-sm dark:border-slate-800"
              onClick={() => setActiveAssessment(a.id)}
            >
              <span>{a.title}</span>
              <Badge status={a.status} />
            </button>
          ))}
        </div>
      </Card>

      <Card className="space-y-3">
        <h2 className="font-semibold">Assessment workspace</h2>
        {!activeAssessment && <p className="text-sm text-neutral">Select or start an assessment.</p>}
        {detail.isLoading && <Spinner />}
        {detail.data && (
          <div className="space-y-3">
            {detail.data.questionnaire_version?.sections?.map((section: any) => (
              <div key={section.id}>
                <h3 className="mb-2 text-sm font-semibold">{section.title}</h3>
                {section.questions?.map((question: any) => {
                  const existing = detail.data.responses?.find((r: any) => r.question_id === question.id)
                  return (
                    <div key={question.id} className="mb-3 rounded border border-slate-200 p-3 text-sm dark:border-slate-800">
                      <div className="mb-2">{question.prompt}</div>
                      <Select
                        defaultValue={existing?.answer_status ?? 'not_assessed'}
                        onChange={(e) =>
                          save.mutate({ question_id: question.id, answer_status: e.target.value })
                        }
                      >
                        <option value="not_assessed">Not assessed</option>
                        <option value="yes">Yes</option>
                        <option value="no">No</option>
                        <option value="partially">Partially</option>
                        <option value="not_applicable">Not applicable</option>
                        <option value="unknown">Unknown</option>
                      </Select>
                    </div>
                  )
                })}
              </div>
            ))}
          </div>
        )}
      </Card>
    </div>
  )
}

import { Link, useParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useForm } from 'react-hook-form'
import { toast } from 'sonner'
import { engagementsApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Spinner } from '@/components/ui/Spinner'
import { useEngagementContext } from '@/context/EngagementContext'
import { useAuth } from '@/context/AuthContext'
import { formatDate } from '@/lib/utils'

export function EngagementDetailPage() {
  const { engagementId } = useParams()
  const { hasPermission } = useAuth()
  const { setCurrentEngagementId } = useEngagementContext()
  const queryClient = useQueryClient()

  const { data: engagement, isLoading, isError } = useQuery({
    queryKey: ['engagements', engagementId],
    queryFn: () => engagementsApi.get(engagementId!),
    enabled: Boolean(engagementId),
  })

  const { data: dashboard } = useQuery({
    queryKey: ['engagements', engagementId, 'dashboard'],
    queryFn: () => engagementsApi.dashboard(engagementId!),
    enabled: Boolean(engagementId),
  })

  const milestoneForm = useForm({ defaultValues: { title: '', due_date: '' } })
  const stakeholderForm = useForm({ defaultValues: { name: '', role: '', email: '' } })

  const addMilestone = useMutation({
    mutationFn: (values: { title: string; due_date?: string }) =>
      engagementsApi.addMilestone(engagementId!, { ...values, status: 'pending' }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['engagements', engagementId] })
      milestoneForm.reset()
      toast.success('Milestone added')
    },
  })

  const addStakeholder = useMutation({
    mutationFn: (values: { name: string; role?: string; email?: string }) =>
      engagementsApi.addStakeholder(engagementId!, values),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['engagements', engagementId] })
      stakeholderForm.reset()
      toast.success('Stakeholder added')
    },
  })

  if (isLoading) return <Spinner />
  if (isError || !engagement) {
    return <EmptyState title="Engagement not found" description="The requested engagement is unavailable." />
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <div className="mb-2 flex items-center gap-2">
            <Badge status={engagement.status} />
            <span className="font-mono text-xs text-neutral">{engagement.reference}</span>
          </div>
          <h1 className="text-2xl font-semibold text-primary dark:text-white">{engagement.title}</h1>
          <p className="mt-1 text-sm text-neutral">
            <Link to={`/clients/${engagement.client_id}`} className="text-accent hover:underline">
              {engagement.client?.company_name || 'Client'}
            </Link>
            {' · '}
            {engagement.engagement_type}
          </p>
        </div>
        <Button variant="secondary" onClick={() => setCurrentEngagementId(engagement.id)}>
          Set as current engagement
        </Button>
      </div>

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Card>
          <div className="text-xs uppercase text-neutral">Milestone progress</div>
          <div className="mt-2 text-3xl font-semibold">
            {dashboard?.kpis?.milestones_progress ?? 0}%
          </div>
        </Card>
        <Card>
          <div className="text-xs uppercase text-neutral">Milestones</div>
          <div className="mt-2 text-3xl font-semibold">
            {dashboard?.kpis?.milestones_completed ?? 0}/{dashboard?.kpis?.milestones_total ?? 0}
          </div>
        </Card>
        <Card>
          <div className="text-xs uppercase text-neutral">Stakeholders</div>
          <div className="mt-2 text-3xl font-semibold">{dashboard?.kpis?.stakeholders_count ?? 0}</div>
        </Card>
        <Card>
          <div className="text-xs uppercase text-neutral">Frameworks</div>
          <div className="mt-2 text-3xl font-semibold">
            {dashboard?.kpis?.selected_frameworks_count ?? engagement.selected_frameworks?.length ?? 0}
          </div>
        </Card>
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card className="space-y-3 text-sm">
          <h2 className="font-semibold">Scope & objectives</h2>
          <div>
            <div className="text-xs uppercase text-neutral">Objectives</div>
            <p>{engagement.objectives || '—'}</p>
          </div>
          <div>
            <div className="text-xs uppercase text-neutral">Scope</div>
            <p>{engagement.scope || '—'}</p>
          </div>
          <div>
            <div className="text-xs uppercase text-neutral">Exclusions</div>
            <p>{engagement.exclusions || '—'}</p>
          </div>
          <div>
            <div className="text-xs uppercase text-neutral">Methodology</div>
            <p>{engagement.methodology || '—'}</p>
          </div>
          <div>
            <div className="text-xs uppercase text-neutral">Frameworks</div>
            <p>{engagement.selected_frameworks?.join(', ') || '—'}</p>
          </div>
          <div className="grid grid-cols-2 gap-3">
            <div>
              <div className="text-xs uppercase text-neutral">Start</div>
              <p>{formatDate(engagement.start_date)}</p>
            </div>
            <div>
              <div className="text-xs uppercase text-neutral">Expected end</div>
              <p>{formatDate(engagement.expected_end_date)}</p>
            </div>
          </div>
        </Card>

        <Card>
          <h2 className="mb-3 font-semibold">Milestones</h2>
          <div className="mb-4 space-y-2">
            {engagement.milestones && engagement.milestones.length > 0 ? (
              engagement.milestones.map((milestone) => (
                <div
                  key={milestone.id}
                  className="flex items-center justify-between rounded border border-slate-200 px-3 py-2 text-sm dark:border-slate-800"
                >
                  <div>
                    <div className="font-medium">{milestone.title}</div>
                    <div className="text-xs text-neutral">Due {formatDate(milestone.due_date)}</div>
                  </div>
                  <Badge status={milestone.status} />
                </div>
              ))
            ) : (
              <EmptyState title="No milestones" description="Track engagement progress with milestones." />
            )}
          </div>
          {hasPermission('engagements.manage') && (
            <form
              className="grid gap-2 sm:grid-cols-[1fr_auto_auto]"
              onSubmit={milestoneForm.handleSubmit((values) => addMilestone.mutate(values))}
            >
              <Input placeholder="Milestone title" {...milestoneForm.register('title', { required: true })} />
              <Input type="date" {...milestoneForm.register('due_date')} />
              <Button type="submit" size="sm" disabled={addMilestone.isPending}>
                Add
              </Button>
            </form>
          )}
        </Card>
      </div>

      <Card>
        <h2 className="mb-3 font-semibold">Stakeholders</h2>
        <div className="mb-4 space-y-2">
          {engagement.stakeholders && engagement.stakeholders.length > 0 ? (
            engagement.stakeholders.map((stakeholder) => (
              <div
                key={stakeholder.id}
                className="rounded border border-slate-200 px-3 py-2 text-sm dark:border-slate-800"
              >
                <div className="font-medium">{stakeholder.name}</div>
                <div className="text-xs text-neutral">
                  {[stakeholder.role, stakeholder.email, stakeholder.organization]
                    .filter(Boolean)
                    .join(' · ')}
                </div>
              </div>
            ))
          ) : (
            <EmptyState title="No stakeholders" description="Record client and third-party stakeholders." />
          )}
        </div>
        {hasPermission('engagements.manage') && (
          <form
            className="grid gap-2 md:grid-cols-4"
            onSubmit={stakeholderForm.handleSubmit((values) => addStakeholder.mutate(values))}
          >
            <Input placeholder="Name" {...stakeholderForm.register('name', { required: true })} />
            <Input placeholder="Role" {...stakeholderForm.register('role')} />
            <Input placeholder="Email" type="email" {...stakeholderForm.register('email')} />
            <Button type="submit" disabled={addStakeholder.isPending}>
              Add stakeholder
            </Button>
          </form>
        )}
      </Card>
    </div>
  )
}

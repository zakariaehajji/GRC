import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { dashboardApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Spinner } from '@/components/ui/Spinner'
import { formatDate } from '@/lib/utils'

function Kpi({ label, value, hint }: { label: string; value: number | string; hint?: string }) {
  return (
    <Card>
      <div className="text-xs font-medium tracking-wide text-neutral uppercase">{label}</div>
      <div className="mt-2 text-3xl font-semibold text-primary dark:text-white">{value}</div>
      {hint && <div className="mt-1 text-xs text-neutral">{hint}</div>}
    </Card>
  )
}

export function OverviewPage() {
  const { data, isLoading, isError } = useQuery({
    queryKey: ['dashboard', 'overview'],
    queryFn: dashboardApi.overview,
  })

  if (isLoading) return <Spinner />
  if (isError || !data) {
    return <EmptyState title="Unable to load dashboard" description="Check API connectivity and try again." />
  }

  const { kpis, recent_clients, recent_engagements } = data

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-primary dark:text-white">Consulting overview</h1>
        <p className="mt-1 text-sm text-neutral">
          Cross-client workspace for active consulting engagements. Later-phase KPIs remain at zero until those modules ship.
        </p>
      </div>

      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Kpi label="Total clients" value={kpis.total_clients} />
        <Kpi label="Active engagements" value={kpis.active_engagements} />
        <Kpi label="Critical risks" value={kpis.critical_risks} />
        <Kpi label="Open findings" value={kpis.open_findings} />
        <Kpi label="Assets" value={kpis.total_assets} />
        <Kpi label="Assessments completed" value={kpis.assessments_completed} />
        <Kpi label="Overdue actions" value={kpis.overdue_actions} />
        <Kpi label="Maturity score" value={kpis.maturity_score ?? 0} />
      </div>

      <div className="grid gap-4 lg:grid-cols-2">
        <Card>
          <div className="mb-4 flex items-center justify-between">
            <h2 className="font-semibold">Recent clients</h2>
            <Link to="/clients" className="text-sm text-accent hover:underline">
              View all
            </Link>
          </div>
          {recent_clients.length === 0 ? (
            <EmptyState title="No clients yet" description="Create your first enterprise client to begin." />
          ) : (
            <div className="space-y-3">
              {recent_clients.map((client) => (
                <Link
                  key={client.id}
                  to={`/clients/${client.id}`}
                  className="flex items-center justify-between rounded-md border border-slate-200 px-3 py-2 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50"
                >
                  <div>
                    <div className="font-medium">{client.company_name}</div>
                    <div className="text-xs text-neutral">
                      {[client.city, client.country].filter(Boolean).join(', ') || '—'}
                    </div>
                  </div>
                  <Badge status={client.status} />
                </Link>
              ))}
            </div>
          )}
        </Card>

        <Card>
          <div className="mb-4 flex items-center justify-between">
            <h2 className="font-semibold">Recent engagements</h2>
            <Link to="/engagements" className="text-sm text-accent hover:underline">
              View all
            </Link>
          </div>
          {recent_engagements.length === 0 ? (
            <EmptyState title="No engagements yet" description="Open a consulting mission for a client." />
          ) : (
            <div className="space-y-3">
              {recent_engagements.map((engagement) => (
                <Link
                  key={engagement.id}
                  to={`/engagements/${engagement.id}`}
                  className="flex items-center justify-between rounded-md border border-slate-200 px-3 py-2 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/50"
                >
                  <div>
                    <div className="font-medium">{engagement.title}</div>
                    <div className="text-xs text-neutral">
                      {engagement.reference} · {formatDate(engagement.created_at)}
                    </div>
                  </div>
                  <Badge status={engagement.status} />
                </Link>
              ))}
            </div>
          )}
        </Card>
      </div>
    </div>
  )
}

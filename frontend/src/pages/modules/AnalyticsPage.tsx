import { useQuery } from '@tanstack/react-query'
import { Card } from '@/components/ui/Card'
import { Spinner } from '@/components/ui/Spinner'
import { dashboardApi } from '@/lib/api'

export function AnalyticsPage() {
  const { data, isLoading } = useQuery({
    queryKey: ['dashboard', 'overview'],
    queryFn: dashboardApi.overview,
  })

  if (isLoading || !data) return <Spinner />

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-primary dark:text-white">Analytics</h1>
        <p className="mt-1 text-sm text-neutral">Consultant-wide analytics across authorized clients only.</p>
      </div>
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {Object.entries(data.kpis).map(([key, value]) => (
          <Card key={key}>
            <div className="text-xs uppercase text-neutral">{key.replaceAll('_', ' ')}</div>
            <div className="mt-2 text-2xl font-semibold">{value as number}</div>
          </Card>
        ))}
      </div>
      <div className="grid gap-4 md:grid-cols-3">
        <Card>
          <h2 className="mb-3 font-semibold">Risk distribution</h2>
          {Object.entries((data as any).risk_distribution || {}).map(([k, v]) => (
            <div key={k} className="mb-1 flex justify-between text-sm">
              <span className="capitalize">{k}</span><span>{v as number}</span>
            </div>
          ))}
        </Card>
        <Card>
          <h2 className="mb-3 font-semibold">Findings by severity</h2>
          {Object.entries((data as any).findings_by_severity || {}).map(([k, v]) => (
            <div key={k} className="mb-1 flex justify-between text-sm">
              <span className="capitalize">{k}</span><span>{v as number}</span>
            </div>
          ))}
        </Card>
        <Card>
          <h2 className="mb-3 font-semibold">Actions by status</h2>
          {Object.entries((data as any).actions_by_status || {}).map(([k, v]) => (
            <div key={k} className="mb-1 flex justify-between text-sm">
              <span className="capitalize">{k.replaceAll('_', ' ')}</span><span>{v as number}</span>
            </div>
          ))}
        </Card>
      </div>
    </div>
  )
}

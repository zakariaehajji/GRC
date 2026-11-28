import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Plus, Search } from 'lucide-react'
import { engagementsApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { useAuth } from '@/context/AuthContext'
import { apiErrorMessage } from '@/lib/errors'
import { formatDate } from '@/lib/utils'

export function EngagementsPage() {
  const { hasPermission } = useAuth()
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')

  useEffect(() => {
    const handle = window.setTimeout(() => setDebouncedSearch(search), 250)
    return () => window.clearTimeout(handle)
  }, [search])

  const { data, isLoading, isError, error } = useQuery({
    queryKey: ['engagements', debouncedSearch, status],
    queryFn: () =>
      engagementsApi.list({
        search: debouncedSearch || undefined,
        status: status || undefined,
        per_page: 50,
      }),
  })

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold text-primary dark:text-white">Engagements</h1>
          <p className="mt-1 text-sm text-neutral">Consulting missions with scoped workspaces per client.</p>
        </div>
        {hasPermission('engagements.manage') && (
          <Link to="/engagements/new">
            <Button>
              <Plus className="h-4 w-4" />
              New engagement
            </Button>
          </Link>
        )}
      </div>

      <Card className="flex flex-wrap gap-3">
        <div className="relative min-w-[240px] flex-1">
          <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-neutral" />
          <Input
            className="pl-9"
            placeholder="Search reference, title, type…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>
        <div className="w-56">
          <Select value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="">All statuses</option>
            <option value="draft">Draft</option>
            <option value="planning">Planning</option>
            <option value="in_progress">In progress</option>
            <option value="under_review">Under review</option>
            <option value="awaiting_client_validation">Awaiting client validation</option>
            <option value="completed">Completed</option>
            <option value="archived">Archived</option>
          </Select>
        </div>
      </Card>

      {isLoading && <Spinner />}
      {isError && (
        <EmptyState
          title="Failed to load engagements"
          description={apiErrorMessage(error, 'Verify the API is running and retry.')}
        />
      )}
      {!isLoading && data && data.data.length === 0 && (
        <EmptyState
          title="No engagements found"
          description="Create an engagement for a client."
          action={
            hasPermission('engagements.manage') ? (
              <Link to="/engagements/new">
                <Button>New engagement</Button>
              </Link>
            ) : undefined
          }
        />
      )}

      {!isLoading && data && data.data.length > 0 && (
        <Card className="overflow-x-auto p-0">
          <table className="min-w-full text-left text-sm">
            <thead className="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-neutral dark:border-slate-800 dark:bg-slate-900">
              <tr>
                <th className="px-4 py-3 font-medium">Reference</th>
                <th className="px-4 py-3 font-medium">Title</th>
                <th className="px-4 py-3 font-medium">Client</th>
                <th className="px-4 py-3 font-medium">Type</th>
                <th className="px-4 py-3 font-medium">Status</th>
                <th className="px-4 py-3 font-medium">Start</th>
              </tr>
            </thead>
            <tbody>
              {data.data.map((engagement) => (
                <tr key={engagement.id} className="border-b border-slate-100 dark:border-slate-800">
                  <td className="px-4 py-3 font-mono text-xs">{engagement.reference}</td>
                  <td className="px-4 py-3">
                    <Link
                      to={`/engagements/${engagement.id}`}
                      className="font-medium text-accent hover:underline"
                    >
                      {engagement.title}
                    </Link>
                  </td>
                  <td className="px-4 py-3">{engagement.client?.company_name || '—'}</td>
                  <td className="px-4 py-3">{engagement.engagement_type}</td>
                  <td className="px-4 py-3">
                    <Badge status={engagement.status} />
                  </td>
                  <td className="px-4 py-3">{formatDate(engagement.start_date)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </div>
  )
}

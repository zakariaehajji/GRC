import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Plus, Search } from 'lucide-react'
import { clientsApi } from '@/lib/api'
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

export function ClientsPage() {
  const { hasPermission } = useAuth()
  const [search, setSearch] = useState('')
  const [status, setStatus] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')

  useEffect(() => {
    const handle = window.setTimeout(() => setDebouncedSearch(search), 250)
    return () => window.clearTimeout(handle)
  }, [search])

  const { data, isLoading, isError, error } = useQuery({
    queryKey: ['clients', debouncedSearch, status],
    queryFn: () =>
      clientsApi.list({
        search: debouncedSearch || undefined,
        status: status || undefined,
        per_page: 50,
      }),
  })

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold text-primary dark:text-white">Clients</h1>
          <p className="mt-1 text-sm text-neutral">Enterprise organizations receiving consulting services.</p>
        </div>
        {hasPermission('clients.manage') && (
          <Link to="/clients/new">
            <Button>
              <Plus className="h-4 w-4" />
              New client
            </Button>
          </Link>
        )}
      </div>

      <Card className="flex flex-wrap gap-3">
        <div className="relative min-w-[240px] flex-1">
          <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-neutral" />
          <Input
            className="pl-9"
            placeholder="Search company, industry, city…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>
        <div className="w-44">
          <Select value={status} onChange={(e) => setStatus(e.target.value)}>
            <option value="">All statuses</option>
            <option value="active">Active</option>
            <option value="archived">Archived</option>
          </Select>
        </div>
      </Card>

      {isLoading && <Spinner />}
      {isError && (
        <EmptyState
          title="Failed to load clients"
          description={apiErrorMessage(error, 'Verify the API is running and retry.')}
        />
      )}
      {!isLoading && data && data.data.length === 0 && (
        <EmptyState
          title="No clients found"
          description="Create a client or adjust your filters."
          action={
            hasPermission('clients.manage') ? (
              <Link to="/clients/new">
                <Button>New client</Button>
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
                <th className="px-4 py-3 font-medium">Company</th>
                <th className="px-4 py-3 font-medium">Industry</th>
                <th className="px-4 py-3 font-medium">Location</th>
                <th className="px-4 py-3 font-medium">Engagements</th>
                <th className="px-4 py-3 font-medium">Status</th>
                <th className="px-4 py-3 font-medium">Created</th>
              </tr>
            </thead>
            <tbody>
              {data.data.map((client) => (
                <tr key={client.id} className="border-b border-slate-100 dark:border-slate-800">
                  <td className="px-4 py-3">
                    <Link to={`/clients/${client.id}`} className="font-medium text-accent hover:underline">
                      {client.company_name}
                    </Link>
                    <div className="text-xs text-neutral">{client.main_contact_name || '—'}</div>
                  </td>
                  <td className="px-4 py-3">{client.industry || '—'}</td>
                  <td className="px-4 py-3">
                    {[client.city, client.country].filter(Boolean).join(', ') || '—'}
                  </td>
                  <td className="px-4 py-3">{client.engagements_count ?? 0}</td>
                  <td className="px-4 py-3">
                    <Badge status={client.status} />
                  </td>
                  <td className="px-4 py-3">{formatDate(client.created_at)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </div>
  )
}

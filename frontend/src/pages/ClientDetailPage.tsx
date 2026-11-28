import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { toast } from 'sonner'
import { clientsApi } from '@/lib/api'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Spinner } from '@/components/ui/Spinner'
import { useAuth } from '@/context/AuthContext'
import { formatDate } from '@/lib/utils'

const tabs = ['Overview', 'Organization', 'Contacts', 'Engagements', 'Documents', 'History'] as const

export function ClientDetailPage() {
  const { clientId } = useParams()
  const { hasPermission } = useAuth()
  const [tab, setTab] = useState<(typeof tabs)[number]>('Overview')
  const queryClient = useQueryClient()

  const { data: client, isLoading, isError } = useQuery({
    queryKey: ['clients', clientId],
    queryFn: () => clientsApi.get(clientId!),
    enabled: Boolean(clientId),
  })

  const archiveMutation = useMutation({
    mutationFn: async () => {
      if (!client) return
      return client.status === 'archived'
        ? clientsApi.restore(client.id)
        : clientsApi.archive(client.id)
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ['clients', clientId] })
      toast.success('Client status updated')
    },
  })

  if (isLoading) return <Spinner />
  if (isError || !client) {
    return <EmptyState title="Client not found" description="The requested client record is unavailable." />
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <div className="mb-2 flex items-center gap-2">
            <Badge status={client.status} />
            <span className="text-xs text-neutral">Created {formatDate(client.created_at)}</span>
          </div>
          <h1 className="text-2xl font-semibold text-primary dark:text-white">{client.company_name}</h1>
          <p className="mt-1 text-sm text-neutral">
            {[client.industry, client.city, client.country].filter(Boolean).join(' · ') || 'Enterprise profile'}
          </p>
        </div>
        <div className="flex gap-2">
          {hasPermission('clients.manage') && (
            <>
              <Link to={`/clients/${client.id}/edit`}>
                <Button variant="secondary">Edit</Button>
              </Link>
              <Button variant="secondary" onClick={() => archiveMutation.mutate()}>
                {client.status === 'archived' ? 'Restore' : 'Archive'}
              </Button>
              <Link to={`/engagements/new?client_id=${client.id}`}>
                <Button>New engagement</Button>
              </Link>
            </>
          )}
        </div>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-slate-200 pb-2 dark:border-slate-800">
        {tabs.map((item) => (
          <button
            key={item}
            type="button"
            onClick={() => setTab(item)}
            className={`rounded-md px-3 py-1.5 text-sm ${
              tab === item
                ? 'bg-secondary text-white'
                : 'text-neutral hover:bg-slate-100 dark:hover:bg-slate-800'
            }`}
          >
            {item}
          </button>
        ))}
      </div>

      {tab === 'Overview' && (
        <div className="grid gap-4 lg:grid-cols-3">
          <Card className="lg:col-span-2 space-y-3">
            <h2 className="font-semibold">Company profile</h2>
            <p className="text-sm text-slate-700 dark:text-slate-300">
              {client.description || 'No description provided.'}
            </p>
            <p className="text-sm text-slate-700 dark:text-slate-300">
              <span className="font-medium">Business activities:</span>{' '}
              {client.business_activities || '—'}
            </p>
          </Card>
          <Card className="space-y-2 text-sm">
            <h2 className="font-semibold">Key details</h2>
            <div>Legal name: {client.legal_name || '—'}</div>
            <div>Employees: {client.employee_count ?? '—'}</div>
            <div>Size: {client.company_size || '—'}</div>
            <div>Website: {client.website || '—'}</div>
            <div>Email: {client.email || '—'}</div>
            <div>Phone: {client.telephone || '—'}</div>
            <div>Main contact: {client.main_contact_name || '—'}</div>
          </Card>
        </div>
      )}

      {tab === 'Organization' && (
        <div className="grid gap-4 md:grid-cols-2">
          <Card>
            <h2 className="mb-3 font-semibold">Departments</h2>
            {client.departments && client.departments.length > 0 ? (
              <ul className="space-y-2 text-sm">
                {client.departments.map((d) => (
                  <li key={d.id} className="rounded border border-slate-200 px-3 py-2 dark:border-slate-800">
                    <div className="font-medium">{d.name}</div>
                    <div className="text-xs text-neutral">{d.manager_name || 'No manager listed'}</div>
                  </li>
                ))}
              </ul>
            ) : (
              <EmptyState title="No departments yet" description="Expanded in Phase 2 enterprise discovery." />
            )}
          </Card>
          <Card>
            <h2 className="mb-3 font-semibold">Locations</h2>
            {client.locations && client.locations.length > 0 ? (
              <ul className="space-y-2 text-sm">
                {client.locations.map((l) => (
                  <li key={l.id} className="rounded border border-slate-200 px-3 py-2 dark:border-slate-800">
                    <div className="font-medium">{l.name}</div>
                    <div className="text-xs text-neutral">
                      {[l.city, l.country].filter(Boolean).join(', ') || '—'}
                    </div>
                  </li>
                ))}
              </ul>
            ) : (
              <EmptyState title="No locations yet" description="Expanded in Phase 2 enterprise discovery." />
            )}
          </Card>
        </div>
      )}

      {tab === 'Contacts' && (
        <Card>
          <h2 className="mb-3 font-semibold">Contacts</h2>
          {client.contacts && client.contacts.length > 0 ? (
            <div className="space-y-2">
              {client.contacts.map((contact) => (
                <div
                  key={contact.id}
                  className="flex items-center justify-between rounded border border-slate-200 px-3 py-2 text-sm dark:border-slate-800"
                >
                  <div>
                    <div className="font-medium">
                      {contact.name}
                      {contact.is_primary && <span className="ml-2 text-xs text-accent">Primary</span>}
                    </div>
                    <div className="text-xs text-neutral">
                      {[contact.title, contact.department, contact.email].filter(Boolean).join(' · ')}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          ) : (
            <EmptyState title="No contacts" description="Add contacts from the API or upcoming contact form." />
          )}
        </Card>
      )}

      {tab === 'Engagements' && (
        <Card>
          <h2 className="mb-3 font-semibold">Engagement history</h2>
          {client.engagements && client.engagements.length > 0 ? (
            <div className="space-y-2">
              {client.engagements.map((engagement) => (
                <Link
                  key={engagement.id}
                  to={`/engagements/${engagement.id}`}
                  className="flex items-center justify-between rounded border border-slate-200 px-3 py-2 hover:bg-slate-50 dark:border-slate-800 dark:hover:bg-slate-800/40"
                >
                  <div>
                    <div className="font-medium">{engagement.title}</div>
                    <div className="text-xs text-neutral">
                      {engagement.reference} · {engagement.engagement_type}
                    </div>
                  </div>
                  <Badge status={engagement.status} />
                </Link>
              ))}
            </div>
          ) : (
            <EmptyState title="No engagements" description="Create an engagement for this client." />
          )}
        </Card>
      )}

      {(tab === 'Documents' || tab === 'History') && (
        <EmptyState
          title={`${tab} arrives in later phases`}
          description={
            tab === 'Documents'
              ? 'Evidence repository is planned for Phase 3.'
              : 'Immutable audit history views expand with Phase 1+ audit log UI.'
          }
        />
      )}
    </div>
  )
}

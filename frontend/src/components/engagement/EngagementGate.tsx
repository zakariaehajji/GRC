import type { ReactNode } from 'react'
import { Link } from 'react-router-dom'
import { EmptyState } from '@/components/ui/EmptyState'
import { Button } from '@/components/ui/Button'
import { Select } from '@/components/ui/Select'
import { useCurrentEngagementId } from '@/hooks/useCurrentEngagementId'

export function EngagementGate({
  title,
  description,
  children,
}: {
  title: string
  description: string
  children: (engagementId: string) => ReactNode
}) {
  const { engagementId, engagements, setCurrentEngagementId, currentEngagement } =
    useCurrentEngagementId()

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold text-primary dark:text-white">{title}</h1>
          <p className="mt-1 text-sm text-neutral">{description}</p>
        </div>
        <div className="w-72">
          <label className="mb-1 block text-xs font-medium uppercase text-neutral">Engagement</label>
          <Select
            value={engagementId ?? ''}
            onChange={(e) => setCurrentEngagementId(e.target.value || null)}
          >
            <option value="">Select engagement</option>
            {engagements.map((engagement) => (
              <option key={engagement.id} value={engagement.id}>
                {engagement.reference} — {engagement.title}
              </option>
            ))}
          </Select>
        </div>
      </div>

      {!engagementId ? (
        <EmptyState
          title="Engagement required"
          description="Choose an engagement in the selector above to open this module with the correct client scope."
          action={
            <Link to="/engagements/new">
              <Button>Create engagement</Button>
            </Link>
          }
        />
      ) : (
        <>
          <div className="text-xs text-neutral">
            Working in {currentEngagement?.reference} · {currentEngagement?.title}
            {currentEngagement?.client?.company_name
              ? ` · ${currentEngagement.client.company_name}`
              : ''}
          </div>
          {children(engagementId)}
        </>
      )}
    </div>
  )
}

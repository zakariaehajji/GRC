import { useEngagementContext } from '@/context/EngagementContext'
import { useSearchParams } from 'react-router-dom'

export function useCurrentEngagementId() {
  const [params] = useSearchParams()
  const { currentEngagementId, engagements, setCurrentEngagementId } = useEngagementContext()
  const fromQuery = params.get('engagement_id')
  const engagementId = fromQuery || currentEngagementId || engagements[0]?.id || null

  return {
    engagementId,
    engagements,
    setCurrentEngagementId,
    currentEngagement: engagements.find((e) => e.id === engagementId) ?? null,
  }
}

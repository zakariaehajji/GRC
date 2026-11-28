import {
  createContext,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from 'react'
import { useQuery } from '@tanstack/react-query'
import { engagementsApi } from '@/lib/api'
import type { Engagement } from '@/types'

type EngagementContextValue = {
  currentEngagementId: string | null
  setCurrentEngagementId: (id: string | null) => void
  currentEngagement: Engagement | null
  engagements: Engagement[]
}

const EngagementContext = createContext<EngagementContextValue | undefined>(undefined)
const STORAGE_KEY = 'grc_current_engagement'

export function EngagementProvider({ children }: { children: ReactNode }) {
  const [currentEngagementId, setCurrentEngagementIdState] = useState<string | null>(
    () => localStorage.getItem(STORAGE_KEY),
  )

  const { data } = useQuery({
    queryKey: ['engagements', 'selector'],
    queryFn: () => engagementsApi.list({ per_page: 100, sort: 'created_at', direction: 'desc' }),
  })

  const engagements = data?.data ?? []
  const currentEngagement = engagements.find((e) => e.id === currentEngagementId) ?? null

  useEffect(() => {
    if (currentEngagementId && engagements.length > 0) {
      const exists = engagements.some((e) => e.id === currentEngagementId)
      if (!exists) {
        setCurrentEngagementIdState(null)
        localStorage.removeItem(STORAGE_KEY)
      }
    }
  }, [currentEngagementId, engagements])

  const setCurrentEngagementId = (id: string | null) => {
    setCurrentEngagementIdState(id)
    if (id) localStorage.setItem(STORAGE_KEY, id)
    else localStorage.removeItem(STORAGE_KEY)
  }

  const value = useMemo(
    () => ({ currentEngagementId, setCurrentEngagementId, currentEngagement, engagements }),
    [currentEngagementId, currentEngagement, engagements],
  )

  return <EngagementContext.Provider value={value}>{children}</EngagementContext.Provider>
}

export function useEngagementContext() {
  const ctx = useContext(EngagementContext)
  if (!ctx) throw new Error('useEngagementContext must be used within EngagementProvider')
  return ctx
}

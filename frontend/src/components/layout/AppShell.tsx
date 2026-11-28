import { useMemo, useState } from 'react'
import { Outlet, useLocation, useParams } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Sidebar } from '@/components/layout/Sidebar'
import { Topbar } from '@/components/layout/Topbar'
import { useEngagementContext } from '@/context/EngagementContext'
import { clientsApi } from '@/lib/api'

const moduleLabels: Record<string, string> = {
  'enterprise-discovery': 'Enterprise Discovery',
  assessments: 'Assessments',
  questionnaires: 'Questionnaires',
  assets: 'Asset Inventory',
  evidence: 'Evidence Repository',
  risks: 'Risk Management',
  frameworks: 'Frameworks & Compliance',
  governance: 'Governance & Policies',
  audits: 'Audit Management',
  findings: 'Findings',
  actions: 'Corrective Actions',
  maturity: 'Maturity Assessment',
  ai: 'AI Assistant',
  reports: 'Reports',
  analytics: 'Analytics',
}

export function AppShell() {
  const [collapsed, setCollapsed] = useState(false)
  const location = useLocation()
  const params = useParams()
  const { currentEngagement } = useEngagementContext()

  const clientId = params.clientId
  const { data: client } = useQuery({
    queryKey: ['clients', clientId, 'breadcrumb'],
    queryFn: () => clientsApi.get(clientId!),
    enabled: Boolean(clientId),
  })

  const breadcrumbs = useMemo(() => {
    const path = location.pathname

    if (path === '/') return ['Overview']
    if (path === '/clients') return ['Clients']
    if (path === '/clients/new') return ['Clients', 'New']
    if (path.startsWith('/clients/') && path.endsWith('/edit')) {
      return ['Clients', client?.company_name || 'Profile', 'Edit']
    }
    if (path.startsWith('/clients/')) {
      return ['Clients', client?.company_name || 'Profile']
    }
    if (path === '/engagements') return ['Engagements']
    if (path === '/engagements/new') return ['Engagements', 'New']
    if (path.startsWith('/engagements/')) {
      const clientName = currentEngagement?.client?.company_name
      return [
        'Engagements',
        ...(clientName ? [clientName] : []),
        currentEngagement?.reference || 'Workspace',
      ]
    }
    if (path.startsWith('/modules/')) {
      const slug = path.replace('/modules/', '').split('/')[0]
      const moduleName = moduleLabels[slug] || 'Module'
      const clientName = currentEngagement?.client?.company_name
      if (currentEngagement) {
        return [
          moduleName,
          ...(clientName ? [clientName] : []),
          currentEngagement.reference,
        ]
      }
      return [moduleName, 'Select engagement']
    }
    if (path === '/settings') return ['Settings']
    return ['Workspace']
  }, [location.pathname, client?.company_name, currentEngagement])

  return (
    <div className="flex min-h-screen bg-surface dark:bg-dark-bg">
      <Sidebar collapsed={collapsed} />
      <div className="flex min-w-0 flex-1 flex-col">
        <Topbar onToggleSidebar={() => setCollapsed((v) => !v)} breadcrumbs={breadcrumbs} />
        <main className="flex-1 overflow-auto p-4 md:p-6">
          <Outlet />
        </main>
      </div>
    </div>
  )
}

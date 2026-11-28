import { NavLink } from 'react-router-dom'
import {
  Activity,
  BarChart3,
  Briefcase,
  Building2,
  ClipboardList,
  FileSearch,
  FileText,
  FolderLock,
  LayoutDashboard,
  ListChecks,
  Network,
  Scale,
  Settings,
  ShieldAlert,
  ShieldCheck,
  Smartphone,
  Sparkles,
  Target,
  Users,
  Wrench,
} from 'lucide-react'
import { cn } from '@/lib/utils'

const sections = [
  {
    title: 'Workspace',
    items: [
      { to: '/', label: 'Overview', icon: LayoutDashboard },
      { to: '/field', label: 'Field Work (mobile)', icon: Smartphone },
      { to: '/clients', label: 'Clients', icon: Building2 },
      { to: '/engagements', label: 'Engagements', icon: Briefcase },
    ],
  },
  {
    title: 'Discovery',
    items: [
      { to: '/modules/enterprise-discovery', label: 'Enterprise Discovery', icon: Network },
      { to: '/modules/assessments', label: 'Assessments', icon: ClipboardList },
      { to: '/modules/questionnaires', label: 'Questionnaires', icon: ListChecks },
      { to: '/modules/assets', label: 'Asset Inventory', icon: FolderLock },
      { to: '/modules/evidence', label: 'Evidence Repository', icon: FileSearch },
    ],
  },
  {
    title: 'GRC',
    items: [
      { to: '/modules/risks', label: 'Risk Management', icon: ShieldAlert },
      { to: '/modules/frameworks', label: 'Frameworks & Compliance', icon: Scale },
      { to: '/modules/governance', label: 'Governance & Policies', icon: FileText },
      { to: '/modules/audits', label: 'Audit Management', icon: ShieldCheck },
      { to: '/modules/findings', label: 'Findings', icon: Target },
      { to: '/modules/actions', label: 'Corrective Actions', icon: Wrench },
      { to: '/modules/maturity', label: 'Maturity Assessment', icon: Activity },
    ],
  },
  {
    title: 'Insights',
    items: [
      { to: '/modules/ai', label: 'AI Assistant', icon: Sparkles },
      { to: '/modules/reports', label: 'Reports', icon: FileText },
      { to: '/modules/analytics', label: 'Analytics', icon: BarChart3 },
      { to: '/settings', label: 'Settings', icon: Settings },
    ],
  },
]

type Props = { collapsed: boolean }

export function Sidebar({ collapsed }: Props) {
  return (
    <aside
      className={cn(
        'flex h-full flex-col border-r border-slate-800 bg-primary text-slate-100 transition-all',
        collapsed ? 'w-[72px]' : 'w-64',
      )}
    >
      <div className="border-b border-white/10 px-4 py-5">
        <div className="flex items-center gap-3">
          <div className="flex h-9 w-9 items-center justify-center rounded-md bg-accent text-sm font-bold">GRC</div>
          {!collapsed && (
            <div>
              <div className="text-sm font-semibold tracking-wide">GRC Consultant OS</div>
              <div className="text-xs text-slate-300">Consulting workspace</div>
            </div>
          )}
        </div>
      </div>

      <nav className="flex-1 overflow-y-auto px-2 py-4">
        {sections.map((section) => (
          <div key={section.title} className="mb-5">
            {!collapsed && (
              <div className="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                {section.title}
              </div>
            )}
            <div className="space-y-1">
              {section.items.map((item) => {
                const Icon = item.icon
                return (
                  <NavLink
                    key={item.to}
                    to={item.to}
                    end={item.to === '/'}
                    className={({ isActive }) =>
                      cn(
                        'flex items-center gap-3 rounded-md px-3 py-2 text-sm transition',
                        collapsed && 'justify-center px-2',
                        isActive
                          ? 'bg-secondary text-white'
                          : 'text-slate-300 hover:bg-white/5 hover:text-white',
                      )
                    }
                    title={item.label}
                  >
                    <Icon className="h-4 w-4 shrink-0" />
                    {!collapsed && <span className="truncate">{item.label}</span>}
                  </NavLink>
                )
              })}
            </div>
          </div>
        ))}
      </nav>

      {!collapsed && (
        <div className="border-t border-white/10 px-4 py-3 text-xs text-slate-400">
          <div className="flex items-center gap-2">
            <Users className="h-3.5 w-3.5" />
            Consultant-operated platform
          </div>
        </div>
      )}
    </aside>
  )
}

import { useEffect, useRef, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useQuery } from '@tanstack/react-query'
import { Bell, Menu, Moon, Search, Sun } from 'lucide-react'
import { useAuth } from '@/context/AuthContext'
import { useEngagementContext } from '@/context/EngagementContext'
import { useTheme } from '@/context/ThemeContext'
import { Button } from '@/components/ui/Button'
import { Select } from '@/components/ui/Select'
import { searchApi } from '@/lib/api'

type Props = {
  onToggleSidebar: () => void
  breadcrumbs?: string[]
}

export function Topbar({ onToggleSidebar, breadcrumbs = ['Overview'] }: Props) {
  const { user, logout } = useAuth()
  const { theme, toggleTheme } = useTheme()
  const { engagements, currentEngagementId, setCurrentEngagementId } = useEngagementContext()
  const navigate = useNavigate()
  const [query, setQuery] = useState('')
  const [debounced, setDebounced] = useState('')
  const [open, setOpen] = useState(false)
  const boxRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    const handle = window.setTimeout(() => setDebounced(query.trim()), 250)
    return () => window.clearTimeout(handle)
  }, [query])

  useEffect(() => {
    const onDoc = (event: MouseEvent) => {
      if (!boxRef.current?.contains(event.target as Node)) setOpen(false)
    }
    document.addEventListener('mousedown', onDoc)
    return () => document.removeEventListener('mousedown', onDoc)
  }, [])

  const { data: results, isFetching } = useQuery({
    queryKey: ['global-search', debounced],
    queryFn: () => searchApi.query(debounced),
    enabled: debounced.length >= 2,
  })

  const go = (path: string) => {
    setOpen(false)
    setQuery('')
    navigate(path)
  }

  return (
    <header className="flex h-16 items-center gap-4 border-b border-slate-200 bg-white/90 px-4 backdrop-blur dark:border-slate-800 dark:bg-slate-950/80">
      <Button variant="ghost" size="sm" onClick={onToggleSidebar} aria-label="Toggle sidebar">
        <Menu className="h-4 w-4" />
      </Button>

      <div className="hidden min-w-0 flex-1 md:block">
        <div className="text-xs uppercase tracking-wide text-neutral">GRC Consultant OS</div>
        <nav aria-label="Breadcrumb" className="truncate text-sm font-medium text-slate-900 dark:text-slate-100">
          {breadcrumbs.map((crumb, index) => (
            <span key={`${crumb}-${index}`}>
              {index > 0 ? <span className="mx-1 text-neutral">/</span> : null}
              <span className={index === breadcrumbs.length - 1 ? '' : 'text-neutral'}>{crumb}</span>
            </span>
          ))}
        </nav>
      </div>

      <div className="relative hidden max-w-sm flex-1 lg:block" ref={boxRef}>
        <Search className="pointer-events-none absolute top-2.5 left-3 h-4 w-4 text-neutral" />
        <input
          className="w-full rounded-md border border-slate-300 bg-slate-50 py-2 pr-3 pl-9 text-sm outline-none ring-accent focus:ring-2 dark:border-slate-700 dark:bg-slate-900"
          placeholder="Search clients and engagements…"
          value={query}
          onChange={(e) => {
            setQuery(e.target.value)
            setOpen(true)
          }}
          onFocus={() => setOpen(true)}
        />
        {open && debounced.length >= 2 && (
          <div className="absolute z-40 mt-1 max-h-80 w-full overflow-auto rounded-md border border-slate-200 bg-white shadow-lg dark:border-slate-700 dark:bg-slate-950">
            {isFetching && <div className="px-3 py-2 text-xs text-neutral">Searching…</div>}
            {!isFetching && (results?.clients.length ?? 0) === 0 && (results?.engagements.length ?? 0) === 0 && (
              <div className="px-3 py-2 text-xs text-neutral">No matches for “{debounced}”</div>
            )}
            {(results?.clients.length ?? 0) > 0 && (
              <div className="border-b border-slate-100 px-3 py-2 dark:border-slate-800">
                <div className="mb-1 text-[10px] font-semibold uppercase tracking-wide text-neutral">Clients</div>
                {results?.clients.map((client) => (
                  <button
                    key={client.id}
                    type="button"
                    className="block w-full rounded px-2 py-1.5 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-900"
                    onClick={() => go(`/clients/${client.id}`)}
                  >
                    <div className="font-medium">{client.company_name}</div>
                    <div className="text-xs text-neutral">
                      {[client.industry, client.city].filter(Boolean).join(' · ') || client.status}
                    </div>
                  </button>
                ))}
              </div>
            )}
            {(results?.engagements.length ?? 0) > 0 && (
              <div className="px-3 py-2">
                <div className="mb-1 text-[10px] font-semibold uppercase tracking-wide text-neutral">
                  Engagements
                </div>
                {results?.engagements.map((engagement) => (
                  <button
                    key={engagement.id}
                    type="button"
                    className="block w-full rounded px-2 py-1.5 text-left text-sm hover:bg-slate-100 dark:hover:bg-slate-900"
                    onClick={() => {
                      setCurrentEngagementId(engagement.id)
                      go(`/engagements/${engagement.id}`)
                    }}
                  >
                    <div className="font-medium">
                      {engagement.reference} — {engagement.title}
                    </div>
                    <div className="text-xs text-neutral">{engagement.client?.company_name || engagement.status}</div>
                  </button>
                ))}
              </div>
            )}
          </div>
        )}
      </div>

      <div className="w-56">
        <Select
          value={currentEngagementId ?? ''}
          onChange={(e) => setCurrentEngagementId(e.target.value || null)}
          aria-label="Current engagement"
        >
          <option value="">All engagements</option>
          {engagements.map((engagement) => (
            <option key={engagement.id} value={engagement.id}>
              {engagement.reference} — {engagement.title}
            </option>
          ))}
        </Select>
      </div>

      <Button variant="ghost" size="sm" onClick={toggleTheme} aria-label="Toggle theme">
        {theme === 'dark' ? <Sun className="h-4 w-4" /> : <Moon className="h-4 w-4" />}
      </Button>

      <Button variant="ghost" size="sm" aria-label="Notifications" disabled title="Notifications later">
        <Bell className="h-4 w-4" />
      </Button>

      <div className="flex items-center gap-3 border-l border-slate-200 pl-3 dark:border-slate-700">
        <div className="hidden text-right sm:block">
          <div className="text-sm font-medium">{user?.name}</div>
          <div className="text-xs text-neutral">{user?.email}</div>
        </div>
        <Link to="/settings">
          <div className="flex h-9 w-9 items-center justify-center rounded-full bg-secondary text-xs font-semibold text-white">
            {user?.name?.slice(0, 2).toUpperCase() ?? 'GR'}
          </div>
        </Link>
        <Button variant="secondary" size="sm" onClick={() => void logout()}>
          Logout
        </Button>
      </div>
    </header>
  )
}

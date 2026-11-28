import { Card } from '@/components/ui/Card'
import { useAuth } from '@/context/AuthContext'
import { useTheme } from '@/context/ThemeContext'
import { Button } from '@/components/ui/Button'

export function SettingsPage() {
  const { user } = useAuth()
  const { theme, toggleTheme } = useTheme()

  return (
    <div className="mx-auto max-w-3xl space-y-6">
      <div>
        <h1 className="text-2xl font-semibold text-primary dark:text-white">Settings</h1>
        <p className="mt-1 text-sm text-neutral">Account preferences for the consultant workspace.</p>
      </div>

      <Card className="space-y-3">
        <h2 className="font-semibold">Profile</h2>
        <div className="text-sm">Name: {user?.name}</div>
        <div className="text-sm">Email: {user?.email}</div>
        <div className="text-sm">Roles: {user?.roles?.join(', ') || '—'}</div>
        <div className="text-sm">MFA: {user?.mfa_enabled ? 'Enabled' : 'Not configured (Phase 10)'}</div>
      </Card>

      <Card className="space-y-3">
        <h2 className="font-semibold">Appearance</h2>
        <div className="text-sm">Current theme: {theme}</div>
        <Button variant="secondary" onClick={toggleTheme}>
          Switch to {theme === 'dark' ? 'light' : 'dark'} mode
        </Button>
      </Card>
    </div>
  )
}

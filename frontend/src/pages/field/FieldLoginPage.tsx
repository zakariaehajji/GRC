import { useState } from 'react'
import { Navigate } from 'react-router-dom'
import { toast } from 'sonner'
import { useAuth } from '@/context/AuthContext'
import { useFieldLocale } from '@/context/FieldLocaleContext'
import { FieldLangSwitch } from '@/components/field/FieldLangSwitch'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { apiErrorMessage } from '@/lib/errors'

export function FieldLoginPage() {
  const { user, login } = useAuth()
  const { t } = useFieldLocale()
  const [email, setEmail] = useState('field.pm@grc.local')
  const [password, setPassword] = useState('ChangeMe!Field123')
  const [submitting, setSubmitting] = useState(false)

  if (user) return <Navigate to="/field" replace />

  const onSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    setSubmitting(true)
    try {
      await login(email, password)
      toast.success(t.connected)
    } catch (error) {
      toast.error(apiErrorMessage(error, t.loginFailed))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="min-h-dvh bg-[radial-gradient(circle_at_top,#1f3a5f,transparent_45%),#0b1220] px-4 py-10 text-white">
      <div className="mx-auto w-full max-w-md">
        <div className="mb-6 flex items-start justify-between gap-3">
          <div>
            <div className="mb-3 inline-flex h-11 w-11 items-center justify-center rounded-xl bg-accent text-sm font-bold text-white">
              GRC
            </div>
            <h1 className="text-2xl font-semibold">{t.appName}</h1>
            <p className="mt-2 text-sm text-slate-300">{t.appSubtitle}</p>
          </div>
          <FieldLangSwitch />
        </div>

        <form
          onSubmit={onSubmit}
          className="space-y-3 rounded-2xl border border-white/10 bg-white/95 p-5 text-slate-900 shadow-xl"
        >
          <div>
            <label className="mb-1 block text-xs font-medium uppercase text-neutral">{t.email}</label>
            <Input value={email} onChange={(e) => setEmail(e.target.value)} autoComplete="username" />
          </div>
          <div>
            <label className="mb-1 block text-xs font-medium uppercase text-neutral">{t.password}</label>
            <Input
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              autoComplete="current-password"
            />
          </div>
          <Button className="w-full" disabled={submitting}>
            {submitting ? t.signingIn : t.startToday}
          </Button>
        </form>

        <p className="mt-4 text-center text-xs text-slate-400">{t.addToHome}</p>
      </div>
    </div>
  )
}

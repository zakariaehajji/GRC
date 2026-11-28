import { useState } from 'react'
import { Navigate } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { zodResolver } from '@hookform/resolvers/zod'
import { toast } from 'sonner'
import { useAuth } from '@/context/AuthContext'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { apiErrorMessage } from '@/lib/errors'
import { CONSULTANT_DEMO, FIELD_TEAM_ACCOUNTS, type DemoAccount } from '@/lib/demoAccounts'

const schema = z.object({
  email: z.email(),
  password: z.string().min(8),
})

type FormValues = z.infer<typeof schema>

export function LoginPage() {
  const { user, login } = useAuth()
  const [submitting, setSubmitting] = useState(false)
  const {
    register,
    handleSubmit,
    setValue,
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      email: CONSULTANT_DEMO.email,
      password: CONSULTANT_DEMO.password,
    },
  })

  if (user) return <Navigate to="/" replace />

  const applyAccount = (account: DemoAccount) => {
    setValue('email', account.email, { shouldValidate: true })
    setValue('password', account.password, { shouldValidate: true })
  }

  const onSubmit = handleSubmit(async (values) => {
    setSubmitting(true)
    try {
      await login(values.email, values.password)
      toast.success('Welcome back')
    } catch (error) {
      toast.error(apiErrorMessage(error, 'Invalid credentials or disabled account'))
    } finally {
      setSubmitting(false)
    }
  })

  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden bg-[radial-gradient(circle_at_top_left,#1f3a5f,transparent_40%),radial-gradient(circle_at_bottom_right,#14213d,transparent_35%),#0b1220] px-4 py-10">
      <div className="absolute inset-0 opacity-30 [background-image:linear-gradient(rgba(255,255,255,0.04)_1px,transparent_1px),linear-gradient(90deg,rgba(255,255,255,0.04)_1px,transparent_1px)] [background-size:32px_32px]" />
      <div className="relative w-full max-w-md rounded-xl border border-white/10 bg-white/95 p-8 shadow-2xl dark:bg-slate-950/90">
        <div className="mb-8">
          <div className="mb-3 inline-flex h-11 w-11 items-center justify-center rounded-md bg-primary text-sm font-bold text-white">
            GRC
          </div>
          <h1 className="text-2xl font-semibold text-primary dark:text-white">GRC Consultant OS</h1>
          <p className="mt-2 text-sm text-neutral">
            From Enterprise Discovery to Cybersecurity Governance, Risk and Compliance.
          </p>
        </div>

        <form className="space-y-4" onSubmit={onSubmit}>
          <div>
            <label className="mb-1 block text-sm font-medium">Email</label>
            <Input type="email" autoComplete="username" {...register('email')} />
            {errors.email && <p className="mt-1 text-xs text-critical">{errors.email.message}</p>}
          </div>
          <div>
            <label className="mb-1 block text-sm font-medium">Password</label>
            <Input type="password" autoComplete="current-password" {...register('password')} />
            {errors.password && <p className="mt-1 text-xs text-critical">{errors.password.message}</p>}
          </div>
          <Button className="w-full" disabled={submitting}>
            {submitting ? 'Signing in…' : 'Sign in'}
          </Button>
        </form>

        <div className="mt-6 space-y-3 border-t border-slate-200 pt-5 dark:border-slate-800">
          <p className="text-xs font-medium uppercase tracking-wide text-neutral">Quick access — 5 field team</p>
          <div className="grid gap-2">
            {FIELD_TEAM_ACCOUNTS.map((account) => (
              <button
                key={account.email}
                type="button"
                onClick={() => applyAccount(account)}
                className="flex w-full items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-left transition hover:border-primary/40 hover:bg-primary/5 dark:border-slate-700 dark:bg-slate-900"
              >
                <span>
                  <span className="block text-sm font-medium text-slate-900 dark:text-white">
                    {account.label} — {account.role}
                  </span>
                  <span className="block text-xs text-neutral">{account.email}</span>
                </span>
                <span className="shrink-0 text-xs font-medium text-primary">Use</span>
              </button>
            ))}
          </div>
          <button
            type="button"
            onClick={() => applyAccount(CONSULTANT_DEMO)}
            className="text-xs text-neutral underline-offset-2 hover:text-primary hover:underline"
          >
            Or use consultant: {CONSULTANT_DEMO.email}
          </button>
          <p className="text-[11px] text-neutral">
            Field password: ChangeMe!Field123 · Consultant: ChangeMe!Consult123
          </p>
        </div>
      </div>
    </div>
  )
}

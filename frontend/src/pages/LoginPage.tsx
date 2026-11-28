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
    formState: { errors },
  } = useForm<FormValues>({
    resolver: zodResolver(schema),
    defaultValues: {
      email: 'consultant@grc.local',
      password: 'ChangeMe!Consult123',
    },
  })

  if (user) return <Navigate to="/" replace />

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
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden bg-[radial-gradient(circle_at_top_left,#1f3a5f,transparent_40%),radial-gradient(circle_at_bottom_right,#14213d,transparent_35%),#0b1220] px-4">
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

        <p className="mt-6 text-xs text-neutral">
          Demo: consultant@grc.local / ChangeMe!Consult123
        </p>
      </div>
    </div>
  )
}

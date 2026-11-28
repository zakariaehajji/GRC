import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useAuth } from '@/context/AuthContext'
import { Spinner } from '@/components/ui/Spinner'

export function ProtectedRoute() {
  const { user, loading } = useAuth()
  const location = useLocation()

  if (loading) return <Spinner />
  if (!user) {
    const to = location.pathname.startsWith('/field') ? '/field/login' : '/login'
    return <Navigate to={to} replace />
  }

  return <Outlet />
}

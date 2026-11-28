import { Outlet } from 'react-router-dom'
import { FieldLocaleProvider, useFieldLocale } from '@/context/FieldLocaleContext'

function FieldDir() {
  const { dir } = useFieldLocale()
  return (
    <div dir={dir} className="min-h-dvh">
      <Outlet />
    </div>
  )
}

export function FieldShell() {
  return (
    <FieldLocaleProvider>
      <FieldDir />
    </FieldLocaleProvider>
  )
}

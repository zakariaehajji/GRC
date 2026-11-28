import { cn } from '@/lib/utils'
import type { TextareaHTMLAttributes } from 'react'

export function Textarea({ className, ...props }: TextareaHTMLAttributes<HTMLTextAreaElement>) {
  return (
    <textarea
      className={cn(
        'w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 outline-none ring-accent focus:ring-2 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100',
        className,
      )}
      {...props}
    />
  )
}

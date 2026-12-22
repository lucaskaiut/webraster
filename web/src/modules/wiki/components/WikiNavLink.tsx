import type { ReactNode } from 'react'
import { Link } from 'react-router'
import { cn } from '@/shared/utils/cn'

export function WikiNavLink({
  to,
  active,
  onNavigate,
  children,
}: {
  to: string
  active: boolean
  onNavigate: () => void
  children: ReactNode
}) {
  return (
    <Link
      to={to}
      onClick={onNavigate}
      aria-current={active ? 'page' : undefined}
      className={cn(
        'block truncate rounded-lg px-3 py-1.5 text-sm transition-colors',
        active
          ? 'bg-primary-soft font-medium text-primary'
          : 'text-muted hover:bg-surface-2 hover:text-foreground',
      )}
    >
      {children}
    </Link>
  )
}

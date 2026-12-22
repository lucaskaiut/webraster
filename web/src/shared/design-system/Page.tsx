import type { ComponentProps, ReactNode } from 'react'
import { cn } from '@/shared/utils/cn'
import { Breadcrumb, type BreadcrumbItem } from './Breadcrumb'

export function Page({ className, ...props }: ComponentProps<'div'>) {
  return (
    <div
      className={cn(
        'flex min-h-0 flex-1 flex-col gap-6 overflow-hidden pb-6',
        // Listagens: menos espaço em volta para sobrar mais lista. Em telas
        // pequenas a página inteira rola, em vez de só um pedaço da tabela.
        'has-[[data-page-variant=table]]:gap-4 has-[[data-page-variant=table]]:pb-3',
        'max-lg:has-[[data-page-variant=table]]:overflow-y-auto',
        className,
      )}
      {...props}
    />
  )
}

export function PageHeader({
  title,
  description,
  breadcrumb,
  actions,
}: {
  title: string
  description?: string
  breadcrumb?: BreadcrumbItem[]
  actions?: ReactNode
}) {
  return (
    <header className="flex shrink-0 flex-col gap-3">
      {breadcrumb && <Breadcrumb items={breadcrumb} />}
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div className="min-w-0">
          <h1 className="text-xl font-semibold tracking-tight text-foreground">{title}</h1>
          {description && <p className="mt-1 text-sm text-muted">{description}</p>}
        </div>
        {actions && <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>}
      </div>
    </header>
  )
}

export function PageContent({
  className,
  variant = 'default',
  ...props
}: ComponentProps<'div'> & { variant?: 'default' | 'table' }) {
  return (
    <div
      data-page-variant={variant}
      className={cn(
        'flex min-h-0 flex-col',
        variant === 'default' ? 'gap-5' : 'gap-3',
        variant === 'default' && 'flex-1 overflow-y-auto overscroll-contain',
        variant === 'table' &&
          'max-lg:shrink-0 lg:flex-1 lg:overflow-hidden [&_[data-slot=data-table-root][data-fill-height=true]]:min-h-0 [&_[data-slot=data-table-root][data-fill-height=true]]:flex-1',
        className,
      )}
      {...props}
    />
  )
}

export function Container({ className, ...props }: ComponentProps<'div'>) {
  return <div className={cn('mx-auto w-full px-4 sm:px-6', className)} {...props} />
}

export function Section({
  title,
  description,
  actions,
  children,
  className,
}: {
  title?: string
  description?: string
  actions?: ReactNode
  children: ReactNode
  className?: string
}) {
  return (
    <section className={cn('space-y-4', className)}>
      {(title || description || actions) && (
        <div className="flex flex-wrap items-start justify-between gap-3">
          <div>
            {title && <h2 className="text-sm font-semibold text-foreground">{title}</h2>}
            {description && <p className="mt-0.5 text-[13px] text-muted">{description}</p>}
          </div>
          {actions && <div className="flex shrink-0 items-center gap-2">{actions}</div>}
        </div>
      )}
      {children}
    </section>
  )
}

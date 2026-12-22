import { useEffect, useLayoutEffect, useRef, useState, type CSSProperties, type ReactNode } from 'react'
import { createPortal } from 'react-dom'
import type { LucideIcon } from 'lucide-react'
import { cn } from '@/shared/utils/cn'

const MENU_GAP = 8

/**
 * Menu suspenso. É desenhado sobre a página (portal), para não ser cortado
 * pela rolagem de tabelas, e abre para cima quando não cabe embaixo.
 */
export function Dropdown({
  trigger,
  children,
  align = 'end',
  label,
}: {
  trigger: ReactNode
  children: ReactNode
  align?: 'start' | 'end'
  label?: string
}) {
  const [open, setOpen] = useState(false)
  const containerRef = useRef<HTMLDivElement>(null)
  const menuRef = useRef<HTMLDivElement>(null)
  const [style, setStyle] = useState<CSSProperties>({ visibility: 'hidden' })

  useLayoutEffect(() => {
    const trigger = containerRef.current?.getBoundingClientRect()
    const menu = menuRef.current
    if (!open || !trigger || !menu) return

    const below = window.innerHeight - trigger.bottom - MENU_GAP * 2
    const above = trigger.top - MENU_GAP * 2
    const upwards = menu.scrollHeight > below && above > below
    const left = align === 'end' ? trigger.right - menu.offsetWidth : trigger.left

    setStyle({
      left: Math.max(MENU_GAP, Math.min(left, window.innerWidth - menu.offsetWidth - MENU_GAP)),
      maxHeight: upwards ? above : below,
      ...(upwards
        ? { bottom: window.innerHeight - trigger.top + MENU_GAP }
        : { top: trigger.bottom + MENU_GAP }),
    })
  }, [open, align])

  useEffect(() => {
    if (!open) return

    const onPointerDown = (event: PointerEvent) => {
      const target = event.target as Node
      if (!containerRef.current?.contains(target) && !menuRef.current?.contains(target)) {
        setOpen(false)
      }
    }

    // O menu fica parado na tela; se a página rola ou muda de tamanho, fecha.
    const onScroll = (event: Event) => {
      if (!menuRef.current?.contains(event.target as Node)) setOpen(false)
    }
    const onResize = () => setOpen(false)

    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setOpen(false)
    }

    document.addEventListener('pointerdown', onPointerDown)
    document.addEventListener('keydown', onKeyDown)
    document.addEventListener('scroll', onScroll, true)
    window.addEventListener('resize', onResize)

    return () => {
      document.removeEventListener('pointerdown', onPointerDown)
      document.removeEventListener('keydown', onKeyDown)
      document.removeEventListener('scroll', onScroll, true)
      window.removeEventListener('resize', onResize)
    }
  }, [open])

  return (
    <div ref={containerRef} className="relative">
      <button
        type="button"
        aria-haspopup="menu"
        aria-expanded={open}
        aria-label={label}
        onClick={() => setOpen((value) => !value)}
        className="flex cursor-pointer items-center rounded-lg transition-colors"
      >
        {trigger}
      </button>

      {open &&
        createPortal(
          <div
            ref={menuRef}
            role="menu"
            style={style}
            className="animate-fade-in fixed z-50 min-w-48 overflow-y-auto rounded-xl bg-surface p-1.5 shadow-pop"
            onClick={() => setOpen(false)}
          >
            {children}
          </div>,
          document.body,
        )}
    </div>
  )
}

export function DropdownItem({
  icon: Icon,
  children,
  onSelect,
  danger = false,
  disabled = false,
}: {
  icon?: LucideIcon
  children: ReactNode
  onSelect?: () => void
  danger?: boolean
  disabled?: boolean
}) {
  return (
    <button
      type="button"
      role="menuitem"
      disabled={disabled}
      onClick={onSelect}
      className={cn(
        'flex w-full cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2 text-left text-sm transition-colors',
        'disabled:cursor-not-allowed disabled:opacity-50',
        danger
          ? 'text-danger hover:bg-danger-soft'
          : 'text-muted hover:bg-surface-2 hover:text-foreground',
      )}
    >
      {Icon && <Icon className="size-4 shrink-0" aria-hidden="true" />}
      {children}
    </button>
  )
}

export function DropdownSeparator() {
  return <div className="my-1.5 h-px bg-surface-2" role="separator" />
}

import { useEffect, useRef, useState, type ReactNode } from 'react'
import { cn } from '@/shared/utils/cn'

/**
 * Área com rolagem horizontal cuja barra flutua no rodapé da parte visível da
 * página: em listas longas, dá para rolar para o lado sem ir até o fim.
 *
 * Os ancestrais até o container que rola a página não podem usar
 * `overflow-hidden` (impede o `sticky`); use `overflow-clip`.
 */
export function HorizontalScroll({
  children,
  className,
}: {
  children: ReactNode
  /** Classes da área de conteúdo. */
  className?: string
}) {
  const contentRef = useRef<HTMLDivElement>(null)
  const barRef = useRef<HTMLDivElement>(null)
  const [contentWidth, setContentWidth] = useState(0)

  // Mede a cada mudança de tamanho da área ou do conteúdo; 0 = cabe na tela.
  useEffect(() => {
    const content = contentRef.current
    if (!content) return

    const measure = () =>
      setContentWidth(content.scrollWidth > content.clientWidth ? content.scrollWidth : 0)

    const observer = new ResizeObserver(measure)
    observer.observe(content)
    for (const child of content.children) observer.observe(child)
    measure()

    return () => observer.disconnect()
  }, [])

  // A barra nasce depois da medição; alinha com o que já foi rolado.
  useEffect(() => {
    if (contentWidth > 0 && barRef.current && contentRef.current) {
      barRef.current.scrollLeft = contentRef.current.scrollLeft
    }
  }, [contentWidth])

  // Atribuir o mesmo valor não dispara novo evento, então não há laço.
  const sync = (from: HTMLDivElement | null, to: HTMLDivElement | null) => {
    if (from && to && to.scrollLeft !== from.scrollLeft) to.scrollLeft = from.scrollLeft
  }

  return (
    <div className="min-w-0">
      <div
        ref={contentRef}
        onScroll={() => sync(contentRef.current, barRef.current)}
        className={cn(
          'overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden',
          className,
        )}>
        {children}
      </div>
      {contentWidth > 0 && (
        <div
          ref={barRef}
          aria-hidden="true"
          data-slot="floating-scrollbar"
          onScroll={() => sync(barRef.current, contentRef.current)}
          className="sticky bottom-0 z-20 overflow-x-scroll overflow-y-hidden rounded-full bg-surface-2 [&::-webkit-scrollbar]:h-3 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-subtle [&::-webkit-scrollbar-track]:bg-transparent">
          <div className="h-px" style={{ width: contentWidth }} />
        </div>
      )}
    </div>
  )
}

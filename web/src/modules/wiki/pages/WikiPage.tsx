import { useEffect, useRef, useState } from 'react'
import { Link, Navigate, useParams } from 'react-router'
import { BookOpen, Menu, Search, X } from 'lucide-react'
import { Input } from '@/shared/design-system'
import { usePermissions } from '@/shared/hooks/usePermissions'
import { useIsUmbrellaTenant } from '@/shared/hooks/useIsUmbrellaTenant'
import { useSessionStore } from '@/shared/stores/session.store'
import { cn } from '@/shared/utils/cn'
import { EquipmentModelView } from '../components/EquipmentModelView'
import { EquipmentNav } from '../components/EquipmentNav'
import { ManualArticleView } from '../components/ManualArticleView'
import { WikiNavLink } from '../components/WikiNavLink'
import { MANUAL, matchesArticle, topicAnchor } from '../lib/manual'

export default function WikiPage() {
  const { slug, modelId } = useParams()
  const user = useSessionStore((state) => state.user)
  const { can } = usePermissions()
  const isUmbrella = useIsUmbrellaTenant()
  const [search, setSearch] = useState('')
  const [navOpen, setNavOpen] = useState(false)
  const mainRef = useRef<HTMLElement>(null)

  useEffect(() => {
    mainRef.current?.scrollTo(0, 0)
  }, [slug, modelId])

  // O manual é da equipe; o cliente do portal não tem estas telas.
  if (user?.client_id != null) return <Navigate to="/" replace />

  // No sistema pai as telas de operação não existem, mas o manual aparece todo.
  const sections = MANUAL.map((section) => ({
    ...section,
    articles: section.articles.filter(
      (article) => isUmbrella || !article.permission || can(article.permission),
    ),
  })).filter((section) => section.articles.length > 0)

  const article = sections
    .flatMap((section) => section.articles)
    .find((item) => item.slug === (slug ?? 'comece-aqui'))

  const found = sections
    .map((section) => ({
      ...section,
      articles: section.articles.filter((item) => !search.trim() || matchesArticle(item, search)),
    }))
    .filter((section) => section.articles.length > 0)

  const closeNav = () => setNavOpen(false)

  return (
    <div className="flex h-dvh flex-col overflow-hidden bg-background">
      <header className="z-20 flex h-14 shrink-0 items-center gap-3 bg-surface px-4 shadow-card">
        <button
          type="button"
          onClick={() => setNavOpen((open) => !open)}
          aria-label={navOpen ? 'Fechar índice' : 'Abrir índice'}
          aria-expanded={navOpen}
          className="flex size-9 cursor-pointer items-center justify-center rounded-lg text-muted hover:bg-surface-2 lg:hidden"
        >
          {navOpen ? <X className="size-5" /> : <Menu className="size-5" />}
        </button>
        <Link to="/wiki" className="flex items-center gap-2 font-semibold text-foreground">
          <BookOpen className="size-5 text-primary" aria-hidden="true" />
          Wiki
        </Link>
      </header>

      <div className="flex min-h-0 flex-1">
        <nav
          aria-label="Índice do wiki"
          className={cn(
            'w-full shrink-0 space-y-5 overflow-y-auto bg-surface p-3 lg:block lg:w-72',
            !navOpen && 'hidden',
          )}
        >
          <div className="relative">
            <Search
              className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-subtle"
              aria-hidden="true"
            />
            <Input
              type="search"
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              placeholder="Buscar no wiki..."
              aria-label="Buscar no wiki"
              className="pl-9"
            />
          </div>

          {found.map((section) => (
            <div key={section.title}>
              <p className="px-3 py-1.5 text-xs font-semibold text-subtle">{section.title}</p>
              <ul className="space-y-0.5">
                {section.articles.map((item) => (
                  <li key={item.slug}>
                    <WikiNavLink
                      to={`/wiki/${item.slug}`}
                      active={!modelId && item.slug === article?.slug}
                      onNavigate={closeNav}
                    >
                      {item.title}
                    </WikiNavLink>
                  </li>
                ))}
              </ul>
            </div>
          ))}

          <EquipmentNav search={search} activeModelId={modelId} onNavigate={closeNav} />

          {search.trim() && found.length === 0 && (
            <p className="px-3 text-[13px] text-muted">Nenhum artigo do manual com esse texto.</p>
          )}
        </nav>

        <main ref={mainRef} className={cn('min-w-0 flex-1 overflow-y-auto', navOpen && 'hidden lg:block')}>
          <div className="mx-auto flex max-w-5xl gap-10 px-5 py-8 lg:px-10">
            <div className="max-w-3xl min-w-0 flex-1">
              {modelId ? (
                <EquipmentModelView key={modelId} modelId={modelId} />
              ) : article ? (
                <ManualArticleView article={article} />
              ) : (
                <p className="text-muted">
                  Este artigo não existe ou não está disponível para o seu perfil.
                </p>
              )}
            </div>

            {!modelId && article && article.topics.length > 1 && (
              <aside className="sticky top-8 hidden w-48 shrink-0 self-start xl:block">
                <p className="mb-2 text-xs font-semibold text-subtle">Nesta página</p>
                <ul className="space-y-2">
                  {article.topics.map((topic) => (
                    <li key={topic.title}>
                      <a
                        href={`#${topicAnchor(topic.title)}`}
                        className="text-[13px] text-muted hover:text-foreground"
                      >
                        {topic.title}
                      </a>
                    </li>
                  ))}
                </ul>
              </aside>
            )}
          </div>
        </main>
      </div>
    </div>
  )
}

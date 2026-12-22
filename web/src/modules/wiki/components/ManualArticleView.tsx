import { Fragment } from 'react'
import { Lightbulb } from 'lucide-react'
import { topicAnchor, type ManualArticle, type ManualBlock } from '../lib/manual'

export function ManualArticleView({ article }: { article: ManualArticle }) {
  return (
    <article className="space-y-8">
      <header className="space-y-1">
        <h1 className="text-2xl font-semibold tracking-tight text-foreground">{article.title}</h1>
        <p className="text-muted">{article.summary}</p>
      </header>
      {article.topics.map((topic) => (
        <section key={topic.title} id={topicAnchor(topic.title)} className="scroll-mt-20 space-y-4">
          <h2 className="text-lg font-semibold text-foreground">{topic.title}</h2>
          {topic.blocks.map((block, index) => (
            <Block key={index} block={block} />
          ))}
        </section>
      ))}
    </article>
  )
}

function Block({ block }: { block: ManualBlock }) {
  if (block.type === 'text') {
    return (
      <p className="leading-relaxed text-foreground">
        <Rich text={block.text} />
      </p>
    )
  }

  if (block.type === 'steps') {
    return (
      <ol className="space-y-3">
        {block.items.map((item, index) => (
          <li key={item} className="flex gap-3">
            <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary-soft text-xs font-semibold text-primary">
              {index + 1}
            </span>
            <span className="min-w-0 leading-relaxed text-foreground">
              <Rich text={item} />
            </span>
          </li>
        ))}
      </ol>
    )
  }

  if (block.type === 'list') {
    return (
      <ul className="list-disc space-y-2 pl-5 text-foreground marker:text-subtle">
        {block.items.map((item) => (
          <li key={item} className="leading-relaxed">
            <Rich text={item} />
          </li>
        ))}
      </ul>
    )
  }

  return (
    <p className="flex gap-3 rounded-xl bg-surface-2 p-4 text-sm leading-relaxed text-foreground">
      <Lightbulb className="mt-0.5 size-4.5 shrink-0 text-primary" aria-hidden="true" />
      <span className="min-w-0">
        <Rich text={block.text} />
      </span>
    </p>
  )
}

/** Converte as marcas **negrito** do manual. */
function Rich({ text }: { text: string }) {
  return text.split('**').map((part, index) =>
    index % 2 === 1 ? (
      <strong key={index} className="font-semibold">
        {part}
      </strong>
    ) : (
      <Fragment key={index}>{part}</Fragment>
    ),
  )
}

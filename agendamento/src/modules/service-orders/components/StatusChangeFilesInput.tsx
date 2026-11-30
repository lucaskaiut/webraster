import { useRef } from 'react'
import { Paperclip, X } from 'lucide-react'
import { Button } from '@/shared/design-system'
import { toast } from '@/shared/stores/toast.store'

/** Arquivos que podem acompanhar o cancelamento ou a frustração da OS. */
export const MAX_STATUS_CHANGE_FILES = 5
const MAX_FILE_BYTES = 10 * 1024 * 1024
const ACCEPT = '.pdf,.jpg,.jpeg,.png,.webp,.heic,.doc,.docx,.xls,.xlsx,.txt'

/**
 * Seleção dos comprovantes (fotos, documentos) enviados junto com o
 * cancelamento ou a frustração da OS.
 */
export function StatusChangeFilesInput({
  files,
  onChange,
  disabled,
}: {
  files: File[]
  onChange: (files: File[]) => void
  disabled?: boolean
}) {
  const inputRef = useRef<HTMLInputElement>(null)

  const add = (picked: FileList | null) => {
    const list = Array.from(picked ?? [])
    if (inputRef.current) inputRef.current.value = ''
    if (list.length === 0) return

    if (list.some((file) => file.size > MAX_FILE_BYTES)) {
      toast.error('Cada arquivo pode ter no máximo 10 MB.')
      return
    }

    const next = [...files, ...list]
    if (next.length > MAX_STATUS_CHANGE_FILES) {
      toast.error(`Envie no máximo ${MAX_STATUS_CHANGE_FILES} arquivos.`)
    }
    onChange(next.slice(0, MAX_STATUS_CHANGE_FILES))
  }

  return (
    <div className="space-y-2">
      <p className="text-[13px] text-muted">
        Anexe fotos ou documentos que comprovem o motivo (opcional, até {MAX_STATUS_CHANGE_FILES}).
      </p>
      {files.length > 0 && (
        <ul className="space-y-1">
          {files.map((file, index) => (
            <li
              key={`${file.name}-${index}`}
              className="flex items-center gap-2 rounded-lg bg-surface-2 px-3 py-1.5 text-sm"
            >
              <Paperclip className="size-4 shrink-0 text-muted" />
              <span className="min-w-0 flex-1 truncate text-foreground">{file.name}</span>
              <button
                type="button"
                className="text-muted hover:text-danger"
                aria-label={`Remover ${file.name}`}
                disabled={disabled}
                onClick={() => onChange(files.filter((_, position) => position !== index))}
              >
                <X className="size-4" />
              </button>
            </li>
          ))}
        </ul>
      )}
      {files.length < MAX_STATUS_CHANGE_FILES && (
        <Button
          type="button"
          size="sm"
          variant="secondary"
          disabled={disabled}
          onClick={() => inputRef.current?.click()}
        >
          <Paperclip className="size-4" />
          Anexar arquivos
        </Button>
      )}
      <input
        ref={inputRef}
        type="file"
        multiple
        accept={ACCEPT}
        className="hidden"
        onChange={(event) => add(event.target.files)}
      />
    </div>
  )
}

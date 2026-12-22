import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { isApiError } from '@/shared/api/errors'
import { toast } from '@/shared/stores/toast.store'
import { queryKeys } from '@/shared/constants/query-keys'
import { Permission } from '@/shared/constants/permissions'
import { useIsUmbrellaTenant } from '@/shared/hooks/useIsUmbrellaTenant'
import { usePermissions } from '@/shared/hooks/usePermissions'
import { wikiService } from '../services/wiki.service'

/** A parte de equipamentos é escrita só no sistema pai (umbrella). */
export function useCanEditWiki(): boolean {
  const isUmbrella = useIsUmbrellaTenant()
  const { can } = usePermissions()

  return isUmbrella && can(Permission.TENANT_UPDATE)
}

export function useWikiEquipmentsQuery() {
  return useQuery({
    queryKey: queryKeys.wiki.equipments(),
    queryFn: () => wikiService.equipments(),
  })
}

export function useWikiModelQuery(id: string) {
  return useQuery({
    queryKey: queryKeys.wiki.model(id),
    queryFn: () => wikiService.model(id),
  })
}

/** Executa uma alteração e atualiza todo o wiki. */
export function useWikiMutation<TInput, TResult>(
  mutationFn: (input: TInput) => Promise<TResult>,
  success: string,
) {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: queryKeys.wiki.all })
      toast.success(success)
    },
    onError: (error) => {
      if (isApiError(error)) toast.error(error.message)
    },
  })
}

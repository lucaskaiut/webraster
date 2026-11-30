/**
 * Link curto de download do aplicativo: {domínio da empresa}/aplicativo.
 *
 * Função da Vercel (fora do bundle do painel) que identifica a empresa pelo
 * domínio acessado e redireciona para o link do app dela na Play Store, sem
 * carregar o painel. O cliente final nunca vê o link real da loja antes de
 * abri-la. Sem empresa no domínio (ou com a API indisponível), usa o link
 * padrão.
 */
export const config = { runtime: 'edge' }

const DEFAULT_ANDROID_URL =
  'https://play.google.com/store/apps/details?id=com.noxsolucoes.webrasterapp'
const DEFAULT_API_BASE_URL = 'https://webraster-api.nuvemax.srv.br'

interface PublicTenantResponse {
  data?: { app_android_url?: string | null }
}

async function androidUrlForHost(host: string): Promise<string> {
  const apiBase = (process.env.VITE_API_BASE_URL || DEFAULT_API_BASE_URL).replace(/\/+$/, '')

  try {
    const response = await fetch(`${apiBase}/api/public/domains/${encodeURIComponent(host)}`, {
      headers: { Accept: 'application/json' },
      signal: AbortSignal.timeout(4000),
    })

    if (!response.ok) return DEFAULT_ANDROID_URL

    const body = (await response.json()) as PublicTenantResponse
    const url = body.data?.app_android_url

    return url && url.startsWith('https://') ? url : DEFAULT_ANDROID_URL
  } catch {
    return DEFAULT_ANDROID_URL
  }
}

export default async function handler(request: Request): Promise<Response> {
  const host = (request.headers.get('x-forwarded-host') ?? new URL(request.url).host)
    .split(',')[0]
    .trim()
    .toLowerCase()

  const target = await androidUrlForHost(host)

  return new Response(null, {
    status: 302,
    headers: {
      Location: target,
      'Cache-Control': 'no-store',
    },
  })
}

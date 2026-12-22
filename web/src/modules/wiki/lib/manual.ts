import { Permission } from '@/shared/constants/permissions'

export type ManualBlock =
  | { type: 'text'; text: string }
  | { type: 'steps'; items: string[] }
  | { type: 'list'; items: string[] }
  | { type: 'tip'; text: string }

export interface ManualTopic {
  title: string
  blocks: ManualBlock[]
}

export interface ManualArticle {
  slug: string
  title: string
  summary: string
  /** Sem a permissão, o usuário não tem a tela e o artigo não aparece. */
  permission?: Permission
  topics: ManualTopic[]
}

export interface ManualSection {
  title: string
  articles: ManualArticle[]
}

const text = (value: string): ManualBlock => ({ type: 'text', text: value })
const steps = (...items: string[]): ManualBlock => ({ type: 'steps', items })
const list = (...items: string[]): ManualBlock => ({ type: 'list', items })
const tip = (value: string): ManualBlock => ({ type: 'tip', text: value })

/**
 * Manual da plataforma. Nos textos, **negrito** marca nomes de menus, botões e
 * campos: ao renomear algo na tela, atualize aqui também.
 */
export const MANUAL: ManualSection[] = [
  {
    title: 'Primeiros passos',
    articles: [
      {
        slug: 'comece-aqui',
        title: 'Comece aqui',
        summary: 'A ordem recomendada para colocar a empresa em operação.',
        topics: [
          {
            title: 'Ordem recomendada',
            blocks: [
              text('Cada cadastro usa o anterior. Seguindo esta ordem, tudo já aparece pronto para escolher na etapa seguinte.'),
              steps(
                'Preencha os dados da empresa em **Gestão → Configurações**.',
                'Crie os perfis e os usuários da equipe em **Gestão → Perfis de acesso** e **Gestão → Usuários**.',
                'Cadastre os serviços em **Cadastros → Serviços** e os planos em **Financeiro → Planos**.',
                'Crie o modelo de contrato em **Cadastros → Contratos**.',
                'Cadastre os estoques e os rastreadores em **Cadastros → Estoques** e **Cadastros → Equipamentos**.',
                'Cadastre o primeiro cliente em **Cadastros → Clientes**.',
              ),
            ],
          },
          {
            title: 'Se um menu não aparece',
            blocks: [
              text('O menu mostra só o que o seu perfil de acesso permite e o que está liberado para a empresa. Peça a um administrador para revisar o seu perfil em **Gestão → Perfis de acesso**.'),
            ],
          },
        ],
      },
      {
        slug: 'usuarios-e-perfis',
        title: 'Usuários e perfis de acesso',
        summary: 'Quem entra na plataforma e o que cada um pode fazer.',
        permission: Permission.USER_READ,
        topics: [
          {
            title: 'Criar um perfil',
            blocks: [
              steps(
                'Abra **Gestão → Perfis de acesso** e clique em **Novo perfil**.',
                'Dê um nome, por exemplo “Atendimento”.',
                'Em **Permissões de acesso**, marque o que esse grupo pode fazer e salve.',
              ),
            ],
          },
          {
            title: 'Criar um usuário',
            blocks: [
              steps(
                'Abra **Gestão → Usuários** e clique em **Novo usuário**.',
                'Preencha nome, e-mail e senha (no mínimo 8 caracteres).',
                'Escolha o **Tipo de usuário**: **Equipe** usa a visão administrativa; **Técnico** usa o aplicativo com a área de ordens de serviço.',
                'Selecione um ou mais perfis e salve.',
              ),
              tip('Para técnicos, preencha o endereço e a jornada de trabalho: a agenda usa os dois para calcular o deslocamento e sugerir horários.'),
            ],
          },
        ],
      },
    ],
  },
  {
    title: 'Clientes e frota',
    articles: [
      {
        slug: 'cadastrar-cliente',
        title: 'Cadastrar um cliente',
        summary: 'O cadastro completo, dos dados até a OS de instalação.',
        permission: Permission.CLIENT_READ,
        topics: [
          {
            title: 'Passo a passo',
            blocks: [
              text('Abra **Cadastros → Clientes**, clique em **Novo cliente** e siga as etapas:'),
              steps(
                '**Informações básicas:** nome, CPF/CNPJ, e-mail e telefone. O **E-mail financeiro**, se preenchido, recebe os avisos de cobrança.',
                '**Endereço:** digite o CEP e confira os campos.',
                '**Usuários:** as contas com que o cliente entra no aplicativo e no portal.',
                '**Veículos:** cadastre os veículos do cliente.',
                '**Serviço:** escolha o plano e o dia de vencimento. É aqui que a cobrança recorrente é criada.',
                '**Contrato:** escolha o modelo para assinatura no aplicativo ou envie um contrato já assinado.',
                '**Ordem de serviço:** agende a instalação.',
              ),
              tip('O cadastro é salvo a cada etapa. Se parar no meio, continue depois abrindo o cliente na lista.'),
            ],
          },
          {
            title: 'Detalhes importantes',
            blocks: [
              list(
                'O usuário principal é criado automaticamente quando o cliente tem e-mail e CPF/CNPJ válidos.',
                'Sem senha informada, a senha inicial são os 6 primeiros dígitos do CPF.',
                'Para gerar PIX, boleto ou cartão, o cliente precisa ter e-mail e CPF/CNPJ.',
                'Na etapa **Contrato**, a opção **Cliente sem contrato** libera o aplicativo sem assinatura.',
              ),
            ],
          },
        ],
      },
      {
        slug: 'cadastrar-veiculo',
        title: 'Cadastrar um veículo',
        summary: 'Dados do veículo, rastreador e alertas.',
        permission: Permission.VEHICLE_READ,
        topics: [
          {
            title: 'Passo a passo',
            blocks: [
              steps(
                'Abra **Cadastros → Veículos** e clique em **Novo veículo**.',
                'Escolha o **Cliente** e informe a **Placa**.',
                'Em **Dados do veículo**, confira marca, modelo, cor e ano.',
                'Em **Rastreamento**, escolha o **Equipamento** e a **Velocidade máxima** usada para detectar excessos.',
                'Em **Alertas**, ligue os avisos desejados e por onde cada um chega.',
                'Salve.',
              ),
              tip('A lista de equipamentos mostra só rastreadores sem veículo. Se o seu não aparece, veja se já está vinculado a outro veículo.'),
            ],
          },
          {
            title: 'Rastreador de redundância',
            blocks: [
              text('É um segundo rastreador no mesmo veículo. Cada um tem a própria posição, e os dois aparecem ao buscar o veículo no monitoramento. No mapa, a redundância é o marcador quadrado com a letra **R**.'),
            ],
          },
          {
            title: 'Trocar o rastreador',
            blocks: [
              steps(
                'Abra o veículo e vá até **Rastreamento**.',
                'Escolha o novo equipamento. A troca fica registrada em **Histórico de associação**.',
              ),
            ],
          },
        ],
      },
      {
        slug: 'cadastrar-equipamento',
        title: 'Cadastrar um equipamento',
        summary: 'Rastreadores, estoque, testes e comandos.',
        permission: Permission.EQUIPMENT_READ,
        topics: [
          {
            title: 'Passo a passo',
            blocks: [
              steps(
                'Abra **Cadastros → Equipamentos** e clique em **Novo equipamento**.',
                'Confira os dados do **Servidor de rastreamento**: são eles que você configura no rastreador.',
                'Informe o **Número do equipamento (IMEI)** e o **Modelo**.',
                'Preencha a operadora, o número da linha e o **Estoque**.',
                'Salve.',
              ),
              tip('Os comandos de configuração de cada modelo ficam aqui no wiki, em **Equipamentos**.'),
            ],
          },
          {
            title: 'Testar antes de instalar',
            blocks: [
              text('Na lista de equipamentos, use **Testar equipamento** para ver a última posição e enviar comandos, mesmo sem veículo vinculado. O **Log do dispositivo** mostra as mensagens recebidas do rastreador.'),
            ],
          },
        ],
      },
      {
        slug: 'geocercas-e-pois',
        title: 'Geocercas e POIs',
        summary: 'Cercas virtuais e pontos de interesse no mapa.',
        permission: Permission.GEOFENCE_READ,
        topics: [
          {
            title: 'Criar uma geocerca',
            blocks: [
              steps(
                'Abra **Cadastros → Geocercas** e clique em **Nova geocerca**.',
                'Escolha o cliente, o nome e o tipo: **Círculo** ou **Polígono**.',
                'Desenhe a cerca no mapa e salve.',
              ),
              text('As entradas e saídas ficam em **Cadastros → Eventos de geocerca**.'),
            ],
          },
          {
            title: 'Criar um POI',
            blocks: [
              text('Em **Cadastros → POIs**, clique em **Novo POI**, preencha os dados e clique no mapa para posicionar o ponto.'),
            ],
          },
        ],
      },
    ],
  },
  {
    title: 'Monitoramento',
    articles: [
      {
        slug: 'painel-de-monitoramento',
        title: 'Painel de Monitoramento',
        summary: 'Acompanhar a frota ao vivo, ver o histórico e enviar comandos.',
        permission: Permission.TRACKING_READ,
        topics: [
          {
            title: 'Encontrar um veículo',
            blocks: [
              steps(
                'Abra **Dashboard → Painel de Monitoramento**.',
                'Digite a placa ou outra informação do veículo na busca. A lista e o mapa mostram só os encontrados.',
                'Clique no veículo para abrir o painel com velocidade, ignição, bateria e endereço.',
              ),
            ],
          },
          {
            title: 'Ver o histórico no mapa',
            blocks: [
              text('Com o veículo aberto, use **Histórico no mapa** e escolha o período. O resumo mostra a distância, o tempo em uso (ignição ligada), o tempo parado e as paradas.'),
            ],
          },
          {
            title: 'Enviar um comando',
            blocks: [
              steps(
                'Abra o veículo e use **Enviar comandos**.',
                'Escolha o comando e confirme.',
                'Acompanhe se ele ficou **Pendente**, **Executado** ou **Falhou**.',
              ),
              tip('Antes de bloquear um veículo, confira a velocidade e se ele está parado em local seguro.'),
            ],
          },
          {
            title: 'Compartilhar a localização',
            blocks: [
              text('**Compartilhar localização** gera um link público que mostra apenas o mapa com os veículos escolhidos. Ele expira em até 24 horas. Copie o link na hora: por segurança, ele não é exibido de novo.'),
            ],
          },
        ],
      },
      {
        slug: 'alertas',
        title: 'Alertas',
        summary: 'Onde ligar, acompanhar e tratar os avisos.',
        permission: Permission.ALERT_READ,
        topics: [
          {
            title: 'Configurar',
            blocks: [
              text('Os alertas são ligados por veículo, em **Alertas** no cadastro do veículo. Para cada um, escolha os canais: o cliente, o monitoramento, push e e-mail.'),
            ],
          },
          {
            title: 'Acompanhar',
            blocks: [
              text('**Mensagens → Painel de alertas** resume a situação. Em **Mensagens → Alertas**, filtre por tipo, situação e severidade.'),
            ],
          },
        ],
      },
      {
        slug: 'relatorios',
        title: 'Relatórios',
        summary: 'Percursos, posições, paradas, velocidade e comandos.',
        permission: Permission.REPORT_VIEW,
        topics: [
          {
            title: 'Gerar um relatório',
            blocks: [
              steps(
                'Abra **Relatórios → Relatórios** e escolha o relatório.',
                'Preencha os filtros. Alguns relatórios exigem um veículo.',
                'Confira o resultado na tela e exporte, se precisar.',
              ),
            ],
          },
          {
            title: 'Qual relatório usar',
            blocks: [
              list(
                '**Rotas:** o trajeto desenhado no mapa.',
                '**Percursos:** cada viagem do período, com os totais.',
                '**Paradas:** onde e por quanto tempo o veículo parou.',
                '**Histórico de Posições:** todas as posições recebidas.',
                '**Eventos de Velocidade:** os excessos em relação ao limite do veículo.',
                '**Comandos Enviados:** o que foi enviado aos rastreadores.',
              ),
            ],
          },
        ],
      },
    ],
  },
  {
    title: 'Financeiro',
    articles: [
      {
        slug: 'planos-e-pedido',
        title: 'Planos e pedido do cliente',
        summary: 'De onde sai o valor da mensalidade.',
        permission: Permission.FINANCE_PLAN_READ,
        topics: [
          {
            title: 'Criar um plano',
            blocks: [
              steps(
                'Abra **Financeiro → Planos** e clique em **Novo plano**.',
                'Defina o nome, o valor e a **Periodicidade**.',
                'Em **Tipo de cobrança**, escolha valor fixo ou valor por veículo.',
                'Salve.',
              ),
            ],
          },
          {
            title: 'Montar o pedido',
            blocks: [
              steps(
                'Abra o cliente e vá até a aba **Pedido**.',
                'Escolha o plano. Se for por veículo, marque os veículos.',
                'Informe o dia de vencimento (1 a 28) e clique em **Salvar pedido**.',
              ),
              tip('No primeiro pedido, as duas primeiras cobranças são geradas na hora. Ao mudar o pedido, as cobranças que ainda vão vencer passam a usar o novo valor.'),
            ],
          },
        ],
      },
      {
        slug: 'gerar-cobranca',
        title: 'Gerar uma cobrança',
        summary: 'Recorrente, avulsa ou de uma ordem de serviço.',
        permission: Permission.FINANCE_BILLING_READ,
        topics: [
          {
            title: 'Cobrança avulsa',
            blocks: [
              steps(
                'Abra **Financeiro → Cobranças** e clique em **Nova cobrança avulsa**.',
                'Escolha o cliente e informe valor, vencimento e descrição.',
                'Salve. A cobrança aparece na lista como **Pendente**.',
              ),
            ],
          },
          {
            title: 'Adiantar a mensalidade',
            blocks: [
              text('As mensalidades são geradas sozinhas a partir do pedido. Para adiantar uma, abra o cliente, vá até a aba **Pedido** e clique em **Gerar próxima cobrança**.'),
            ],
          },
          {
            title: 'Enviar PIX, boleto ou cartão',
            blocks: [
              steps(
                'Abra a cobrança e clique em **Cobrar**.',
                'Escolha o método de pagamento e clique em **Enviar cobrança**.',
                'Copie o PIX ou abra o boleto para mandar ao cliente. Ele também encontra a cobrança no portal.',
              ),
              tip('Quando o cliente paga pelo Asaas, a baixa é automática. Use **Marcar pago** só para pagamentos recebidos por fora.'),
            ],
          },
          {
            title: 'Cobrar uma ordem de serviço',
            blocks: [
              text('Abra a OS e clique em **Gerar cobrança**. O valor é a soma dos serviços lançados nela.'),
            ],
          },
        ],
      },
      {
        slug: 'regua-de-cobranca',
        title: 'Régua de cobrança',
        summary: 'Avisos automáticos de vencimento e bloqueio por atraso.',
        permission: Permission.FINANCE_COLLECTION_CONFIG_READ,
        topics: [
          {
            title: 'Ativar',
            blocks: [
              steps(
                'Abra **Financeiro → Régua de cobrança** e ligue **Régua de cobrança ativa**.',
                'Escolha os avisos: antes do vencimento, no dia e em atraso.',
                'Ajuste os textos e salve.',
              ),
              text('Os avisos saem todo dia às 9h, por e-mail e como notificação no aplicativo e no portal do cliente.'),
            ],
          },
          {
            title: 'Multa e juros',
            blocks: [
              text('São definidos em **Gestão → Configurações** e entram sozinhos quando o cliente paga uma cobrança vencida.'),
            ],
          },
        ],
      },
      {
        slug: 'nota-fiscal',
        title: 'Nota fiscal de serviço',
        summary: 'Emitir pelo Asaas e enviar ao cliente.',
        permission: Permission.FINANCE_GATEWAY_CONFIG_READ,
        topics: [
          {
            title: 'Preparar (uma única vez)',
            blocks: [
              steps(
                'No painel do Asaas, preencha as informações fiscais da empresa exigidas pela prefeitura.',
                'Na plataforma, abra **Financeiro → Gateway** e vá até **Nota fiscal de serviço**.',
                'Escolha o serviço da prefeitura ou informe o código, e preencha os impostos.',
                'Clique em **Salvar nota fiscal**.',
              ),
              tip('Confirme o serviço e as alíquotas com o contador antes de ativar.'),
            ],
          },
          {
            title: 'Ativar para um cliente',
            blocks: [
              steps(
                'Abra o cliente e vá até a aba **Pedido**.',
                'Ligue **Emitir e enviar nota fiscal ao cliente**.',
                'Marque os canais: e-mail, WhatsApp, aplicativo e portal.',
                'Clique em **Salvar pedido**.',
              ),
              text('A nota é emitida quando a cobrança do pedido é paga e segue para o cliente assim que a prefeitura autoriza. O andamento aparece em **Notas fiscais**, na mesma aba, com as opções de tentar de novo e reenviar.'),
            ],
          },
        ],
      },
    ],
  },
  {
    title: 'Ordens de serviço',
    articles: [
      {
        slug: 'ordem-de-servico',
        title: 'Abrir e concluir uma OS',
        summary: 'Instalação, manutenção e retirada, com agenda do técnico.',
        permission: Permission.SERVICE_ORDER_READ,
        topics: [
          {
            title: 'Abrir',
            blocks: [
              steps(
                'Abra **Ordens de Serviço → Ordens de serviço** e clique em **Nova OS**.',
                'Escolha o cliente, o veículo, o dispositivo e o técnico responsável.',
                'Adicione os serviços. A soma dos tempos estimados define a duração.',
                'Confirme o endereço, escolha a data e um horário livre.',
                'Descreva o local de instalação, revise e grave.',
              ),
              tip('A lista também pode ser vista como **Kanban** ou **Agenda**.'),
            ],
          },
          {
            title: 'Executar e encerrar',
            blocks: [
              list(
                '**Iniciar:** o técnico começou o atendimento.',
                '**Concluir:** o serviço foi feito. Se o veículo já tinha outro equipamento, ele é substituído e volta ao estoque.',
                '**Frustrar:** o técnico foi até o local, mas não conseguiu realizar o serviço. Informe o motivo.',
                '**Cancelar:** a OS não vai acontecer. Informe o motivo.',
              ),
            ],
          },
        ],
      },
      {
        slug: 'checklists',
        title: 'Checklists',
        summary: 'O que o técnico responde no início e no fim da OS.',
        permission: Permission.CHECKLIST_READ,
        topics: [
          {
            title: 'Criar um checklist',
            blocks: [
              steps(
                'Abra **Ordens de Serviço → Checklists** e clique em **Novo checklist**.',
                'Escolha o tipo: **Inicial** ou **Final**.',
                'Adicione as perguntas, o tipo de resposta e a regra de fotografia.',
                'Deixe **Checklist ativo** ligado e salve.',
              ),
            ],
          },
        ],
      },
      {
        slug: 'contratos',
        title: 'Contratos',
        summary: 'Modelos e assinatura digital.',
        permission: Permission.CONTRACT_READ,
        topics: [
          {
            title: 'Criar um modelo',
            blocks: [
              steps(
                'Abra **Cadastros → Contratos** e clique em **Novo contrato**.',
                'Escreva o texto e insira as variáveis, que são trocadas pelos dados do cliente.',
                'Confira a pré-visualização e salve.',
              ),
            ],
          },
          {
            title: 'Colher a assinatura',
            blocks: [
              text('No cliente, aba **Contrato**, escolha o modelo e clique em **Salvar contrato**. O cliente assina pelo aplicativo. Se já existe um contrato assinado, use **Enviar contrato assinado**.'),
            ],
          },
        ],
      },
    ],
  },
]

export function articleText(article: ManualArticle): string {
  return [
    article.title,
    article.summary,
    ...article.topics.flatMap((topic) => [
      topic.title,
      ...topic.blocks.flatMap((block) => ('items' in block ? block.items : [block.text])),
    ]),
  ].join(' ')
}

/** Minúsculas, sem acento e sem as marcas de negrito. */
export function normalizeSearch(value: string): string {
  return value
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replaceAll('**', '')
    .toLowerCase()
    .trim()
}

export function matchesArticle(article: ManualArticle, search: string): boolean {
  const content = normalizeSearch(articleText(article))

  return normalizeSearch(search)
    .split(/\s+/)
    .every((word) => content.includes(word))
}

export function topicAnchor(title: string): string {
  return normalizeSearch(title).replace(/[^a-z0-9]+/g, '-')
}

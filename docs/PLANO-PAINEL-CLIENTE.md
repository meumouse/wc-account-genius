# Painel do cliente no formato dashboard — Plano de implementação

> Status: implementado (PC1–PC8, commits na branch `v3`) · 27/11/2026 — ver a seção 13 para o que foi entregue e o que ficou pendente
> Referências: **TailAdmin** (demo.tailadmin.com) como linguagem visual e catálogo de padrões de interface;
> captura do painel atual em modo Clássico na meumouse.com como alvo do modo Clássico.
> Complementa o [PLANO-V3.md](PLANO-V3.md) (seções 4, 6 e 8). Nada aqui muda as regras do AGENTS.md:
> componentes `Ag*`, tokens, `ag:` + `important`, container queries e API first continuam valendo.

---

## 1. Objetivo

Levar o painel do cliente a uma interface de **dashboard limpa e neutra**, que funcione para qualquer
nicho (loja de produtos físicos, infoprodutos, licenças de software, assinaturas, serviços), em dois
formatos:

| | **Canvas** (página própria, sem header/footer do tema) | **Clássico** (dentro do tema) |
|---|---|---|
| Formato | App shell completo no padrão TailAdmin: sidebar recolhível, barra superior, área de conteúdo com título e breadcrumb | Dois cards lado a lado como na captura de referência: card do cliente + navegação à esquerda, card de conteúdo à direita |
| Quem manda na página | O plugin (viewport inteira) | O tema (header, footer, largura da coluna) |
| Layout responde a | Viewport (o shell é dono da tela) + container queries no conteúdo | Somente container queries (a largura que o tema der) |
| Isolamento | Total (não há CSS do tema no documento além do que `wp_head()` imprime) | Tailwind 4 com `ag:` + `important` + reset escopado em `#ag-customer`; nenhuma regra global |

As **views, componentes, tokens e API são os mesmos** nos dois modos. Só o *shell* (moldura) muda.

---

## 2. Ponto de partida (o que já existe na v3)

- Shells `CanvasLayout` (header simples + faixa decorativa) e `ClassicLayout`, ambos com o mesmo
  `PanelShell` (navegação lateral/topo + `RouterView`) e `MobileNav` (drawer, barra inferior ou abas roláveis).
- Opções de layout em `Appearance\Layout_Schema`: esquema de cor, posição e estilo da navegação,
  navegação no celular, fundo do Canvas, lista de pedidos (tabela/cards), toasts, largura máxima,
  cartão do cliente, logo, link "voltar à loja", widgets do dashboard (welcome, stats, recent_orders, shortcuts).
- Biblioteca `shared/ui` com ~45 componentes (AgCard, AgTable, AgStatTile, AgTimeline, AgModal, AgDropdown…).
- Rotas `/customer/*` para dashboard, pedidos, downloads, endereços, conta, avatar, métodos de pagamento,
  assinaturas e conteúdo de abas. Ações de pedido (pagar, cancelar, pedir novamente) já vêm como URLs do WooCommerce.
- Abas (`Tab_Repository`) dos tipos `endpoint`, `content` e `link`, sem grupos nem subitens.
- Isolamento do Tailwind validado no spike 1 (`docs/spikes/01-tailwind-isolation.md`).

O plano abaixo **evolui** essas peças; não recomeça do zero.

---

## 3. Linguagem visual (TailAdmin adaptado aos tokens)

Tudo vira token e preset; nada fica fixo nos componentes.

| Elemento | Padrão proposto (preset "Moderno") | Token/opção |
|---|---|---|
| Fundo da página | cinza muito claro (`gray-50`); no Clássico, transparente (herda o tema) | `--ag-color-background` |
| Superfícies | cards brancos, **borda 1px** cinza 200, **sem sombra**, raio 16px | `--ag-card-*` (já existem) |
| Cor | uma primária ajustável + semânticas (success/warning/danger/info) em **tons suaves** (fundo 50, texto 600/700) | tokens globais |
| Tipografia | escala curta: título de página 20–24px/600, título de card 16–18px/600, corpo 14px, legendas 12px | `--ag-font-*`, `--ag-heading-*` |
| Ícones | Boxicons em "caixas" de 44–48px com fundo suave (cards de métrica, itens de lista) | `--ag-metric-icon-*` |
| Badges | pill, fundo suave + texto forte; badge de tendência com seta (▲ verde / ▼ vermelho) | `--ag-badge-*`, `--ag-trend-*` |
| Tabelas | cabeçalho 12px cinza 500, linhas com divisória fina, sem zebra, hover sutil | `--ag-table-*` |
| Navegação | item ativo com fundo primária-50 e texto primária; títulos de grupo em caixa alta 12px cinza 400 | `--ag-nav-*`, `--ag-sidebar-*` |
| Espaçamento | grade de 4px; gutters 16px (celular) → 24px (desktop) | `--ag-space-*` / densidade |
| Modo escuro | real (superfícies cinza 900/800, bordas cinza 800), não inversão | tokens dark já suportados |

**Entrega:** preset "Moderno" no `Preset_Registry` e tokens novos no `Token_Schema`/`Component_Schema`
(seção 9). Fonte: segue a decisão 6 do PLANO-V3 (herdar do tema ou pilha do sistema; Google Fonts só por opção).

---

## 4. Os dois shells

### 4.1 Canvas — app shell

```
┌──────────────┬───────────────────────────────────────────────────────────┐
│ LOGO         │ ☰  [🔍 Buscar…  ⌘K]          ↩ Loja  🛒2  ◐  🔔•  (A) Ana ▾│  ← barra superior (sticky)
│──────────────│───────────────────────────────────────────────────────────│
│ PAINEL       │  Meus pedidos                         Início › Pedidos    │  ← cabeçalho da página
│ ▣ Visão geral│                                                           │
│ ▣ Pedidos 14 │  ┌───────┐ ┌───────┐ ┌───────┐ ┌───────┐                  │
│ ▣ Downloads 9│  │métrica│ │métrica│ │métrica│ │métrica│                  │
│ COMPRAS      │  └───────┘ └───────┘ └───────┘ └───────┘                  │
│ ▣ Assinaturas│  ┌──────────────────────────┐ ┌────────────┐              │
│   › Ativas   │  │ conteúdo da view          │ │ widget     │              │
│ CONTA        │  └──────────────────────────┘ └────────────┘              │
│ ▣ Perfil     │                                                           │
│ ▣ Endereços  │                                                           │
│ [card destaque]                                                          │
│ ⎋ Sair       │  rodapé opcional (© loja · links)                         │
└──────────────┴───────────────────────────────────────────────────────────┘
```

- **Sidebar** (`AgSidebar`): logo (com variante só-ícone), grupos com título, itens com ícone, contador
  ou selo "Novo", subitens (1 nível, acordeão), card de destaque opcional no rodapé (cupom, suporte,
  link para a loja; configurável) e "Sair".
  - Estados: **expandida** (~280px), **recolhida** (trilho de ícones ~80px, tooltip com o rótulo,
    **expande ao passar o mouse** sobre o trilho sem empurrar o conteúdo), **off-canvas** (celular/tablet,
    com overlay, trap de foco, fecha com Esc, gesto e troca de rota).
  - Preferência do cliente (expandida/recolhida) lembrada em `localStorage` (conveniência local, com try/catch).
- **Barra superior** (`AgTopbar`, sticky): botão do menu (recolhe no desktop, abre o off-canvas no celular),
  busca (`⌘K`/`Ctrl K`; no celular vira ícone que abre a busca em tela cheia), "voltar à loja",
  mini-carrinho com contador (opcional), alternância claro/escuro/automático, sino de notificações,
  menu do usuário (avatar, nome, e-mail, Perfil, Endereços, Ajuda, Sair). Cada elemento liga/desliga no admin.
- **Cabeçalho da página** (`AgPageHeader` evoluído): título, descrição curta opcional, **breadcrumb**
  (`AgBreadcrumb`) à direita no desktop e abaixo do título no celular, ações da página (ex.: "Novo endereço").
- **Conteúdo**: largura máxima configurável (padrão ~96rem), gutters 16/24px, grade de widgets.
- **Rodapé** opcional: texto livre + links (políticas, contato).
- A **barra inferior** do celular continua como opção e convive com o off-canvas ("Mais" abre a sidebar).

### 4.2 Clássico — dentro do tema (alvo: a captura de referência)

```
 ░░░░░░░░░░░ faixa decorativa opcional (inclinada / gradiente / sólida), largura total ░░░░░░░░░░░
 ┌────────────────────┐  ┌──────────────────────────────────────────────────────┐
 │     (avatar)       │  │ Histórico de pedidos                                 │
 │   🗑        📷      │  │ ┌──────────────────────────────────────────────────┐ │
 │   MeuMouse.com     │  │ │ #22773  🕓 08/10/2026  [Concluído]  R$0,00 · 1 item [Visualizar]│
 │   adm@…            │  │ └──────────────────────────────────────────────────┘ │
 │ PAINEL             │  │ …                                                    │
 │ 🛒 Meus pedidos 14 │  │                              [Carregar mais pedidos] │
 │ 🔑 Minhas licenças │  └──────────────────────────────────────────────────────┘
 │ ⟳ Assinaturas      │
 │ ☁ Downloads      9 │
 │ ⎋ Sair             │
 └────────────────────┘
```

- **Card do cliente** grande (avatar com ações de trocar/remover, nome, e-mail) no topo da navegação;
  variante compacta opcional.
- **Navegação agrupada** (mesmo modelo de grupos do Canvas), itens com divisória, contadores à direita.
- **Card de conteúdo** com título da view; listas no formato "linhas" (como a captura), tabela ou cards.
- **Faixa decorativa** de largura total atrás dos cards (a da captura): sai da coluna do tema sem criar
  rolagem horizontal (margem negativa calculada + `overflow-x: clip` no wrapper, nunca `hidden`, para não
  quebrar o `sticky`). Opções: nenhuma, inclinada, gradiente, sólida; altura configurável.
- **Sidebar sticky** com deslocamento que respeita a barra do admin e o header fixo do tema
  (opção "deslocamento do topo" + detecção da `#wpadminbar`).
- Abaixo de ~48rem de largura do painel: card do cliente compacto + navegação no formato escolhido
  (drawer, abas roláveis ou barra inferior), conteúdo em largura total com padding menor.

**Garantias de isolamento no Clássico** (o conteúdo é 100% Tailwind e não toca no tema):
1. Todas as classes com prefixo `ag:` e `!important`; nenhum seletor global, de tag ou de `body` no CSS do cliente.
2. Reset escopado em `#ag-customer` (já existe); conteúdo de terceiros em `.ag-raw`.
3. Overlays (drawer, modais, busca, toasts) no portal dentro do ponto de montagem, nunca no `body`.
4. Escala de `z-index` em tokens, abaixo de headers fixos comuns quando o elemento não é overlay.
5. **Auditoria a fazer na fase PC1:** confirmar que o CSS compilado não emite regras globais
   (ex.: o fallback `*, ::before, ::after { --tw-* }` da camada `properties` do Tailwind 4) que possam
   interferir em temas feitos com Tailwind; se emitir, escopar em `#ag-customer` no build.
6. Matriz de temas (seção 10, PC8): Storefront, Astra, Kadence, Blocksy, Woodmart, Flatsome,
   Hello Elementor, Divi, Twenty Twenty-Five.

### 4.3 Estrutura no código

- `layouts/CanvasLayout.vue` passa a montar `AgSidebar` + `AgTopbar` + área de conteúdo;
  `layouts/ClassicLayout.vue` monta o par de cards. `PanelShell` vira peças menores reutilizadas pelos dois
  (`components/shell/*`: `NavigationPanel`, `ContentFrame`, `PageHeading`).
- Nova opção `shell` por modo, para quem quiser o visual antigo (`canvas_shell: app | simple`,
  `classic_shell: cards | flat`), mantendo compatibilidade com quem já configurou o layout.

---

## 5. Responsividade

Regra geral: **o shell do Canvas lê a viewport; todo o resto lê o container** (o painel pode estar numa
coluna estreita do tema numa tela larga). Larguras de referência para testes:

| Faixa | Dispositivos típicos | Canvas | Clássico (largura do painel) |
|---|---|---|---|
| 320–389px | celulares pequenos (SE, Android compactos) | sidebar off-canvas; topbar com menu, logo, sino e avatar; busca em ícone; métricas em 1 coluna | card do cliente compacto; navegação drawer/abas/barra inferior; listas viram cards empilhados |
| 390–639px | celulares atuais | idem; métricas 2 colunas quando couber | idem; métricas 2 colunas |
| 640–1023px | tablets em pé, celulares deitados | off-canvas (ou trilho de ícones, opção); grade 2 colunas | navegação no topo ou drawer; grade 2 colunas |
| 1024–1279px | tablets deitados, notebooks pequenos | trilho de ícones por padrão (expande no hover) | sidebar 16rem + conteúdo |
| 1280–1535px | desktops | sidebar expandida; grade 3–4 colunas | sidebar + conteúdo; grade até 3 colunas |
| ≥1536px | monitores largos | conteúdo limitado à largura máxima, centralizado | largura máxima do layout |

Regras de implementação:
- Alvos de toque ≥ 44×44px; nada depende só de hover (tooltips também no foco; hover-expand tem botão equivalente).
- `100dvh` (não `100vh`) no shell; `env(safe-area-inset-*)` na barra inferior e no off-canvas.
- Tabelas: em largura estreita viram **lista de cards** (já é o comportamento do `AgTable`), nunca rolagem
  horizontal escondida; colunas secundárias somem por prioridade.
- Modais viram **bottom sheet** no celular (`AgModal` variante responsiva); ações primárias em barra fixa
  no rodapé quando o formulário é longo.
- Gráficos responsivos por `ResizeObserver`, rótulos de eixo reduzidos em telas estreitas.
- `prefers-reduced-motion` desativa animações de sidebar, drawer e gráficos.
- Imagens (miniaturas de produto, avatar) com `width`/`height` e `loading="lazy"` para não gerar CLS.

---

## 6. Navegação configurável (abas, grupos e seções)

Evolução do `Tab_Repository` e da tela Navegação do admin:

- **Grupos** (seções do menu, como "Painel", "Compras", "Conta", "Suporte"): título opcional, ordem,
  recolhível. Itens sem grupo ficam no grupo padrão.
- **Subitens** (1 nível): ex. "Assinaturas › Ativas / Canceladas", "Ajuda › FAQ / Contato".
- **Contador** por item com fonte selecionável: pedidos, pedidos pendentes, downloads, assinaturas ativas,
  notificações não lidas, ou fonte de add-on (filtro `Account_Genius/Navigation/Count_Sources`).
  Os contadores vêm numa rota leve (`/customer/navigation/counts`) depois do primeiro render, para não pesar o boot.
- **Selo** ("Novo", "Beta", texto livre) e **destaque** (cor de ação).
- **Regras de visibilidade**: papel do usuário, tem assinatura ativa, comprou produto/categoria X,
  tem downloads — filtro `Account_Genius/Navigation/Visible` para add-ons.
- **Tipos de aba**: `endpoint`, `content`, `link` (existentes) + **`sections`** (PC7): uma página montada
  com blocos de seção configurados no admin (texto, grade de cards com ícone, FAQ em acordeão, chamada
  para ação, lista de links, conteúdo HTML/shortcode, widget de add-on). É o que permite criar áreas como
  "Ajuda", "Comece por aqui" ou "Benefícios do clube" sem código.
- O mesmo modelo alimenta sidebar (Canvas), card de navegação (Clássico), drawer, abas roláveis e barra inferior.

---

## 7. Componentes

Todos com `data-ag-component`, entrada no `Component_Schema`, suporte a modo escuro, dados de exemplo no
`Preview_Data` quando dependem de dados, e strings traduzidas. Marcados **novo** ou **evoluir**.

| Grupo | Componente | | Uso | Fase |
|---|---|---|---|---|
| Shell | `AgSidebar` (+ grupos, subitens, trilho, hover-expand) | novo | navegação Canvas | PC2 |
| Shell | `AgTopbar` | novo | barra superior Canvas | PC2 |
| Shell | `AgDrawer` (off-canvas genérico, trap de foco) | novo | sidebar móvel, filtros, busca | PC1 |
| Shell | `AgBreadcrumb` | novo | cabeçalho da página | PC1 |
| Shell | `AgUserMenu` | novo | menu do usuário na topbar | PC2 |
| Shell | `AgThemeToggle` | novo | claro/escuro/auto | PC2 |
| Shell | `AgNavMenu` (grupos, contadores, selos, subitens) | evoluir | todos os formatos de navegação | PC1 |
| Shell | `AgUserCard` (variante grande com ações do avatar) | evoluir | Clássico (captura) | PC3 |
| Overlay | `AgDropdownMenu` / `AgPopover` | evoluir `AgDropdown` | menus, filtros, notificações | PC1 |
| Overlay | `AgModal` → bottom sheet no celular | evoluir | formulários em modal | PC1 |
| Dados | `AgMetricCard` (ícone em caixa, valor, tendência, sparkline) | novo (sucede `AgStatTile`) | dashboard, cabeçalhos de lista | PC4 |
| Dados | `AgTrendBadge` (variante do `AgBadge`) | novo | métricas | PC4 |
| Dados | `AgChartBar`, `AgChartArea`, `AgChartDonut`, `AgChartRadial`, `AgSparkline` | novo | gastos, status, metas | PC4 |
| Dados | `AgProgress` (barra e circular) | novo | downloads restantes, metas, perfil completo | PC4 |
| Dados | `AgSegmented` | novo | alternar período/visão ("12 meses / 30 dias") | PC4 |
| Dados | `AgDataTable` (ordenação, ações por linha, densidade, layout "linhas") | evoluir `AgTable` | pedidos, downloads, assinaturas | PC5 |
| Dados | `AgFilterBar` (busca + filtros + período, vira drawer no celular) | novo | listas | PC5 |
| Dados | `AgLoadMore` | novo | alternativa à paginação (captura) | PC5 |
| Dados | `AgList` (lista com avatar/ícone/miniatura) | novo | notificações, atividades, produtos | PC4 |
| Domínio | `AgOrderRow` (formato da captura) | novo | lista de pedidos "linhas" | PC5 |
| Domínio | `AgOrderTracker` (etapas do pedido) | novo | detalhe do pedido | PC5 |
| Domínio | `AgProductThumb` | novo | itens, pedidos recentes | PC5 |
| Domínio | `AgCopyField` | novo | chaves de licença, códigos de cupom, rastreio | PC5 |
| Domínio | `AgPaymentMethodCard` (visual de cartão por bandeira) | evoluir | métodos de pagamento | PC5 |
| Perfil | `AgProfileHeader` (capa, avatar, metadados) | novo | Perfil | PC6 |
| Perfil | `AgSessionItem` (dispositivo, navegador, último acesso) | novo | Segurança | PC6 |
| Engajamento | `AgCommandPalette` | novo | busca `⌘K` | PC7 |
| Engajamento | `AgNotificationList` + sino | novo | notificações | PC7 |
| Engajamento | `AgBanner` (comunicado dispensável) | novo | avisos da loja | PC7 |
| Engajamento | `AgCarousel` | novo | produtos recomendados | PC7 |
| Feedback | `AgEmptyState` (variantes com ilustração SVG tokenizada) | evoluir | estados vazios | PC4 |

**Gráficos:** componentes SVG próprios (escalas e eixos num util `shared/charts`), sem ApexCharts/Chart.js:
uma biblioteca de gráficos sozinha passa do orçamento de JS inicial (≤150 KB gzip) e não lê os tokens.
Os gráficos carregam só nas rotas que os usam (chunk lazy).

---

## 8. Telas e seções

### 8.1 Visão geral (dashboard)
Grade de widgets com **tamanho por widget** (1/3, 1/2, 2/3, largura total) e ordem arrastável no admin.

| Widget | Conteúdo | Inspiração TailAdmin |
|---|---|---|
| Boas-vindas | saudação, texto, CTA opcional, imagem/ilustração | — |
| Métricas | pedidos, total gasto, downloads, assinaturas ativas, pontos (add-on); tendência vs. período anterior | cards de métrica com badge |
| Gastos | barras por mês (12 meses) com alternância de período | Monthly Sales / Statistics |
| Pedidos por status | rosca com legenda | gráfico de pizza |
| Precisa da sua atenção | pedidos aguardando pagamento (botão pagar), renovação com falha, cartão expirando, endereço incompleto | — |
| Pedidos recentes | tabela compacta com miniatura, status e total | Recent Orders |
| Próxima renovação | assinatura, data, valor, método | Monthly Target (radial) |
| Atalhos | grade de atalhos (existente) | — |
| Comunicados | banner/lista de avisos da loja (PC7) | notificações |
| Produtos recomendados | carrossel: comprar de novo / relacionados (PC7) | carousel |
| Widgets de add-on | `registerWidget()` (existente) | — |

### 8.2 Pedidos
- Abas por status com contadores (Todos, Em andamento, Concluídos, Cancelados), busca por número/produto,
  filtro de período, ordenação.
- Três formatos: **tabela**, **cards** e **linhas** (o da captura), com paginação ou "carregar mais" (opção).
- Detalhe: cabeçalho com status e ações (pagar, cancelar, pedir novamente, nota fiscal/fatura via filtro),
  **rastreador de etapas** (feito → pago → em preparo → enviado → entregue, mapeado por status e por
  plugins de rastreio via filtro), itens com miniatura e link, downloads do pedido, totais, endereços,
  método de pagamento, notas do pedido como linha do tempo, chamada "Precisa de ajuda?".

### 8.3 Downloads
Agrupados por produto, downloads restantes (`AgProgress`), validade, botão de download, busca.

### 8.4 Assinaturas (WooCommerce Subscriptions)
Lista com status, próxima cobrança e valor; detalhe com pedidos relacionados, trocar método, ações
da assinatura (as que o Subscriptions oferece), linha do tempo.

### 8.5 Pagamentos
Cartões salvos com visual por bandeira, padrão, remover, adicionar (renderer `server` do gateway, como hoje).

### 8.6 Perfil e conta (padrão "User Profile" do TailAdmin)
- **Cabeçalho do perfil**: avatar (trocar/remover), nome, e-mail, cliente desde, capa opcional.
- **Informações pessoais** em card com "Editar" abrindo modal (nome, nome de exibição, e-mail, telefone).
- **Endereços** em cards (cobrança/entrega) com edição em modal ou página (opção).
- **Segurança**: trocar senha, **sessões ativas** com "sair de todos os outros dispositivos"
  (`WP_Session_Tokens`), ponto de extensão para 2FA de plugins.
- **Privacidade**: "baixar meus dados" e "solicitar exclusão" pelas ferramentas de privacidade do
  WordPress (`wp_create_user_request`), sem excluir nada direto.
- **Zona de perigo** (opcional, desligada por padrão): solicitar encerramento da conta.
- Indicador de **perfil completo** (`AgProgress`) com o que falta.

### 8.7 Notificações (PC7)
Central com lido/não lido, filtros e "marcar todas como lidas"; sino na topbar. Fontes: mudança de status
do pedido, notas para o cliente, renovação/falha de assinatura, comunicados do admin, add-ons
(hook `Account_Genius/Notifications/Push` e `window.accountGenius.notify`). Armazenamento em tabela
própria (`{prefix}ag_notifications`), com limpeza por idade.

### 8.8 Busca global (PC7)
`⌘K`/`Ctrl K` ou ícone: navegação, pedidos (número, produto), downloads, abas de conteúdo, FAQ.
Resultados agrupados, teclado completo.

### 8.9 Ajuda e páginas de seções (PC7)
Aba do tipo `sections` (seção 6) com blocos: FAQ, contato (WhatsApp/e-mail/link), cards de links.
Integrações de tickets (FluentSupport, Awesome Support…) entram como renderer `server` ou add-on.

### 8.10 Acesso (convidado)
No Canvas, layout dividido (formulário de um lado, painel da marca com imagem/cor do outro, que some
no celular), como as telas de autenticação do TailAdmin. Etapa extra para 2FA por hook. No Clássico,
card centralizado dentro do tema.

### 8.11 Erros e estados
404 dentro do painel (rota desconhecida), estado offline/erro de rede com "tentar de novo", vazios com ilustração.

### 8.12 Integrações de nicho (via add-on, usando os mesmos componentes)
Licenças de software (como "Minhas licenças" da captura: `AgCopyField`, status, ativações), pontos e
fidelidade, afiliados, cursos/membros. O core oferece componentes e pontos de extensão; não a regra de negócio.

---

## 9. API, dados e admin

### 9.1 Rotas (`account-genius/v1`, escopo `customer`)

| Método | Rota | Mudança |
|---|---|---|
| GET | `/customer/dashboard` | + `spending` (série mensal), `status_breakdown`, `attention`, `next_renewal`, tendências; cache por usuário invalidado na mudança de status do pedido |
| GET | `/customer/navigation/counts` | novo: contadores dos itens do menu |
| GET | `/customer/orders` | + `status`, `search`, `date_from`/`date_to`, `orderby`; contagem por status na resposta |
| GET | `/customer/orders/{id}` | + `tracker` (etapas), `tracking` (filtro para plugins de rastreio), `documents` (faturas/NF via filtro), miniaturas |
| GET | `/customer/search` | novo: busca global |
| GET/POST | `/customer/notifications`, `/{id}/read`, `/read-all` | novo |
| GET/DELETE | `/customer/sessions` | novo: listar e encerrar as outras sessões |
| POST | `/customer/privacy/export`, `/customer/privacy/erase` | novo: pedidos de privacidade do WordPress |
| GET/PUT | `/customer/preferences` | novo: esquema de cor, preferências de notificação (user meta) |
| GET | `/customer/tabs/{id}/content` | + blocos das abas `sections` |

Cada rota nova com `args`, `schema`, rate limit, teste de posse e documentação em `docs/api/`.

### 9.2 Opções de layout novas (`Layout_Schema`)
`canvas_shell` (app/simple), `sidebar_default` (expanded/collapsed/rail), `sidebar_hover_expand`,
`sidebar_highlight` (card de destaque), `topbar_items` (busca, carrinho, tema, notificações, loja),
`show_breadcrumb`, `page_header_style`, `content_max_width`, `canvas_footer`; `classic_shell` (cards/flat),
`classic_band` (none/slanted/gradient/solid) + altura, `sticky_offset`; `orders_layout` + `rows`,
`list_pagination` (pages/load_more); `dashboard_widgets` passa a guardar `{id, size}`;
`auth_layout` (split/centered).

### 9.3 Tokens e customizer
- Componentes novos no `Component_Schema`: sidebar, topbar, breadcrumb, metric-card, trend-badge, chart
  (paleta `chart-1…6`, grade, eixos), progress, dropdown-menu, drawer, notification, banner, profile-header.
- Tokens globais: `surface-2`, anel de foco, escala de `z-index`, raio padrão 16px no preset "Moderno".
- `compileCss()` (JS) e `Css_Compiler` (PHP) continuam idênticos — teste em `tests/appearance-test.php`.
- Preview do customizer: alternar Canvas/Clássico e os 6 tamanhos de referência (seção 5); clicar para
  editar funciona nos elementos do shell.
- Presets: "Moderno" (este plano), mais um escuro e um compacto.

---

## 10. Fases

Cada fase entrega componentes **com** tokens, schema, preview, traduções (pt_BR/es_ES), testes e
documentação — não há uma fase separada "de customizer". PC2 e PC3 tocam arquivos diferentes e podem
andar em paralelo depois da PC1.

### PC1 — Fundação: tokens, navegação agrupada e primitivas de overlay
- Tokens e preset "Moderno"; escala de `z-index`; auditoria de regras globais do CSS (4.2, item 5).
- Modelo de navegação com grupos, subitens, contadores, selos e visibilidade (`Tab_Repository`, tela
  Navegação do admin, boot payload); `AgNavMenu` evoluído; rota `/navigation/counts`.
- `AgDrawer`, `AgBreadcrumb`, `AgDropdownMenu`/`AgPopover`, `AgModal` com bottom sheet.
- Guia de breakpoints (seção 5) no AGENTS.md.

**Aceite:** menu com grupos e contadores funcionando no layout atual dos dois modos; preset "Moderno"
aplicável no customizer; nenhuma regra CSS fora de `#ag-customer`/`#ag-admin`.

### PC2 — Shell Canvas
- `AgSidebar` (expandida, trilho, hover-expand, off-canvas), `AgTopbar` (menu, loja, tema, usuário),
  cabeçalho da página com breadcrumb, rodapé opcional, 404 do painel, preferência de sidebar lembrada.
- Opções `canvas_shell`, `sidebar_*`, `topbar_items`, `show_breadcrumb`, `content_max_width`, `canvas_footer`.
- Busca, carrinho e notificações ficam ocultos até as fases que os entregam.

**Aceite:** Canvas navegável por teclado e toque de 320px a 1920px; sem rolagem horizontal; foco
preso e restaurado no off-canvas; Lighthouse acessibilidade ≥ 95.

### PC3 — Shell Clássico (captura de referência)
- Par de cards, `AgUserCard` grande com ações do avatar, navegação agrupada com contadores,
  faixa decorativa de largura total sem rolagem horizontal, sidebar sticky com deslocamento.
- Opções `classic_shell`, `classic_band`, `sticky_offset`.

**Aceite:** o painel da meumouse.com reproduzido sem CSS próprio; header e footer do tema idênticos
antes e depois (comparação visual) em Storefront, Astra, Kadence e Twenty Twenty-Five.

### PC4 — Componentes de dados e Visão geral
- `AgMetricCard`, `AgTrendBadge`, gráficos SVG, `AgProgress`, `AgSegmented`, `AgList`, `AgEmptyState` com variantes.
- Widgets novos (seção 8.1), grade com tamanhos, configurador de widgets no admin, `/customer/dashboard` ampliado.

**Aceite:** dashboard completo com dados reais e de exemplo; gráficos legíveis a 320px; JS inicial dentro do orçamento.

### PC5 — Compras
- `AgDataTable`, `AgFilterBar`, `AgLoadMore`, `AgOrderRow`, `AgOrderTracker`, `AgProductThumb`, `AgCopyField`.
- Pedidos (abas, filtros, três formatos, carregar mais), detalhe do pedido v2, downloads v2,
  assinaturas v2, pagamentos com visual por bandeira; filtros de rastreio e documentos.

**Aceite:** lista de pedidos no formato da captura e no formato tabela; filtros refletidos na URL
(deep link e voltar do navegador); nenhum dado de outro cliente acessível (testes de posse).

### PC6 — Perfil, segurança, privacidade e acesso
- `AgProfileHeader`, `AgSessionItem`; tela de Perfil (seção 8.6) com modais; sessões; privacidade;
  zona de perigo opcional; perfil completo; layout de acesso dividido no Canvas.

**Aceite:** encerrar outras sessões funciona e exige sessão válida; pedidos de privacidade aparecem
em Ferramentas → Exportar/Apagar dados pessoais do WordPress.

### PC7 — Engajamento e páginas configuráveis
- Notificações (tabela, rotas, sino, central), busca `⌘K`, comunicados (`AgBanner`), produtos
  recomendados (`AgCarousel`), aba do tipo `sections` com editor de blocos no admin, mini-carrinho na topbar.

**Aceite:** um admin monta uma aba "Ajuda" com FAQ e contato sem código; notificação de mudança de
status chega ao sino sem recarregar a página após a próxima navegação.

### PC8 — QA, desempenho e lançamento
- Matriz de dispositivos (seção 5) em Chrome, Safari iOS, Firefox e Samsung Internet; matriz de temas (4.2).
- Acessibilidade WCAG 2.2 AA; regressão visual dos presets nos dois modos; orçamento de bundle no CI.
- Documentação (docs.meumouse.com), changelog, capturas para a página do produto.

---

## 11. Decisões tomadas na implementação

1. **Versão:** tudo entrou na **3.0.0**, que ainda não foi publicada (nenhuma tag `v3.*`): os docblocks usam `@since 3.0.0`.
2. **Preset:** o "Moderno" está disponível no customizer, mas **não** é o padrão; o padrão "Genius" continua. O shell do Canvas (`canvas_shell: app`), o Clássico em cards (`classic_shell: cards`), a navegação em linhas com divisórias, a lista de pedidos em linhas e o "carregar mais" viraram padrão (sites com o layout já salvo mantêm o que salvaram).
3. **Notificações:** guardadas em **user meta** (50 por cliente), sem tabela nova e sem migração; a troca para tabela fica para quando houver volume que justifique.
4. **Exclusão de dados:** oferecida como **pedido de privacidade do WordPress**, **desligada por padrão** (General → `privacy_erasure`); a cópia dos dados vem ligada. Nada é apagado sem a loja concluir o pedido em Ferramentas.
5. **Carrinho na barra superior:** ícone com a **contagem** (lida no boot) e link para o carrinho; um mini-carrinho com itens e Store API ficou de fora.
6. **Licenças, pontos e afiliados:** continuam como **add-ons**; o core oferece os componentes (`AgCopyField`, `AgMetricCard`, `AgList`…) e os pontos de extensão (contadores, condições, widgets, notificações).

## 12. Riscos

| Risco | Mitigação |
|---|---|
| Header fixo do tema cobrindo a sidebar sticky no Clássico | opção `sticky_offset` + detecção da barra do admin; teste na matriz de temas |
| Faixa de largura total criando rolagem horizontal | `overflow-x: clip` no wrapper, teste a 320px em todos os temas da matriz |
| CSS global do Tailwind (camada `properties`) afetando temas feitos com Tailwind | auditoria na PC1; escopar no build se necessário |
| Bundle crescer com gráficos e shell | gráficos SVG próprios e lazy por rota; orçamento no CI |
| Consultas pesadas (série de gastos, contadores) em clientes com muitos pedidos | agregação com `wc_get_orders` limitada a 12 meses, cache por usuário invalidado por hook de status |
| Plugins de terceiros com HTML na Minha Conta destoando do visual | renderer `server` dentro do card de conteúdo, `.ag-raw` mantém o estilo do terceiro |
| Configuração demais para o lojista | presets prontos e padrões bons; opções avançadas recolhidas no customizer |

## 13. Entregue e pendências

| Fase | Commit | Entregue |
|---|---|---|
| PC1 | `95f77f5` | Navegação com grupos, submenus, contadores, selos e condições; AgDrawer, AgPopover, AgBreadcrumb, AgDropdown com links; modal vira bottom sheet; preset "Moderno"; CSS global do Tailwind escopado no build; reduced motion |
| PC2 | `81bc338` | Shell do Canvas: sidebar (expandida, trilho com hover, drawer), barra superior, breadcrumb, tema claro/escuro/auto, card e rodapé opcionais; opções de layout agrupadas |
| PC3 | `a564dd8` | Shell Clássico em cards (captura de referência): card do cliente com ações do avatar, navegação em linhas, faixa de largura total sem rolagem lateral, sidebar fixa |
| PC4 | `1d8bed5` | Dashboard em grade de 12 colunas com larguras por widget; métricas com tendência, gráficos SVG (barras, linha, rosca), pendências, próxima renovação |
| PC5 | `a72fef4` | Pedidos com abas e contagens, busca, período, ordem, linhas/cards/tabela, carregar mais; detalhe com etapas, rastreio e documentos; downloads agrupados; cartões com a cara da bandeira |
| PC6 | `54ddfe7` | Perfil com conclusão, dados e senha em modais, dispositivos conectados, pedidos de privacidade; login dividido no Canvas |
| PC7 | `a4db208` | Notificações (sino), busca Ctrl K, carrinho, comunicado, "compre de novo", abas do tipo "seções" (texto, cards, FAQ, chamada, links) |
| PC8 | — | Varredura responsiva no Chrome com viewport emulada (Canvas em 320, 768, 1024, 1280 e 1440 px; Clássico em 375 e 1366 px, sem rolagem lateral), auditoria de acessibilidade básica, orçamento de bundle no teste (`app/build/bundle-budget.test.ts`, 105 KB de 150 KB), documentação |

**Testes automatizados (depois da PC8):** componentes (Vitest + Vue Test Utils: menu, gráficos, rastreador, paleta de busca, navegação) e E2E com Playwright no site de desenvolvimento (`npm run test:e2e`): dashboard do Canvas, sidebar, menu do usuário, tema escuro, busca, notificações, filtros de pedidos, detalhe, edição do perfil, Clássico em cards, faixa, gaveta no celular, telas sem rolagem lateral e acessibilidade com axe (Canvas e Clássico). A checagem de acessibilidade levou a escurecer o azul e o cinza padrão (contraste AA).

**Pendente (não dá para fazer só com este ambiente):**
- Matriz de temas: só o Twenty Twenty-Five está instalado no site de desenvolvimento; Storefront, Astra, Kadence, Blocksy, Woodmart, Flatsome, Hello e Divi precisam ser testados.
- Dispositivos reais (Safari iOS, Samsung Internet) e leitores de tela; a varredura foi feita no Chrome com viewport emulada.
- Regressão visual automatizada dos presets (comparação de capturas) continua no plano da Fase 8 do PLANO-V3.
- Tradução das strings das abas de seções pelo WPML/Polylang (os blocos ainda não passam pelo `Account_Genius/Tabs/Localize` campo a campo).


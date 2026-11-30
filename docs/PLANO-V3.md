# Account Genius 3.0 — Plano de reestruturação

> Status: proposta para revisão · 15/10/2026
> Referências: plugin **Headpress** (arquitetura `/admin` + `/app`, REST por classe, módulos, Vue) e **MDS PHP SDK v1.3** (licença, atualizações assinadas, rollback).

---

## 1. Visão geral

O Account Genius 3 deixa de sobrescrever templates PHP do WooCommerce e passa a ser uma **aplicação Vue 3 (SPA) alimentada por uma API REST própria** (`account-genius/v1`), tanto no painel de configurações (wp-admin) quanto no painel do cliente (Minha Conta).

| Área | v2 (hoje) | v3 (alvo) |
|---|---|---|
| Backend | `includes/` procedural + classes soltas, AJAX `wp_ajax_*` | `admin/src` PSR-4, container, módulos, rotas REST por classe |
| Admin | PHP + jQuery + Bootstrap grid | Vue 3 + Pinia + Vue Router, formulários guiados por schema |
| Painel do cliente | Overrides de templates `my-account/*.php` | SPA Vue com rotas espelhando os endpoints do WooCommerce |
| Estilo | CSS próprio + Bootstrap + cor primária via `wp_head` | Tailwind CSS 4 + design tokens (CSS variables) editáveis no admin |
| Ícones | Boxicons via fonte (classes `bx bx-cart`) | `@boxicons/vue` + ícones SVG enviados pelo admin |
| Distribuição | `plugin-update-checker.json` + zips em `dist/` + licença própria | MDS SDK (licença, updates assinados, rollback, canal beta) |
| Renderização | Tema do site | Dois modos: **Canvas** (sem header/footer do tema) ou **Clássico** |

### Princípios

1. **API First** — toda leitura/escrita passa por rotas REST documentadas (args + schema). O Vue nunca depende de HTML gerado por PHP, exceto no fallback de endpoints de terceiros (ver 6.4).
2. **Componentes modulares** — uma biblioteca única de componentes (`app/src/shared/ui`) usada pelo admin, pelo painel do cliente e pelo preview do customizer.
3. **Estilo por tokens** — nenhum valor visual fixo nos componentes do cliente; tudo vem de CSS variables geradas a partir das configurações do admin.
4. **Tailwind no lugar de CSS** — os únicos arquivos `.css` são as entradas do Tailwind (`@import`, `@theme`, reset com escopo).
5. **Extensível** — hooks PHP (`Account_Genius/...`) e um registro JS (`window.accountGenius`) para adicionar rotas, abas, widgets e componentes sem recompilar o plugin.

---

## 2. Arquitetura alvo

### 2.1 Estrutura de diretórios

```
wc-account-genius/
├── wc-account-genius.php          # manter nome do arquivo (basename = continuidade de ativação/updates)
├── uninstall.php                  # remove dados só se "apagar dados ao desinstalar" estiver ativo
├── package.json                   # orquestração: build, i18n, lint, test
├── scripts/                       # build.mjs, version.mjs, env.mjs
├── languages/                     # .pot/.po/.mo/.l10n.php + JSON por handle (admin e cliente)
├── tests/                         # PHP (WP-CLI harness) + Vitest (app)
├── docs/                          # este plano, api/*.md
├── admin/                         # ── BACKEND PHP ──
│   ├── composer.json              # MeuMouse\Account_Genius\ → src/ · meumouse/mds-php-sdk ^1.3 · enshrined/svg-sanitize
│   ├── vendor/                    # gerado (vai no pacote)
│   └── src/
│       ├── Core/                  # Plugin (kernel), Container, Activator, Deactivator, Upgrader,
│       │                          # Capabilities, Compatibility (HPOS/Blocks), Dependencies, License (MDS),
│       │                          # Logger, Functions.php (helpers globais)
│       ├── Migration/             # V2_Migrator, Legacy_Icon_Map (bx bx-cart → cart)
│       ├── Settings/              # Field, Field_Types, Schema_Registry, Repository
│       ├── Appearance/            # Token_Schema, Component_Schema, Presets, Css_Compiler, Repository
│       ├── Icons/                 # Icon_Registry, Svg_Sanitizer, Custom_Icon_Repository
│       ├── Account/               # Endpoints (rewrite WC), Navigation, Tab_Repository, Tab_Content_Renderer
│       ├── Customer/              # Orders_Service, Downloads_Service, Address_Service, Account_Service,
│       │                          # Avatar_Service, Payment_Methods_Service, Dashboard_Service
│       ├── Auth/                  # Login_Service, Registration_Service, Password_Reset_Service
│       ├── Frontend/              # Render_Mode, Canvas_Template, Classic_Renderer, Assets (manifest Vite),
│       │                          # Boot_Payload, Legacy_Endpoint_Renderer, Views/canvas.php
│       ├── Rest/                  # Abstract_Route, Route_Registry,
│       │   ├── Middleware/        # Capability, Customer, Guest, Rate_Limit, No_Cache
│       │   └── Routes/{Admin,Customer,Auth,Public}/
│       ├── Modules/               # Module_Interface, Abstract_Module, Module_Registry + módulos
│       ├── Integrations/          # Subscriptions, Memberships, WPML/Polylang, temas (Astra, Woodmart…)
│       └── Admin/                 # Menu, Assets, Plugin_Row, Views/App_View.php
└── app/                           # ── FRONTEND VUE ──
    ├── package.json · vite.config.ts · tsconfig.json
    ├── dist/                      # gerado: manifest.json, admin/, customer/, chunks/, styles/
    └── src/
        ├── admin/                 # main.ts, App.vue, router/, pages/, stores/
        ├── customer/              # main.ts, App.vue, router/, layouts/{Canvas,Classic}.vue,
        │                          # views/, widgets/, stores/
        ├── shared/
        │   ├── ui/                # biblioteca de componentes (seção 4)
        │   ├── api/               # client.ts (fetch + nonce + ApiError), admin.ts, customer.ts, auth.ts
        │   ├── composables/       # useForm, usePagination, useMoney, useDate, useBreakpoint
        │   ├── icons/             # AgIcon, loader Boxicons, ícones customizados
        │   ├── tokens/            # tipos do schema de tokens, applyTokens() (preview ao vivo)
        │   ├── registry/          # extensões (rotas, widgets, componentes de campo)
        │   ├── i18n/              # wrapper de wp.i18n
        │   └── types/
        └── styles/                # admin.css, customer.css (só Tailwind: @import/@theme/reset)
```

### 2.2 Backend (`/admin`)

Mesmo padrão do Headpress, simplificado onde não precisamos de tudo:

- **Kernel** `Core\Plugin::boot()` define constantes (`ACCOUNT_GENIUS_VERSION`, `_DIR`, `_URL`, `_REST_NAMESPACE = 'account-genius/v1'`…), registra serviços lazy no `Container` e os hooks.
- **Módulos** (`Module_Interface`: `id`, `label`, `icon`, `requirements`, `settings`, `register`, `boot`, `routes`): cada recurso liga/desliga sem afetar o resto. Módulos iniciais:
  `core_panel`, `custom_tabs`, `avatar`, `auth_screens`, `notices`, `dashboard_widgets`, `subscriptions` (requer WC Subscriptions), `appearance`.
- **REST** — uma classe por rota/método, estendendo `Abstract_Route` (`$route`, `$methods`, `$scope`, `args()`, `schema()`, `handle()`), com middleware por escopo:

  | Escopo | Middleware | Autenticação |
  |---|---|---|
  | `admin` | `Capability` (`manage_account_genius`, concedida a administrator e shop_manager) | cookie + `X-WP-Nonce` |
  | `customer` | `Customer` (logado) + `No_Cache` + checagem de posse dos recursos | cookie + `X-WP-Nonce` |
  | `auth` | `Guest` + `Rate_Limit` | nonce público |
  | `public` | `No_Cache` | — |

- **Erros** padronizados: `WP_Error('account_genius_<code>', msg, ['status' => N, 'fields' => [...]])`; 422 para validação, consumido pelo `ApiError` do client.
- **Settings** guiadas por schema (`Field::normalize`), com uma única option `account_genius_settings` = `[modulo => [chave => valor]]`, entregue ao Vue via `GET /admin/bootstrap`. Adicionar uma configuração não exige JavaScript.
- **Hooks** com o padrão `Account_Genius/Area/Name`: `Account_Genius/Modules/Register`, `Account_Genius/Rest/Routes`, `Account_Genius/Customer/Navigation`, `Account_Genius/Appearance/Tokens`, `Account_Genius/Settings/Saved`.

### 2.3 Frontend (`/app`)

- **Stack:** Vue 3.5 + TypeScript + Vite + Pinia + Vue Router + `@boxicons/vue` + Tailwind CSS 4 (`@tailwindcss/vite`). Sem axios (fetch nativo, como no Headpress).
- **Duas entradas Vite** (`src/admin/main.ts`, `src/customer/main.ts`) com chunks compartilhados para `shared/`. O manifest é lido em PHP (`Admin\Assets` e `Frontend\Assets`), com `type="module"` e versão `null` na entrada (lição do Headpress: `?ver=` duplica a app quando há chunks lazy).
- **Bootstrap mínimo** via `wp_localize_script` (`restUrl`, `nonce`, `baseUrl`, `mode`); o resto vem de `GET /customer/bootstrap` ou `GET /admin/bootstrap`. No cliente, o payload inicial vai **inline** na página para evitar uma requisição extra no primeiro paint.
- **i18n:** `wp-i18n` + `wp_set_script_translations` por handle (`account-genius-admin`, `account-genius-customer`), com o pipeline Node do Headpress (gerar .pot → compilar .po/.mo/.l10n.php/JSON). Locales: pt_BR (fonte), en_US, es_ES.

---

## 3. Tailwind CSS 4 dentro do WordPress

O Tailwind 4 tem diferenças do v3 usado no Headpress, e elas pesam aqui:

1. **Sem preflight global.** Importamos só `theme` e `utilities`; o reset fica escopado em `.ag-root` (cliente) e `#ag-admin` (admin).
2. **Cascade layers vs. CSS do tema.** O v4 emite utilities dentro de `@layer`, e CSS sem layer (tema, wp-admin) **sempre vence** CSS com layer. Por isso usamos o modo `important` nas utilities e o **prefixo `ag:`** (sintaxe v4: `ag:flex`), que também evita colisão com temas feitos em Tailwind.
3. **Tokens como CSS variables nativas.** O `@theme` do v4 já gera variables, o que encaixa no customizer: o componente usa `ag:bg-(--ag-button-bg)` e o admin só troca o valor da variable.

```css
/* app/src/styles/customer.css (esboço) */
@import "tailwindcss/theme.css" layer(theme) prefix(ag);
@import "tailwindcss/utilities.css" layer(utilities) prefix(ag) important;

@theme {
  --color-primary: var(--ag-color-primary, #008aff);
  --radius-ag: var(--ag-radius-base, 0.5rem);
  /* … mapeamento dos tokens globais … */
}

@layer base {
  .ag-root, .ag-root * { box-sizing: border-box; /* reset mínimo e escopado */ }
}
```

> A sintaxe exata (`prefix` + `important` nos imports separados) é **o primeiro spike da Fase 0**, testado contra Storefront, Astra, Woodmart, Flatsome, Kadence e Twenty Twenty-Five.

Variantes de componente ficam em arquivos `.ts` (mapas de classes por variante e tamanho, como o `button.ts` do Headpress), não em CSS.

---

## 4. Biblioteca de componentes (`app/src/shared/ui`)

Componentes **apresentacionais** (sem store e sem REST), com o prefixo `Ag`. Cada um declara `data-ag-component="<nome>"` e lê só tokens próprios (`--ag-<componente>-*`), que caem nos tokens globais quando não definidos.

| Grupo | Componentes |
|---|---|
| Base | AgButton, AgIconButton, AgLink, AgIcon, AgBadge, AgAvatar, AgSpinner, AgSkeleton |
| Formulário | AgInput, AgTextarea, AgSelect, AgCheckbox, AgRadioGroup, AgSwitch, AgFormField, AgPasswordInput, AgFileUpload, AgColorPicker*, AgIconPicker* |
| Layout | AgCard, AgSection, AgTabs, AgAccordion, AgDivider, AgEmptyState, AgPageHeader |
| Dados | AgTable (vira lista de cards no mobile), AgPagination, AgDescriptionList, AgStatTile, AgTimeline |
| Feedback | AgNotice, AgToast/AgToastStack, AgModal, AgConfirmDialog, AgTooltip |
| Domínio WooCommerce | AgOrderStatus, AgOrderCard, AgOrderItems, AgOrderTotals, AgAddressCard, AgDownloadItem, AgPaymentMethodCard, AgMoney |
| Navegação | AgNavMenu (vertical, horizontal, só ícones, barra inferior mobile), AgNavItem, AgUserCard |

\* usados só no admin.

**Regra herdada do Headpress:** telas e views nunca usam `<button>`, `<input>`, `<table>` ou `<a>` crus; só componentes. Assim o customizer controla 100% da aparência.

**Admin e cliente usam a mesma biblioteca**, cada um com seu conjunto de tokens. O admin usa um tema fixo do plugin e o cliente usa o tema configurado. Um único componente serve aos dois contextos e ao preview.

---

## 5. Ícones

- **`AgIcon`** recebe uma referência `{ source: 'boxicons', name: 'cart', variant?: 'solid' | 'logo' }` ou `{ source: 'custom', id: 123 }`.
- **Boxicons Vue:**
  - ícones estáticos dos componentes são importados direto (tree-shaking);
  - ícones dinâmicos (configurados pelo admin, como os do menu) usam um loader por nome com chunks lazy, e o PHP injeta `modulepreload` dos ícones em uso para não piscar;
  - o seletor de ícones do admin carrega o catálogo completo num chunk separado.
- **Ícones do admin:**
  - upload de **SVG** pelo admin;
  - sanitização no servidor com `enshrined/svg-sanitize` (remove scripts, eventos e referências externas) e normalização de `fill`/`stroke` para `currentColor`, para o ícone herdar a cor do token;
  - armazenamento em CPT privado `ag_icon` (markup sanitizado + nome + tags);
  - entrega do markup **inline** no payload de bootstrap só para os ícones usados;
  - PNG/WebP também são aceitos, renderizados como `<img>` (sem herdar cor).
- **Migração:** `Legacy_Icon_Map` converte os valores v2 (`bx bx-cart`, `bx bxs-…`) para a nova referência.

---

## 6. Painel do cliente

### 6.1 Modos de renderização

| | **Canvas** | **Clássico** |
|---|---|---|
| O que renderiza | Página própria: `wp_head()` + `<div id="ag-customer" class="ag-root">` + `wp_footer()`, **sem** header/footer do tema | Dentro do template do tema: substitui a saída do shortcode/bloco `[woocommerce_my_account]` pelo ponto de montagem |
| Como | `template_include` em `is_account_page()` → `Frontend/Views/canvas.php` | filtro do conteúdo da Minha Conta + compat por tema (`Integrations/Themes`) |
| Uso típico | Painel "app-like", design próprio | Lojas que querem manter menu e rodapé do tema |
| Extras | Logo, link "voltar à loja", seletor de tema claro/escuro | Herda largura do container (opção "full width") |

O modo é global, com override por tela opcional (ex.: login em Canvas, painel em Clássico). Mantemos `wp_head`/`wp_footer` nos dois modos para gateways, pixels e plugins de cache continuarem funcionando.

### 6.2 Roteamento

- `createWebHistory(baseUrl)` com a URL real da Minha Conta: `/minha-conta/orders/`, `/minha-conta/view-order/123/` etc. Os slugs vêm das configurações de endpoints do WooCommerce, então deep links, F5 e links de e-mail continuam funcionando.
- O PHP continua registrando os endpoints (rewrite) e, no primeiro carregamento, entrega a rota atual no payload. A navegação seguinte é client-side.
- Abas do tipo "link externo" e endpoints marcados como `server` (ver 6.4) fazem navegação completa.

### 6.3 Telas (views)

Dashboard (widgets configuráveis: boas-vindas, estatísticas, pedidos recentes, atalhos) · Pedidos (filtro, busca, paginação) · Detalhe do pedido (itens, totais, endereços, notas, "pedir novamente", cancelar, pagar) · Downloads · Endereços (cobrança/entrega com os campos do checkout, incluindo campos customizados via `woocommerce_*_fields`) · Detalhes da conta (nome, e-mail, troca de senha) · Avatar · Métodos de pagamento · Abas personalizadas · Login, cadastro, recuperar e redefinir senha · Notificações (substitui os notices do WC).

### 6.4 Fallback para endpoints de terceiros

Plugins como Subscriptions, Memberships, Dokan ou gateways (adicionar cartão no Stripe) renderizam HTML e scripts via `woocommerce_account_{endpoint}_endpoint`. Para não quebrá-los:

- Cada endpoint tem um **renderer**: `vue` (componente nativo) ou `server`.
- No modo `server`, a página carrega por completo. O PHP renderiza a saída do hook num slot dentro do layout Vue, e scripts e estilos do terceiro rodam normalmente.
- Começamos com `add-payment-method` e endpoints desconhecidos em `server`. Integrações nativas (ex.: Subscriptions em Vue) entram na Fase 7.

### 6.5 API do cliente (`account-genius/v1`)

| Método | Rota | Descrição |
|---|---|---|
| GET | `/customer/bootstrap` | usuário, navegação, config pública, tokens, strings |
| GET | `/customer/dashboard` | dados dos widgets |
| GET | `/customer/orders` | lista paginada (`X-WP-Total`), filtros por status e período |
| GET | `/customer/orders/{id}` | detalhe (verifica posse: `customer_id === get_current_user_id()`) |
| POST | `/customer/orders/{id}/again` · `/cancel` | reaproveita a lógica do WC |
| GET | `/customer/downloads` | downloads disponíveis |
| GET/PUT | `/customer/addresses/{billing\|shipping}` | valida com os campos do checkout |
| GET/PUT | `/customer/account` | dados da conta; troca de senha exige a senha atual |
| POST/DELETE | `/customer/avatar` | upload com limite de tipo e tamanho |
| GET/DELETE/POST | `/customer/payment-methods[/{id}[/default]]` | tokens salvos |
| GET | `/customer/tabs/{id}/content` | conteúdo da aba personalizada (shortcode/HTML renderizado) |
| POST | `/auth/login` · `/auth/register` · `/auth/lost-password` · `/auth/reset-password` · `/auth/logout` | respeitam os hooks `authenticate`, `woocommerce_process_login_errors` e `woocommerce_registration_errors` (compat com reCAPTCHA e anti-spam); após login/logout a página recarrega para renovar o cookie e o nonce |

Não usamos a WC REST API v3 no cliente: ela exige chaves ou capabilities de gestão. Nossas rotas aplicam regras de posse e retornam só o que a tela precisa.

---

## 7. Painel de configurações (admin)

Uma app Vue montada no menu próprio **Account Genius** (fora do menu do WooCommerce), com as
subpáginas Configurações, Ferramentas e Licença e rotas por hash, como no Headpress. As abas
(Geral, Navegação, Painel, Aparência, Ícones) ficam só em Configurações.
O visual segue o design system de admin da MeuMouse (o mesmo do Joinotify): cabeçalho com a logo do
Account Genius, abas segmentadas, painel branco com linhas de configuração (título e descrição à
esquerda, controle à direita) e uma barra de salvar fixa por tela. Os componentes do cliente recebem
esse visual pelo tema fixo `Appearance\Admin_Theme`, sem tocar na aparência configurada pela loja.
Ferramentas: um único `npm` na raiz (`app/` é um npm workspace, um só `package-lock.json`).

| Tela | Conteúdo |
|---|---|
| Geral | modo de renderização, página da conta, módulos (liga/desliga), comportamento de login/cadastro |
| Navegação | gerenciador de abas: arrastar para ordenar, ativar/desativar nativas, criar abas (conteúdo: editor/shortcode, link, endpoint de terceiro), ícone, visibilidade por papel de usuário |
| Aparência | customizer visual (seção 8) |
| Ícones | biblioteca de ícones enviados (upload, renomear, excluir, uso) |
| Dashboard | widgets do painel do cliente (ordem, visibilidade, textos) |
| Licença | ativar/desativar/verificar licença, versões e rollback, tudo via MDS |
| Ferramentas | importar/exportar configurações, reset, status do sistema, log |

Rotas admin: `GET /admin/bootstrap`, `PUT /admin/settings/{module}`, `GET|POST|PUT|DELETE /admin/tabs[/{id}]`, `PUT /admin/tabs/order`, `GET|PUT /admin/appearance`, `GET /admin/appearance/presets`, `POST /admin/appearance/import`, `GET /admin/appearance/export`, `GET|POST|DELETE /admin/icons[/{id}]`, `GET /admin/preview-data`, `GET /admin/license`, `POST /admin/license/{activate|deactivate|check}`, `GET /admin/license/versions`, `POST /admin/license/rollback`, `GET|POST /admin/tools/{export|import|reset}`.

---

## 8. Customizer visual (design system)

### 8.1 Modelo de dados (3 níveis)

1. **Tokens globais**: cores (primary, secondary, background, surface, text, muted, border, success, warning, danger, info), tipografia (família: herdar do tema ou Google Font, tamanho base, escala, pesos), raio, densidade de espaçamento, sombras, bordas, transições, modo escuro (claro/escuro/automático com tokens próprios).
2. **Tokens de componente**: para cada componente da seção 4, propriedades por variante e estado (`button.primary.bg`, `button.primary.hover.bg`, `nav-item.active.color`, `card.padding`, `table.row.hover-bg`, `badge.status.completed.bg` …). O valor pode ser literal (`#111`) ou referência a token global (`{color.primary}`).
3. **Layout**: posição da navegação (esquerda/direita/topo), estilo do menu, largura do container, header do Canvas, cartão do usuário, ordem dos widgets, layout da lista de pedidos (tabela ou cards).

O schema dos tokens fica em PHP (`Appearance\Token_Schema` + `Component_Schema`) e o Vue o recebe para gerar os controles automaticamente. Adicionar um token novo não exige escrever UI.

### 8.2 Saída

- `Css_Compiler` resolve referências e gera `.ag-root { --ag-…: … }` (+ `@media (prefers-color-scheme: dark)` / `[data-ag-theme=dark]`), cacheado em option com hash, e injeta inline no `<head>`. Assim não há flash de estilo nem requisição extra.
- Os componentes só consomem variables, então a mudança de tema é instantânea e não exige rebuild.

### 8.3 Editor

- Layout de três colunas: árvore de componentes · controles (gerados pelo schema) · **preview ao vivo** em iframe.
- O iframe carrega o painel real do cliente com `?ag_preview=1` (dados de exemplo de `/admin/preview-data` ou do próprio admin) e recebe os tokens via `postMessage`. O preview mostra o resultado exato, com o CSS do tema no modo Clássico.
- **Clicar para editar**: clicar num elemento do preview (via `data-ag-component`) abre os controles dele.
- Alternância desktop/tablet/mobile, claro/escuro e modo Canvas/Clássico.
- **Presets** (Padrão, Minimal, Arredondado, Corporativo, Escuro…), **importar/exportar JSON** com `schema_version`, desfazer/refazer e "restaurar padrão" por componente.

---

## 9. Distribuição via MDS

- `admin/composer.json` com `meumouse/mds-php-sdk ^1.4` (a 1.4 explica ao admin por que uma ativação falhou). **Sem Strauss:** o loader do SDK já escolhe a versão mais nova entre os plugins que o embutem (validado no spike 5, `docs/spikes/05-mds-coexistence.md`).
- `Core\License` registra no `mds_sdk_loaded` (`product_slug: 'wc-account-genius'`, `mode: full`, `api_base_url: https://cloud.meumouse.com`) e desativa a UI nativa do SDK (`admin_menu`, painéis). A tela de licença é Vue e usa as rotas `/admin/license/*`, que chamam `license()->activate()`, `rollback()->list_versions()` etc. com checagem de capability (o SDK não checa no rollback).
- Header `Update URI: https://cloud.meumouse.com/wc-account-genius`, `shutdown()` no hook de desativação e canal `beta` para a fase de testes.
- **Removido:** `dist/versions/*` (o MDS hospeda as versões e o rollback). `updater/plugin-update-checker.json` e `dist/wc-account-genius.zip` ficam na `main` só para a release ponte (9.1) e saem na 3.1.
- **Publicação:** uma tag `vX.Y.Z` dispara `.github/workflows/release.yml`: confere a tag com a versão, gera o zip, cria a GitHub Release (corpo = changelog do readme.txt) e chama `POST /v2/github/sync` no MDS. Passo a passo, secrets e configuração do produto em `docs/distribution.md`.
- **Pendente (produto no MDS):** criar o produto `wc-account-genius`, colar a API key pública e a chave pública ed25519 em `Core\License`, criar a chave `github:sync` e os secrets `MDS_API_URL`/`MDS_API_KEY` no GitHub.

### 9.1 Caminho de atualização v2 → v3 (crítico)

Sites na v2 só enxergam o `plugin-update-checker.json`. Plano:

1. Publicar a v3 **também** pelo JSON antigo (último uso desse canal) com `npm run build && npm run release:bridge`, que copia o zip para `dist/` e atualiza o JSON com os requisitos da v3 (o updater da v2 já respeita `requires` e `requires_php`). A partir da v3, o MDS assume.
2. No upgrade, `V2_Migrator` tenta reativar a licença antiga (`wc_account_genius_license_key`) via `license()->activate()`, desde que as chaves tenham sido importadas no MDS. Se falhar, mostra um aviso pedindo reativação.
3. Declarar `Requires PHP`/`Requires at least` na resposta do MDS, para sites incompatíveis não receberem o update.

---

## 10. Migração de dados

| v2 | v3 |
|---|---|
| `wc-account-genius-setting` (`replace_default_template_my_account`, `replace_default_notices`, `enable_icons`, `enable_upload_avatar`, `primary_main_color`, `display_background_slanted`) | `account_genius_settings` por módulo; `primary_main_color` → token `color.primary`; `display_background_slanted` → opção de layout do Canvas |
| `account_genius_get_tabs_options` (serializado duas vezes) | `account_genius_tabs` (lista estruturada: id, label, endpoint, ícone, tipo, prioridade, visibilidade, renderer) |
| Ícones `bx bx-*` | referência `{source:'boxicons', name}` |
| Avatar (user meta atual) | mantido; mesma chave lida pelo `Avatar_Service` |
| `wc_account_genius_license_*`, `account_genius_license_response_object`, `account_genius_alternative_license*` | substituídas por `mds_wc_account_genius_*`; removidas na 3.1 |

O migrador é **idempotente** e **não apaga** as options da v2 até a 3.1, para permitir rollback para a 2.x via MDS. A versão do schema fica em `account_genius_db_version`.

---

## 11. Fases

### Fase 0 — Fundação e spikes
**Objetivo:** validar riscos técnicos e montar a base do repositório.
- Branch `v3`; nova árvore `/admin` + `/app`; v2 movida para referência até a migração terminar.
- Tooling: `admin/composer.json` (PSR-4, MDS SDK, svg-sanitize, WPCS, PHPCompatibility), `app/package.json` (Vue, TS, Vite, Tailwind 4, Pinia, Router, Boxicons Vue, Vitest, ESLint), scripts `build.mjs`/`version.mjs`, CI e `AGENTS.md` com as convenções.
- **Spikes (cada um com conclusão escrita em `docs/`):**
  1. Isolamento do Tailwind 4 (prefixo + important + reset escopado) nos 6 temas da seção 3.
  2. Vue Router com `createWebHistory` sobre os endpoints da Minha Conta, incluindo slugs traduzidos e WPML.
  3. Template Canvas com gateways (Stripe, Mercado Pago, Pagar.me) no "adicionar método de pagamento".
  4. Tamanho do bundle com `@boxicons/vue` (estático + loader dinâmico).
  5. MDS SDK convivendo com o Headpress e outros plugins MeuMouse no mesmo site (concluído: Strauss não é necessário).

**Aceite:** build gera um zip instalável com "hello world" Vue no admin e na Minha Conta, nos dois modos.

### Fase 1 — Núcleo do backend
- `Core\Plugin`, `Container`, `Activator`/`Deactivator`/`Upgrader`, `Capabilities`, `Compatibility` (HPOS, Blocks), checagem de dependências (WC e versão do PHP sem fatal).
- `Module_Registry` + `Abstract_Module`.
- REST: `Abstract_Route`, `Route_Registry`, middlewares (`Capability`, `Customer`, `Guest`, `Rate_Limit`, `No_Cache`) e formato de erro.
- Settings por schema (`Field`, `Schema_Registry`, `Repository`) e `GET /admin/bootstrap`.
- `Core\License` com MDS (updates, licença, rollback) e rotas `/admin/license/*`.
- `V2_Migrator` + testes com dumps reais de options da v2.
- `uninstall.php`.

**Aceite:** testes PHP verdes; licença ativa/desativa pelo REST; migração de um site v2 real sem perda.

### Fase 2 — Design system e biblioteca de componentes
- `customer.css`/`admin.css` (Tailwind 4 + `@theme` + reset escopado).
- Schema de tokens (globais + componentes) em PHP e tipos TS gerados ou espelhados.
- `Css_Compiler` + injeção inline.
- Todos os componentes da seção 4, com estados, acessibilidade (foco, ARIA, teclado) e responsividade.
- `AgIcon` + loader Boxicons + ícones customizados (upload, sanitização, CPT `ag_icon`).
- i18n (wrapper + pipeline).
- Página interna de catálogo dos componentes (rota oculta no admin) para QA visual.

**Aceite:** catálogo renderiza todos os componentes em 3 presets diferentes só trocando tokens.

### Fase 3 — Painel de configurações (admin Vue)
- `Admin\Menu`, `Admin\Assets`, `App_View`, AppShell e rotas.
- SchemaForm/FieldRenderer (campos via schema).
- Telas Geral, Navegação (CRUD + ordenação de abas, ícones, visibilidade por papel), Ícones, Dashboard, Licença, Ferramentas (import/export/reset).
- Todas as rotas `/admin/*` exceto aparência.

**Aceite:** tudo o que a v2 configurava é configurável na v3 sem tocar em PHP.

### Fase 4 — API do cliente
- Services de domínio (`Customer/*`, `Auth/*`) sobre APIs do WooCommerce (`wc_get_orders`, `WC_Customer`, `WC_Payment_Tokens`, `wc_get_customer_available_downloads`).
- Rotas `/customer/*` e `/auth/*` da seção 6.5 com `args` + `schema`, posse de recurso, rate limit e hooks de compatibilidade.
- Documentação em `docs/api/`.
- Testes de contrato (JSON Schema) e de segurança: acessar pedido de outro usuário, CSRF sem nonce, brute force no login.

**Aceite:** 100% das rotas com schema e testes; nenhum dado de outro cliente acessível.

### Fase 5 — App do cliente (Vue)
- `Frontend\Render_Mode`, `Canvas_Template`, `Classic_Renderer`, `Boot_Payload`, `Frontend\Assets`.
- Layouts Canvas e Clássico; router; stores (sessão, pedidos, notificações).
- Todas as views da seção 6.3, incluindo login/cadastro/recuperação.
- `Legacy_Endpoint_Renderer` (renderer `server`).
- Estados de carregamento (skeleton), vazio e erro; navegação mobile (barra inferior opcional).
- Abas personalizadas e avatar.

**Aceite:** fluxo completo do cliente funcionando nos dois modos e nos 6 temas de referência; Lighthouse ≥ 90 em performance e acessibilidade; JS inicial ≤ 150 KB gzip (meta a confirmar no spike).

### Fase 6 — Customizer visual
- `Appearance\*` (schema completo, presets, import/export, versionamento).
- Tela Aparência: árvore de componentes, controles automáticos, preview em iframe com `postMessage`, clicar para editar, dispositivos, claro/escuro, desfazer/refazer.
- `/admin/preview-data`.
- Presets prontos.

**Aceite:** um usuário recria o visual de um design system de referência (ex.: o tema da loja) sem CSS; export → import em outro site gera resultado idêntico.

### Fase 7 — Integrações, compatibilidade e extensibilidade
- WooCommerce Subscriptions em Vue (substitui o renderer `server`), Memberships, Clube M.
- Temas: Astra, Woodmart, Flatsome, Kadence, blocos/FSE (bloco "Account Genius" para o modo Clássico em temas de blocos).
- WPML/Polylang (slugs e strings das abas), plugins de cache (excluir a Minha Conta, `No_Cache`).
- API de extensão: `Account_Genius/*` no PHP e `window.accountGenius.registerRoute/registerWidget/registerNavItem` no JS, com add-on de exemplo em `examples/`.

**Aceite:** matriz de compatibilidade documentada; add-on de exemplo adiciona uma aba Vue sem build próprio.

### Fase 8 — QA, beta e lançamento
- Testes E2E (Playwright) dos fluxos principais; testes de regressão visual dos presets.
- Auditoria de segurança (REST, upload de SVG/avatar, XSS em abas HTML via `wp_kses_post` para quem não tem `unfiltered_html`) e de acessibilidade (WCAG 2.2 AA).
- Beta pelo canal `beta` do MDS com clientes selecionados e migração em sites reais.
- Documentação (docs.meumouse.com), changelog, assets da página do produto no MDS.
- Release 3.0.0 pelo MDS + último release pelo JSON antigo (9.1).

### Fase 9 — Login com Google (módulo `google_login`)

> Status: G1–G4 implementadas e testadas (PHP, Vitest e end-to-end em `app/e2e/google.e2e.ts`), 29/11/2026. Falta testar com um cliente OAuth real do Google Cloud.

Segue o molde do módulo `whatsapp_login`: um service é o único código que fala com o Google, as rotas usam o escopo `auth` com limite de tentativas, a sessão abre com `wp_set_auth_cookie` + `wp_login` e contas `manage_options` ficam de fora por padrão.

**Decisões tomadas**

1. **Módulo dedicado** `google_login`. A interface comum de provedores (`social_login`) só nasce quando chegar o segundo provedor.
2. **Conta existente com o mesmo e-mail** é vinculada automaticamente quando o Google diz que o e-mail está verificado (`email_verified`). A opção `link_existing` permite trocar para "pedir a senha antes".
3. **Cadastro pelo Google não exige o WhatsApp**, mesmo com `register_phone: required`: os hooks `Account_Genius/Auth/Register_*` recebem `source: google`, o módulo WhatsApp dispensa o número para cadastros externos e o `WhatsappVerifyBanner` pede depois.
4. **Logo**: o "G" colorido oficial, como pedem as diretrizes de marca do Google (exceção à regra de tokens, como um asset de marca).
5. **Fluxo**: OAuth 2.0 / OpenID Connect "authorization code" com PKCE, feito no servidor, com botão próprio (`AgButton`). O script do Google Identity Services fica de fora (código remoto, iframe que não aceita os tokens, One Tap depende de FedCM e cookies de terceiros); o One Tap pode entrar depois, como opção.

**Fluxo**

1. O cliente clica em "Continuar com Google": `POST /auth/google/start` (`remember`, `intent: login|link`). O servidor gera `state`, `code_verifier` e `nonce`, guarda num transient de uso único (10 min) e num cookie HttpOnly curto que liga o pedido ao navegador, e responde `{ url }`; o front faz `location.assign(url)`.
2. O Google volta para `GET /wp-json/account-genius/v1/auth/google/callback`: o servidor valida o `state` contra o cookie, troca o `code` em `oauth2.googleapis.com/token` (`wp_remote_post`) e valida o `id_token` (`iss`, `aud`, `exp`, `nonce`, `email_verified`, `hd` quando há lista de domínios). Escopos `openid email profile`, sem refresh token; nenhum token do Google é guardado.
3. Sessão aberta e 302 para a Minha Conta (ou para o retorno validado com `wp_validate_redirect`). Erros: `wc_add_notice` + 302, mostrados como toast pelo boot payload.
4. Vincular pelo perfil: no REST o retorno do Google chega sem nonce (usuário 0), então o id do usuário fica no `state` (gravado em `start`, que tem nonce) e o retorno confere com `wp_validate_auth_cookie()` que é a mesma pessoa.

**Qual conta abre**

1. `sub` já vinculado (user meta `account_genius_google`: `sub`, e-mail, `linked_at`): entra.
2. E-mail verificado de uma conta sem vínculo: segue `link_existing` (padrão: vincula e entra).
3. Nenhuma conta: cria pelo `Auth_Service::register()`, respeitando `woocommerce_enable_myaccount_registration` e a opção `allow_register`; usuário e senha gerados, nome e sobrenome do token.
4. `manage_options` bloqueado por padrão (filtro `Account_Genius/Google_Login/Allow_User`), para não contornar o 2FA dos administradores.

**Backend**

- `Modules/Google_Login/`: `Google_Login_Module`, `Google_Login_Service` e `Google_Client` (HTTP; endpoints num filtro, usado pelos testes).
- Rotas `Auth/Google_Start`, `Auth/Google_Callback` e `Customer/Google_Link` (POST vincula, DELETE desvincula).
- Tipos de campo novos no Settings, reutilizáveis: `secret` (só escrita: o GET devolve `{ set: true }`, salvar vazio mantém o valor, a exportação das Ferramentas omite; hoje o `Tools_Export` exporta todas as settings) e `copy` (só leitura, para a URI de redirecionamento que vai no Google Cloud).
- Opções: `client_id`, `client_secret`, `button_position`, `allow_register`, `link_existing`, `allowed_domains` (Workspace), `import_name` (ligada), `import_avatar` (desligada: mais uma requisição e privacidade). Constantes `ACCOUNT_GENIUS_GOOGLE_CLIENT_ID` / `ACCOUNT_GENIUS_GOOGLE_CLIENT_SECRET` no wp-config têm prioridade.
- `customer_config`: `ready` só com id, secret e HTTPS (ou localhost); logado, o estado do vínculo.
- Exporter e eraser de privacidade (como `Customer/Phone.php`), limpeza do meta no `uninstall.php`, exemplo no `Preview_Data`.

**Frontend**

- `components/auth/GoogleButton.vue` (`AgButton` outline com o logo) e `AgDivider` "ou" na `LoginView`, no login e no cadastro, ao lado do WhatsApp.
- Card "Contas conectadas" na `AccountView`: vincular e desvincular (`AgConfirmDialog`, que avisa para usar "Esqueci a senha" quando o cliente nunca definiu uma).
- `customerApi.googleStart`, `googleLink`, `googleUnlink` e os tipos em `types.ts`.

**Etapas**

- **G1 — backend:** tipos de campo `secret` e `copy`, módulo, service, rotas e `tests/google-login-test.php` (Google simulado com `pre_http_request`: `state` inválido ou reutilizado, `aud`/`nonce` errados, token expirado, e-mail não verificado, domínio fora da lista, admin bloqueado, vínculo, criação, cadastro fechado).
- **G2 — telas de login e cadastro:** botão, posição, erros como toast; teste Vitest do botão.
- **G3 — perfil:** vincular e desvincular, privacidade, preview.
- **G4 — fechamento:** AGENTS.md, `docs/extending.md` (hooks), documentação da API, traduções em `languages/manual/` (pt_BR, es_ES) e e2e com endpoint falso pelo filtro.
- **Depois:** One Tap opcional, outros provedores (Apple, Facebook) e storefront headless do Headpress (na primeira versão o retorno sempre vai para a Minha Conta do WordPress).

**Aceite:** um cliente novo cria a conta com o Google e cai no painel; um cliente com conta pelo e-mail entra com o Google e a conta fica vinculada; um administrador é recusado; vincular e desvincular funcionam pelo perfil; o client secret nunca aparece na API do admin nem na exportação.

---

## 12. Decisões a confirmar

1. **PHP mínimo 8.1** (como o Headpress) ou manter 7.4? Recomendação: 8.1. Hoje o plugin exige 7.4, e o MDS impede o update em sites com PHP antigo.
2. **A licença bloqueia recursos ou só updates?** Na v2, o painel de configurações exige licença válida; no Headpress, a licença bloqueia só updates e downloads. Recomendação: seguir o Headpress (só updates). Isso precisa de decisão comercial.
3. **TypeScript** no `/app`: recomendado, para manter o padrão do Headpress e tipar o contrato da API.
4. ~~**Slug no MDS:**~~ — decidido: `wc-account-genius` (o mesmo da pasta e do arquivo principal; opções e hooks do SDK com o prefixo `mds_wc_account_genius_*`).
5. **Telas de login/cadastro em Vue** fazem parte da 3.0 ou ficam com o template do WC até a 3.1?
6. **Fontes:** permitir Google Fonts no customizer (impacto em LGPD/performance) ou só herdar do tema e usar fontes do sistema?

## 13. Riscos

| Risco | Mitigação |
|---|---|
| CSS do tema vazando no painel (modo Clássico) | prefixo `ag:` + `important` + reset escopado; spike da Fase 0; modo Canvas como saída |
| Plugins de terceiros que injetam HTML na Minha Conta | renderer `server` por endpoint (6.4) |
| Gateways que exigem scripts na página | `wp_head`/`wp_footer` mantidos; "adicionar método de pagamento" em `server` |
| Bundle grande (Vue + ícones) | rotas lazy, ícones por chunk, orçamento de bundle no CI |
| Sites v2 sem caminho de update | release ponte pelo JSON antigo + reativação automática da licença |
| SEO/cache na Minha Conta | páginas já são `noindex` e privadas; `No_Cache` nas rotas REST |
| Upload de SVG malicioso | sanitização no servidor, só para `manage_account_genius`, servido inline já limpo |
| Login com Google tomando conta alheia (CSRF de login, e-mail não verificado) | `state` de uso único ligado ao navegador, PKCE, `nonce`, só e-mail verificado, admins fora por padrão |
| Client secret do Google vazando | campo `secret` só de escrita, fora da exportação, ou constante no wp-config |

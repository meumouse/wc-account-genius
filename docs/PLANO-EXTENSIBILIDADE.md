# Account Genius 3 — Plano de extensibilidade do painel (fases EX1–EX7)

Objetivo: terceiros **inserem e modificam** componentes do painel do cliente **a partir do PHP**, sem
build e sem escrever Vue, e as integrações mais comuns (login social, status de pedido personalizados,
cartões salvos, telas de add-ons) entram por registros documentados, não por edições no core.

**Premissa: o frontend continua sendo Vue.** O PHP não gera HTML nem substitui as views. O que muda
é a API: as respostas REST e o boot payload passam a descrever também **quais componentes a tela
mostra, em que ordem e com quais props**, e essa descrição passa por filtros e ações
`Account_Genius/*`. O Vue lê a descrição e renderiza com os componentes `Ag*` de sempre. Ou seja,
alterar o painel pelo PHP = alterar a API com hooks (AGENTS.md, regra 1, "API first").

Documento para o dono do produto. O código, os hooks e a documentação técnica seguem em inglês
(AGENTS.md, regra 8); este plano vira `docs/extending.md` à medida que as fases fecham.

---

## 1. Ponto de partida (o que já existe)

| Já temos | Limite atual |
|----------|--------------|
| ~70 filtros/ações `Account_Genius/*` (lista em `docs/extending.md`) | Quase todos mexem em **dados** (detalhe do pedido, rastreio, notas fiscais). Para aparecer na tela, o dado precisa de um campo que a view já conheça. |
| `window.accountGenius` (`registerRoute`, `registerWidget`, `registerNavItem`, `ui` com 11 componentes) | Exige JavaScript com funções `h()` (ver `examples/account-genius-loyalty`). Quem só sabe PHP não usa. |
| Renderer `server` (HTML de terceiros em `.ag-raw`) | Funciona, mas o HTML não tem a cara do painel nem segue os tokens. |
| Abas `sections` (`text`, `cards`, `faq`, `cta`, `links`) renderizadas por `ContentView` | É uma UI dirigida por dados, mas fechada: só o lojista cria, só 5 blocos. |
| Login Google e WhatsApp | Fixos no código (`LoginView.vue` importa `GoogleButton` e `WhatsappLogin`; `AccountView.vue` importa `GoogleAccountCard` e `WhatsappNumberCard`). Um terceiro provedor exige editar o core. |
| Status de pedido | Abas de `OrdersView.vue` com grupos fixos (`open: pending,failed,on-hold,processing`…); `Orders_Service::tracker()` só conhece os status nativos. Status de plugins ("Enviado", "Entregue", "Aguardando retirada") caem só em "Todos" e não viram etapa. Só o tom é filtrável (`Status_Tone`). |
| Cartões salvos | Cores das bandeiras fixas em hexadecimal em `AgPaymentMethodCard.vue` (fere a regra 3, "tokens, não valores"); tokens que não são cartão (Pix automático, boleto recorrente, PayPal, SEPA) aparecem como cartão genérico; "Adicionar" só leva à página `add-payment-method`. |

Conclusão: falta uma **descrição dos componentes na API** (o PHP descreve e filtra, o Vue renderiza),
tanto para **inserir** componentes novos quanto para **modificar** os que as views já mostram
(esconder, reordenar, trocar props, envolver ou substituir), e **registros específicos** para as
integrações recorrentes. Os registros usam essa descrição por baixo, então um investimento serve aos
dois.

---

## 2. Arquitetura proposta

```
PHP (serviços)  ──►  payload da API (dados + ui)  ──►  filtros/ações Account_Genius/Ui/*  ──►  JSON
                                                                                               │
Vue (views)  ◄── renderiza seções nativas e nós com os componentes Ag* ◄── lê ui.view / ui.regions
```

- **Vue é dono da renderização**: as views, o roteador, os layouts, o estado e as interações
  continuam em Vue. Uma seção nativa (ex.: "Itens" do pedido) continua sendo um componente Vue com
  sua lógica; o PHP só decide se ela aparece, onde e com quais props públicas.
- **PHP é dono da descrição**: tudo que o PHP muda chega pelo payload que o Vue já consome (resposta
  REST da tela ou boot payload). Nenhum HTML de PHP entra na view, exceto o renderer `server` que já
  existe e o nó `html` sanitizado.
- **Três operações**, todas por hooks:
  1. **Inserir** componentes novos (nós, 2.1) em regiões (2.3);
  2. **Modificar** componentes nativos (manifesto da view, 2.2);
  3. **Registrar** integrações (login, status, pagamentos: 2.5–2.7), que geram inserções e
     modificações por baixo.

### 2.1 Inserir: componentes descritos em PHP ("nós")

O PHP monta uma árvore JSON de nós; o Vue a renderiza com os mesmos componentes `Ag*`.

```php
use MeuMouse\Account_Genius\Ui\Ui;

Ui::card( array( 'title' => __( 'Seus pontos', 'meu-plugin' ) ), array(
	Ui::metric( array( 'label' => __( 'Saldo', 'meu-plugin' ), 'value' => 1250 ) ),
	Ui::button( array( 'label' => __( 'Resgatar', 'meu-plugin' ), 'icon' => 'gift' ) )
		->action( Ui::request( 'POST', 'meu-plugin/v1/redeem', array(
			'confirm' => __( 'Resgatar 1.000 pontos?', 'meu-plugin' ),
			'then'    => 'reload',
		) ) ),
) );
```

Vira `{ "component": "card", "props": {…}, "children": [ … ] }`.

**Backend (`admin/src/Ui/`, novo):**

- `Node` (imutável, `jsonSerialize()`), `Ui` (fábrica estática: um método por componente do catálogo),
  `Action` (ações, ver abaixo).
- `Catalog`: componentes permitidos e, para cada um, as props aceitas com tipo
  (`string`, `int`, `bool`, `enum`, `icon`, `url`, `money`, `date`, `nodes`). Filtro
  `Account_Genius/Ui/Catalog` para add-ons que registrarem componentes JS próprios.
- `Sanitizer`: valida a árvore contra o catálogo **antes** de sair do servidor — componente
  desconhecido é descartado (com `Logger` em `WP_DEBUG`), props fora do esquema são removidas, textos
  vão como texto (o Vue escapa), URLs passam por `esc_url_raw()`, ícones viram `Icon_Ref` e entram em
  `Icon_Resolver` (para não importar ícones em runtime, AGENTS.md §4.2). O único nó com HTML é `html`,
  que passa por `wp_kses_post()` e é renderizado dentro de `.ag-raw`.
- Limites: profundidade e quantidade de nós (proteção contra árvores gigantes no boot payload).

**Frontend (`app/src/shared/ui-schema/`, novo):**

- `AgNodeRenderer.vue`: recursivo, mapeia `component` → componente `Ag*` por um registro
  (`nodeRegistry.ts`). Componentes pesados (gráficos, carrossel, telefone) entram por `import()`
  sob demanda, para não pesar no primeiro carregamento (teste de orçamento do bundle continua valendo).
- Componentes registrados por JS (`registerNodeComponent(name, component)`) também viram nós — o
  caminho JS e o PHP convergem.
- Catálogo inicial (o que já existe em `shared/ui`): `stack`/`grid` (layout com container queries),
  `card`, `section`, `text`, `heading`, `notice`, `banner`, `badge`, `button`, `link`, `icon`,
  `description_list`, `list`, `metric`, `stat_tile`, `progress`, `timeline`, `copy_field`,
  `empty_state`, `table`, `chart_bar`, `chart_area`, `chart_donut`, `carousel`, `accordion`, `tabs`,
  `image`, `divider`, `html`, `form` (2.4).
- Cada nó recebe `data-ag-component` do componente real, então o editor visual e os tokens funcionam
  sem nada a mais.

**Ações** (`Ui::link()`, `Ui::request()`, `Ui::modal()`, `Ui::copy()`, `Ui::navigate()`):

- `link`: URL externa ou da loja (nova aba opcional).
- `navigate`: rota interna do painel (`endpoint` + `value`, resolvido por `session.endpointPath()`).
- `request`: chamada JSON a `account-genius/v1` **ou** a outro namespace do mesmo site (somente
  caminhos relativos a `rest_url()`; nunca host externo), com nonce, `confirm` opcional
  (`AgConfirmDialog`), e o que fazer depois: `reload` (região/tela), `toast`, `redirect`, `replace`
  (a resposta traz novos nós para a região).
- `modal`: abre `AgModal` com uma árvore de nós (vira bottom sheet no celular, como os demais).
- `copy`: copia um valor (código de cupom, chave Pix).

### 2.2 Modificar: manifesto das views nativas

Cada view Vue passa a ser montada a partir de um **manifesto**: a lista das suas seções, com id
estável, área, ordem e props públicas. O manifesto viaja na API e passa por um filtro antes de
chegar ao Vue, então um plugin consegue alterar o que o core já mostra sem tocar no Vue.

```php
use MeuMouse\Account_Genius\Ui\Ui;
use MeuMouse\Account_Genius\Ui\View_Manifest;

add_filter( 'Account_Genius/Ui/View/order', function ( View_Manifest $view, array $context ) {
	$view->hide( 'order.downloads' );                                   // esconder
	$view->move( 'order.tracking', 'main', array( 'before' => 'order.items' ) ); // reordenar / mudar de área
	$view->set_props( 'order.items', array( 'title' => __( 'Produtos', 'meu-plugin' ) ) ); // trocar props públicas
	$view->insert( Ui::notice( array( 'tone' => 'info', 'text' => '…' ) ), array( 'after' => 'order.tracker' ) ); // inserir
	$view->wrap( 'order.invoices', Ui::accordion( array( 'title' => __( 'Notas fiscais', 'meu-plugin' ) ) ) ); // envolver
	$view->replace( 'order.note', Ui::component( 'meu-plugin/nota-do-pedido', array( 'order' => $context['order']->get_id() ) ) ); // substituir
	return $view;
}, 10, 2 );
```

**Como funciona:**

- **Seções nativas continuam em Vue.** Cada view é refatorada para que cada bloco seja uma seção
  nomeada (`order.tracker`, `order.items`, `order.invoices`, `order.tracking`, `order.billing_address`,
  `order.shipping_address`, `order.note`, `order.downloads`, `order.updates`, `order.subscriptions`…).
  Um componente `AgViewSections` percorre o manifesto e, para cada id nativo, renderiza o bloco Vue
  correspondente; para um nó, usa o `AgNodeRenderer`; para um componente registrado por JS
  (`registerSectionComponent`), usa esse componente. A lógica de cada seção (estado, requisições,
  diálogos) não sai do Vue.
- **Manifesto padrão no PHP** (`Ui\View_Registry`): cada view declara suas seções, áreas (`header`,
  `main`, `sidebar`, `footer`) e quais props de cada uma são **públicas** (título, descrição, ícone,
  rótulos, variante, colunas, `collapsed`…). `set_props()` fora da lista é ignorado (com aviso em
  `WP_DEBUG`); o visual (cores, raios, sombras) continua sendo do editor de aparência, nunca do
  manifesto (regra 3).
- **Entrega:** views com rota REST recebem `ui.view` na própria resposta (pedido, conta, dashboard,
  métodos de pagamento, assinaturas…); views que renderizam sem requisição (login, cadastro, shell)
  recebem pelo boot payload (`ui.views.login`, `ui.views.shell`).
- **Robustez:** uma seção nativa que o core adicionar numa versão futura e que não esteja no
  manifesto filtrado entra na posição padrão; um id desconhecido em `hide()`/`move()` é ignorado.
  Assim, atualizar o core não quebra quem modificou a view, e vice-versa.
- **Listas também:** as colunas da tabela de pedidos (`orders_layout: table`) e os campos de
  `AgOrderRow`/`AgOrderCard` entram no manifesto de `orders` (`$view->columns()->add( 'tracking',
  __( 'Rastreio' ), fn( WC_Order $order ) => Ui::badge( … ) )`), com o valor de cada linha calculado
  no servidor e enviado junto com o pedido.
- **Padrões de componente:** filtro `Account_Genius/Ui/Component_Defaults` para props não visuais
  que valem para o painel inteiro (ex.: tamanho padrão de botões em formulários, confirmação antes de
  excluir). Visual fica fora, pelo mesmo motivo acima.
- **Ações relacionadas:** `Account_Genius/Ui/Views/Register` (registrar uma view nova com manifesto,
  usada por `Screen_Registry`, 2.4) e `Account_Genius/Ui/View_Built` (depois do filtro, para logs e
  testes).
- **Prévia:** o editor de aparência aplica os mesmos filtros sobre `Preview_Data`, então as
  alterações de um plugin aparecem na prévia.
- **Futuro possível:** como o manifesto já é dado, o lojista poderia esconder e reordenar seções pelo
  admin (o editor de layout gravaria um manifesto base, e os filtros de plugins rodariam por cima).
  Fica como decisão (5.6), fora do escopo inicial.

### 2.3 Inserir em regiões (onde os nós aparecem)

Cada view ganha pontos nomeados. O PHP preenche com um filtro por região, que recebe o contexto:

```php
add_filter( 'Account_Genius/Ui/Region/order.sidebar', function ( array $nodes, array $context ) {
	$order = $context['order']; // WC_Order já verificado como do cliente
	$nodes[] = Ui::card( array( 'title' => 'Garantia' ), array( /* … */ ) );
	return $nodes;
}, 10, 2 );
```

- **Entrega:** regiões do shell e do login vão no boot payload (renderizam sem requisição); regiões
  de tela vão na resposta REST da própria tela (`ui.regions` em GET /customer/orders/{id},
  /customer/account, /customer/dashboard…), então não há requisição extra. Os esquemas de resposta
  (`Customer\Schemas`) ganham `ui`.
- **Prioridade/posição:** cada nó pode ter `priority` (ordem dentro da região).
- **Mapa inicial de regiões:**

| View | Regiões |
|------|---------|
| Shell | `shell.topbar.actions`, `shell.sidebar.footer`, `shell.user_menu`, `shell.announcements` |
| Login / cadastro | `auth.providers` (2.5), `auth.login.before_form`, `auth.login.after_form`, `auth.register.after_fields`, `auth.footer` |
| Dashboard | widgets declarados em PHP (2.4) + `dashboard.before`, `dashboard.after` |
| Pedidos (lista) | `orders.before_list`, `orders.row.meta` (por pedido, curto: um badge, uma data) |
| Pedido (detalhe) | `order.header.actions`, `order.main.before_items`, `order.main.after_items`, `order.sidebar`, `order.after` |
| Downloads | `downloads.before`, `downloads.item.actions` |
| Endereços | `addresses.after` |
| Métodos de pagamento | `payment_methods.before`, `payment_methods.method.actions`, `payment_methods.after` |
| Conta | `account.cards` (cards ao lado de "Informações pessoais"), `account.security`, `account.after` |
| Assinatura | `subscription.sidebar`, `subscription.after` |

- **Prévia:** `Preview_Data` ganha `ui.regions` de exemplo; o filtro `Account_Genius/Preview/Data`
  continua sendo o caminho para add-ons mostrarem suas regiões no editor de aparência.

### 2.4 Telas, widgets e formulários a partir do PHP

- **Telas** (`Ui\Screen_Registry`, filtro/ação `Account_Genius/Ui/Screens`): um add-on declara
  `id`, `endpoint`, `label`, `icon` e um `callback( WP_User $user, array $query ): array` que devolve
  a árvore de nós. O core cuida do resto: endpoint do WooCommerce, item de navegação (como os de
  módulo, editável no Navigation), entrada em `Vue_Endpoints`, rota `GET /customer/screens/{id}` e
  a view genérica `ScreenView` (cabeçalho, `ViewState`, breadcrumb). Exemplo de uso: "Meus pontos",
  "Lista de desejos", "Tickets de suporte", "Indique e ganhe", "Meus cursos".
- **Widgets do dashboard** (`Ui\Widget_Registry`, filtro `Account_Genius/Ui/Widgets`): `id`, `label`,
  `size` padrão, `callback( $user_id ): array` de nós. Entra automaticamente nas opções de layout
  (`dashboard_widgets`, Dashboard screen) — hoje o add-on precisa mexer em `Appearance/Layout` à mão.
  Os dados vão junto de GET /customer/dashboard.
- **Formulários** (nó `form`): os campos usam a mesma definição de `Settings\Field` (tipo, rótulo,
  padrão, `depends_on`, `options`), renderizados com `AgFormField` + `AgInput`/`AgSelect`/`AgSwitch`/
  `AgPhoneInput`…; envio por uma ação `request`; erros 422 com `data.fields` aparecem sob cada campo
  (o mesmo contrato de hoje). Botões no `AgActionBar` quando o formulário é a página.
- **Ilhas no renderer `server`:** a função `account_genius_render_ui( $nodes )` imprime
  `<div data-ag-ui='…json…'>` com HTML de fallback; o `ServerView` encontra esses elementos e monta o
  `AgNodeRenderer` neles. Plugins que já imprimem HTML nos endpoints podem migrar aos poucos, sem
  trocar de arquitetura.
- **Blocos de abas `sections`:** passam a ser um caso particular dos nós (mesmo renderer), e o
  filtro `Account_Genius/Tabs/Section_Types` permite add-ons oferecerem blocos novos ao lojista no
  `SectionsEditor` (campos do bloco = `Settings\Field`).

### 2.5 Registro de provedores de login (login social)

`Auth\Provider_Registry` + `Auth\Provider_Interface` (filtro/ação `Account_Genius/Auth/Providers`):

| Método | Para quê |
|--------|----------|
| `id()`, `label()`, `mark()` | Nome e marca (`Icon_Ref` ou SVG sanitizado por `Svg_Sanitizer`; marcas de terceiros são a exceção aos tokens, como o `GoogleMark`). |
| `type()` | `redirect` (o botão leva a uma URL: OAuth do próprio plugin), `component` (componente JS registrado: fluxos de código, como o WhatsApp), `html` (fallback: o markup do plugin em `.ag-raw`). |
| `start_url( $context )` | Para `redirect`: URL de início, com retorno ao painel (o `?ag_notice=` de `Customer\Notices` já cobre o retorno). |
| `contexts()` | `login`, `register`, `link` (cartão "Contas conectadas" na conta). |
| `is_linked( $user_id )`, `link_url()`, `unlink( $user_id )` | Cartão de contas conectadas genérico em `AccountView` (substitui `GoogleAccountCard`). |
| `is_ready()` | Esconde o botão enquanto a integração não está configurada (como `whatsapp_login.ready`). |

- O lojista ordena e escolhe a posição (acima/abaixo do formulário) num só lugar, no Features
  (hoje é `button_position` do Google e `default_method` do WhatsApp, separados).
- **Dogfooding:** Google e WhatsApp passam a ser provedores do registro. `LoginView` e `AccountView`
  deixam de importá-los diretamente; o comportamento atual é mantido (testes e2e `google.e2e.ts`
  e de WhatsApp garantem).
- **Adaptadores prontos** (cada um isolado numa classe, ativo só se o plugin estiver ativo, como
  `Whatsapp_Login_Service` é o único que toca o Joinotify): candidatos Nextend Social Login, Super
  Socializer, WooCommerce Social Login e miniOrange Social Login. Antes de escrever cada um, conferir
  a API real no código do plugin (AGENTS.md, regra 7) — a lista final depende do que a decisão 5.2
  priorizar.
- **Desafio pós-login** (2FA): filtro `Account_Genius/Auth/Login_Challenge`, para que plugins como
  Two Factor / Wordfence peçam o segundo fator dentro do painel em vez de quebrar o login via REST
  (hoje o login REST chama `wp_signon` direto). Item a validar com cada plugin.

### 2.6 Registro de status de pedido

`Orders\Status_Registry` monta, para **todo** status de `wc_get_order_statuses()` (inclusive os
criados por plugins), um descritor:

```php
array(
	'key'     => 'shipped',
	'label'   => 'Enviado',          // wc_get_order_status_name()
	'tone'    => 'info',             // substitui STATUS_TONES + Status_Tone (o filtro antigo continua)
	'icon'    => 'truck',
	'group'   => 'open',             // aba da lista: open, completed, closed ou um grupo novo
	'step'    => array( 'after' => 'processing', 'label' => 'Pedido enviado' ), // etapa no tracker
	'stopped' => false,              // encerra o tracker (como cancelled/refunded/failed)
	'paid'    => true,
)
```

- Filtro `Account_Genius/Orders/Statuses` (descritores) e `Account_Genius/Orders/Status_Groups`
  (abas: id, rótulo, ordem).
- `OrdersView` passa a ler os grupos do boot payload (fim do mapa fixo em TypeScript); as contagens
  usam os mesmos grupos.
- `Orders_Service::tracker()` monta as etapas a partir do registro: um status "Enviado" vira etapa
  entre "Em preparação" e "Concluído", com data quando houver (via nota do pedido ou meta, por
  filtro). `Account_Genius/Orders/Tracker` continua como último ajuste.
- **Tela no admin** (seção "Pedidos" do Settings, ou um card no Navigation): lista os status
  desconhecidos detectados e deixa o lojista escolher grupo, tom, ícone e se é etapa — para lojas
  que usam plugins de status personalizado sem precisar de código. Gravado em `account_genius_settings`.
- **Ações do pedido:** `wc_get_account_orders_actions()` continua sendo a fonte (plugins que já usam
  `woocommerce_my_account_my_orders_actions` seguem funcionando); o filtro
  `Account_Genius/Orders/Action_Meta` acrescenta ícone, variante, `confirm` e o tipo `request`
  (ação via REST sem sair da página, ex.: "Confirmar recebimento", "Solicitar devolução").

### 2.7 Registro de métodos de pagamento salvos

`Payments\Method_Type_Registry` (filtro `Account_Genius/Payment_Methods/Types`):

- **Tipos de token:** `CC` e `eCheck` nativos, mais os tipos próprios de gateways (classes que
  estendem `WC_Payment_Token`). Cada tipo declara: rótulo, campos a exibir (final, validade, e-mail
  da conta, banco), marca/ícone e o "rosto" do cartão.
- **Bandeiras por tokens:** as cores de `AgPaymentMethodCard` saem do hexadecimal e vão para o
  `Component_Schema` (`--ag-payment-card-<brand>-from/to`), com as cores atuais como padrão. Filtro
  `Account_Genius/Payment_Methods/Brands` para bandeiras novas (Hipercard, Cabal, Elo já mapeada…).
  O lojista pode ajustar no editor visual.
- **Adicionar método:** cada gateway declara o modo — `server` (padrão: a página `add-payment-method`
  no renderer `server`, com os scripts do gateway, conclusão do spike 03), `redirect` ou `component`
  (componente JS do gateway dentro de um `AgModal`). Com mais de um gateway, um seletor antes.
- **Ações por método:** região `payment_methods.method.actions` + `Action_Meta` (ex.: "Atualizar
  validade", "Usar nas assinaturas"). `Can_Delete`/`Deleted` continuam.
- O módulo Subscriptions migra o que hoje faz por `Payment_Methods/Method` para o registro, como
  prova de que a API cobre um caso real.

### 2.8 API JavaScript (para quem quer ir além do PHP)

O PHP decide **o quê e onde**; quando um add-on precisa de um componente Vue próprio (interação que o
catálogo não cobre), ele o registra em JS e o PHP o referencia pelo nome (`Ui::component( 'meu-plugin/x' )`
ou `$view->replace( …, Ui::component( … ) )`). O componente recebe as props que o PHP mandou.

- `ui` passa a expor todo o catálogo (hoje 11 componentes) + `AgNodeRenderer` + `AgViewSections`.
- `registerNodeComponent(name, component, propsSchema?)` — componente JS que o PHP pode usar como nó.
- `registerSectionComponent(view, id, component)` — componente Vue para uma seção do manifesto
  (nova ou substituindo uma nativa); recebe os dados da resposta da view e as props do manifesto.
- `registerAuthProvider(id, component)`, `registerPaymentAddComponent(gateway, component)`.
- `useSession()`, `usePageBar()`, `useResource()` expostos de forma estável.
- Tipos publicados (`account-genius.d.ts` gerado no build, fora do zip ou em `app/src`), para
  add-ons em TypeScript.
- O mesmo para o admin: `registerSettingsSection()` para add-ons terem uma tela de configuração
  própria além do diálogo do Features.

### 2.9 Contrato e compatibilidade

- `ui_version` no boot payload; o catálogo só cresce em versões menores. Remoção ou mudança de prop
  = aviso de depreciação (`_deprecated_hook`/`Logger`) por uma versão maior.
- Ids de seções dos manifestos e suas props públicas são contrato: renomear um id exige alias por
  uma versão maior; a lista completa fica em `docs/extending.md` e um teste compara a lista do PHP
  (`View_Registry`) com as seções que cada view Vue implementa.
- Nenhum filtro existente é removido: `Status_Tone`, `Payment_Methods/Method`, `Orders/Tracker`
  continuam e são aplicados depois dos registros.
- Segurança: todo nó passa pelo `Sanitizer`; contexto das regiões só entrega objetos já verificados
  como do cliente (o pedido em `order.*` já passou por `Orders_Service::owned`); ações `request` só
  para o próprio site; sem `v-html` fora do nó `html` sanitizado.

---

## 3. Fases

### EX1 — Fundação: componentes descritos na API
`Ui\Node`, `Ui\Ui`, `Ui\Action`, `Ui\Catalog`, `Ui\Sanitizer`; `AgNodeRenderer` + `nodeRegistry`;
ações `link`, `navigate`, `request`, `modal`, `copy`; ícones dos nós pelo `Icon_Resolver`.
**Aceite:** uma árvore com card, métrica, botão com `request` + `confirm` renderiza igual a um
componente escrito à mão; o `Sanitizer` descarta componente/prop desconhecidos e HTML fora do nó
`html` (testes PHP e Vitest); orçamento do bundle mantido.
**Status (30/11/2026): implementada.** `admin/src/Ui/` e `app/src/shared/nodes/`; catálogo com 22
componentes (sem tabela, gráficos, carrossel, abas, acordeão e formulário, que entram sob demanda — o
`form` na EX3); `AgNodeRenderer` em chunk carregado sob demanda e exposto como `ui.AgNodeRenderer`, mais
`registerNodeComponent()`; `client.requestUrl()` para rotas de outros namespaces do mesmo site.
Testes: `tests/ui-test.php` (34 verificações), `AgNodeRenderer.test.ts` (11) e `client.test.ts` (3).
Documentado em `docs/extending.md` ("Building panel UI from PHP") e no AGENTS.md. Nenhuma tela usa
nós ainda: isso começa na EX2.

### EX2 — Manifestos e regiões nas views
`Ui\View_Registry`, `Ui\View_Manifest` (`hide`, `move`, `set_props`, `insert`, `wrap`, `replace`,
`columns`), filtro `Account_Genius/Ui/View/{view}`, `AgViewSections` e `registerSectionComponent`;
refatoração das views em seções nomeadas, uma por vez, sem mudar o visual: pedido → conta → dashboard
→ pedidos (lista e colunas) → métodos de pagamento → assinatura → login/cadastro → shell. Filtro
`Account_Genius/Ui/Region/{region}`, `ui.view`/`ui.regions` nas respostas REST e no boot payload,
esquemas atualizados, `Preview_Data` com exemplos, todas as regiões da tabela 2.3.
**Aceite:** sem nenhum filtro, cada view refatorada fica idêntica à atual (e2e e capturas nas
larguras de referência); um plugin de teste só em PHP esconde os downloads do pedido, move o
rastreio para cima dos itens, renomeia o card "Itens", adiciona uma coluna à tabela de pedidos, um
card na conta e um botão no cabeçalho do pedido — e tudo aparece também na prévia do editor de
aparência.
**Status (30/11/2026): implementada.** `Ui\Views` + `Ui\View_Manifest` no PHP; no Vue,
`components/ViewSections.vue` (um slot por seção nativa + slot `layout` com as áreas) e `ItemNodes`
(nós por item de lista). Todas as views da tabela 2.3 refatoradas. Diferenças em relação ao plano: as
regiões viraram inserções no próprio manifesto (um só canal, `ui` da resposta ou `boot.ui.views`, em
vez de um `ui.regions` separado); login e shell aceitam só nós (o login ganha seções nativas na EX4,
com os provedores); no editor de aparência, a ordem dos widgets do dashboard segue o layout em edição e
as adições dos plugins vêm depois. `Component_Defaults` vale para os nós (não para os componentes
nativos das views, cujo visual é do editor de aparência). Testes: `tests/views-test.php` (inclui a
comparação com `views/sections.json`), `ViewSections.test.ts`.

### EX3 — Telas, widgets, formulários e ilhas
`Screen_Registry` + `ScreenView` + `GET /customer/screens/{id}`; `Widget_Registry` integrado ao
layout; nó `form` com erros 422; `account_genius_render_ui()` no `ServerView`; `Section_Types`.
**Aceite:** o add-on de exemplo `examples/account-genius-loyalty` é reescrito **só em PHP** (tela,
widget, formulário de resgate) com o mesmo resultado visual da versão JS.
**Status (30/11/2026): implementada.** `Ui\Screens`, `Ui\Widgets`, `Ui\Section_Types`, `Ui\Html`,
rota `GET /customer/screens/{id}`, nó `form` (`AgNodeForm`), `account_genius_render_ui()` e ilhas no
`ServerView`. O exemplo de fidelidade agora é só PHP: tela com resgate, widget, selo nos pedidos,
coluna na tabela e card no pedido. Diferenças: o card de pontos usa `metric` (o componente com cor
própria da versão JS exigia CSS do add-on); as ilhas ficam dentro de `.ag-raw` (conteúdo de terceiros),
então o reset do painel não se aplica a elas — os componentes usam utilitários `!important` e ficam
corretos, mas o tema pode influenciar detalhes. Testes: `tests/screens-test.php`, `AgNodeForm.test.ts`.
Não verificado no navegador: o exemplo não foi instalado no site de desenvolvimento.

### EX4 — Provedores de login
`Provider_Registry`; Google e WhatsApp migrados; cartão genérico de contas conectadas; ordenação no
Features; adaptadores escolhidos na decisão 5.2; `Login_Challenge`.
**Aceite:** e2e de Google e WhatsApp sem mudança; um provedor de exemplo `redirect` aparece no login,
no cadastro e em "Contas conectadas" sem tocar no core.
**Status (30/11/2026): implementada.** `Auth\Providers` com Google (rota `start`) e WhatsApp
(`type: component`) registrados como provedores; botões ordenados no login (`ProviderButton`; o Google
mantém o `GoogleButton`); cartão "Contas conectadas" (`ConnectedAccountsCard`, seção `connections` da
conta, `DELETE /customer/connections/{id}`); `Account_Genius/Auth/Login_Challenge` dentro do
`authenticate` (prioridade 99). Diferenças: o Google continua com o próprio cartão de conta
(`GoogleAccountCard`, que mostra foto e data do vínculo), e a ordenação dos provedores é por código
(`order`), não por uma tela no Features. **Adaptadores de plugins de terceiros (Nextend, Super
Socializer, WooCommerce Social Login, miniOrange) não foram escritos**: nenhum deles está instalado no
site de desenvolvimento, e a regra 7 do AGENTS.md proíbe escrever contra APIs não conferidas — o
registro está pronto para eles (decisão 5.2). Testes: `tests/providers-test.php`,
`ProviderButton.test.ts`; e2e do login e do Google passaram.

### EX5 — Status de pedido
`Status_Registry`, grupos no boot payload, tracker com etapas de status personalizados, tela de
mapeamento no admin, `Action_Meta` com ações `request`.
**Aceite:** com um status "wc-shipped" registrado por outro plugin, a aba "Em andamento" o conta, o
tracker mostra a etapa "Enviado" e o lojista muda grupo e tom sem código.
**Status (30/11/2026): implementada.** O registro é `Customer\Order_Statuses` (serviço
`customer.statuses`). A tela do admin é o módulo **Order statuses** no Features (ligado por padrão;
um grupo de campos por status: aba, cor, ícone e, para status de plugins, "etapa do progresso",
posição, nome e "encerra o progresso") — sem Vue novo, pelo `SchemaForm`. Os badges de status
ganharam o ícone escolhido. A data de cada etapa é o momento em que o pedido entrou no status
(guardado na hora da mudança: pedidos antigos ficam sem data). Ações do pedido via API vêm por
`Account_Genius/Orders/Actions` (ação nova) e `Action_Meta` (ícone, variante, confirmação, request).
Testes: `tests/order-statuses-test.php` (inclui o critério de aceite com "wc-shipped"). O site de
desenvolvimento já tem um status de plugin, "Pedido enviado" (`shipped-order`), que agora aparece em
"Em andamento" e no Features. O diálogo de configuração do Features não foi verificado no navegador.

### EX6 — Métodos de pagamento
`Method_Type_Registry`, bandeiras em tokens (fim do hexadecimal), modos de adicionar, ações por
método; Subscriptions migrado para o registro; conferência real com Stripe/Mercado Pago/Pagar.me
(pendência do spike 03).
**Aceite:** um token de tipo próprio (ex.: Pix automático) aparece com rótulo e marca corretos; as
cores das bandeiras são editáveis no editor visual.
**Status (30/11/2026): implementada.** `Payments\Method_Types` (tipos de token, bandeiras, formas de
adicionar), `AgPaymentMethodCard` sem hexadecimal (as cores viraram o componente "Payment cards" do editor
de aparência), menu "Adicionar" por gateway e `registerPaymentAddComponent()`. As ações por método usam a
região `payment_methods.method.actions` da EX2. Diferenças: o módulo Subscriptions continua no filtro
`Account_Genius/Payment_Methods/Method` (são dados, não apresentação: migrar não traria ganho); a
conferência com Stripe, Mercado Pago e Pagar.me (pendência do spike 03) segue pendente — nenhum desses
gateways está instalado no site de desenvolvimento. **Atenção:** o branch `feature/card-vault` (outra
sessão) traz `shared/cards/brands.ts` e `AgCreditCard`; ao integrar, as bandeiras dele e as de
`Method_Types::brands()` devem ser unificadas. Testes: `tests/payment-types-test.php`.

### EX7 — Documentação, exemplos e tipos
`docs/extending.md` (seção "Building UI from PHP", referência do catálogo de nós e de cada registro),
`docs/api/customer.md` (`ui`), exemplos em `examples/` (loyalty em PHP, provedor de login, status
personalizado), `account-genius.d.ts`, traduções em `languages/manual/`, AGENTS.md atualizado.
**Aceite:** um desenvolvedor externo segue o `extending.md` e cria uma tela com widget e formulário
sem ler o código do core.
**Status (30/11/2026): implementada.** `docs/extending.md` ganhou as seções "Building panel UI from
PHP", "Changing the panel views from PHP", "Screens, widgets and forms from PHP" e "Sign-in
providers", além das linhas de cada hook novo; `docs/api/customer.md` documenta `ui`, telas,
conexões, `add_options` e o desafio de login. Exemplos só em PHP: `account-genius-loyalty`
(reescrito), `account-genius-shipping-status` e `account-genius-social-login`; tipos em
`examples/types/account-genius.d.ts` (escrito à mão e conferido com `tsc`, não gerado no build). As 19
frases novas estão em `languages/manual/` (pt_BR e es_ES); os `.po`/`.mo`/JSON compilados são
regenerados pelo `npm run build` (não recompilei agora porque outra sessão tem alterações pendentes
nesses arquivos). Ficou de fora o `registerSettingsSection()` do admin (decisão 5).

### Resumo da execução

Todas as fases (EX1–EX7) foram implementadas e commitadas, cada uma no seu commit. Pontos que dependem
de decisão ou de ambiente: adaptadores prontos para plugins de login social (5.2), validação com
gateways reais (5.4), telas de configuração próprias para add-ons no admin (5.5) e manifesto editável
pelo lojista (5.6). Verificação: testes PHP (suíte completa), Vitest, typecheck, build e e2e do login;
o e2e de acessibilidade já falhava antes por contraste da cor de link (`#008aff`).

Ordem sugerida: EX1 → EX2 → (EX3 ∥ EX5) → EX4 → EX6 → EX7. EX5 tem o maior retorno imediato para
lojas brasileiras (status de envio) e só depende de EX1 para as ações `request`.

---

## 4. Riscos

| Risco | Mitigação |
|-------|-----------|
| A árvore de nós vira um "segundo HTML" e escapa dos tokens | Catálogo fechado e tipado; sem `style`/`class` livres nos nós; `html` só em `.ag-raw`. |
| Refatorar as views em seções muda o visual ou quebra interações | Uma view por vez, sem filtro o resultado é idêntico (e2e, Vitest, capturas nas larguras de referência); a lógica de cada seção continua no Vue, só a montagem passa pelo manifesto. |
| Plugins modificam a mesma seção e brigam entre si | Ordem pela prioridade do filtro, como em qualquer hook; `View_Built` e um log em `WP_DEBUG` mostram quem alterou o quê. |
| Boot payload cresce demais | Regiões de tela vão na resposta da própria tela; limite de nós; widgets com dados carregados junto do dashboard. |
| XSS por conteúdo de terceiros | `Sanitizer` no servidor + Vue escapando texto; testes de injeção no harness PHP. |
| Migração de Google/WhatsApp quebra o login | Feita atrás dos e2e existentes; mesmos `data-ag-action`. |
| Adaptadores de plugins de terceiros quebram com atualizações deles | Cada adaptador isolado, com `is_ready()` e detecção por classe/versão; falha = provedor escondido, nunca erro fatal. |
| Prévia do editor sem dados dos add-ons | `Account_Genius/Preview/Data` documentado como parte obrigatória de cada registro. |

## 5. Decisões a confirmar

1. ~~**Escopo do catálogo de nós**~~ — adotado na EX1: subconjunto de 22 componentes, crescendo sob
   demanda (ver o status da EX1). Confirmar se tabela e gráficos devem entrar antes da EX2.
2. **Adaptadores de login social:** quais plugins suportar de fábrica (Nextend, Super Socializer,
   WooCommerce Social Login, miniOrange) e se algum provedor nativo novo entra (Facebook, Apple),
   como o Google entrou.
3. ~~**Status de pedido**~~ — a tela ficou no Features (módulo "Order statuses"). Falta escolher quais
   plugins de status/envio validar (ex.: Melhor Envio, Custom Order Status for WooCommerce).
4. **Métodos de pagamento:** quais gateways validar na EX6 (Stripe, Mercado Pago, Pagar.me, Asaas,
   Banco Inter, PayPal)?
5. **Admin:** incluir `registerSettingsSection()` (telas de configuração próprias para add-ons) nesta
   etapa ou deixar para depois?
6. **Manifesto editável pelo lojista:** permitir esconder e reordenar seções das views pelo admin
   (2.2, "futuro possível") ou manter isso só para desenvolvedores, via filtros?

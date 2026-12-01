# Account Genius 3 — Plano de boas práticas da web moderna (ondas MW1–MW3)

Objetivo: alinhar o front-end do plugin (painel do cliente, admin, menu do site e checkout do cofre)
às recomendações do [Modern Web Guidance](https://github.com/GoogleChrome/modern-web-guidance) do
Google Chrome: formulários, acessibilidade, overlays nativos, movimento, tema escuro, segurança e
performance.

Documento para o dono do produto. O código, os hooks e a documentação técnica seguem em inglês
(AGENTS.md, regra 8); cada item vira convenção no `AGENTS.md` quando é implementado.

Cada item cita o guia de origem pelo id. Para ler o guia:

```
npx modern-web-guidance@latest retrieve "<id>"
```

Política de navegadores usada: recursos **Baseline amplamente disponíveis** entram sem fallback. Os
demais seguem o fallback que o próprio guia manda, salvo decisão contrária registrada aqui.

---

## 1. Situação

| Onda | Escopo | Estado |
|------|--------|--------|
| MW1 | Correções rápidas e de baixo risco | **Feita** (commit `57c5216`) |
| MW2 | Mudanças de comportamento e de regras do AGENTS.md | A fazer |
| MW3 | Arquitetura: overlays nativos, passkeys, gestos | A fazer |

### 1.1 O que a MW1 entregou

- **Campos e autofill:**
  - `name` estável nos campos, e-mail como `username` quando a loja gera o usuário;
  - endereço com `billing …` / `shipping …`.
- **Erros de validação:**
  - erros deixaram de ser live regions; o envio com erro leva o foco ao primeiro campo inválido (`focusFirstInvalid`);
  - Enter seguro para teclados de composição (`isCommitEnter`).
- **Segurança:** `frame-ancestors 'self'` + `X-Frame-Options: SAMEORIGIN` nas páginas do painel.
- **Performance:** `priority: 'low'` nos pedidos de fundo e `fetchpriority="low"` nos slides escondidos.
- **Tema escuro:** `<meta name="color-scheme">` no Canvas, aplicado antes da primeira pintura.
- **Acessibilidade:**
  - anel de progresso, tabela rolável focável, breadcrumb, botão de copiar;
  - abas com nome; botão de fechar nas notificações;
  - toasts que não somem com foco; títulos `h1` nos diálogos.

### 1.2 Pendências que ficaram da MW1 (de propósito)

| Item | Por que ficou | O que falta |
|------|---------------|-------------|
| Senha do cofre com `autocomplete="off"` (`VaultUnlockDialog`, `VaultPasswordDialog`) | Com `current-password`, o gerenciador de senhas pode preencher a **senha da conta** no desbloqueio, e cada erro conta para o bloqueio do cofre (15 min após 5 erros). | Testar com Chrome, Safari e 1Password um campo `username` oculto com valor próprio do cofre, para que o gerenciador guarde a senha do cofre como credencial separada. Só então trocar para `current-password`. (`forms`) |
| `content-visibility` nos grupos de downloads | A contenção de pintura recorta o conteúdo do card, e cortaria os menus de ações (`AgDropdown` em `ItemNodes`) abertos dentro dele. | Reavaliar quando os popovers forem para o top layer (MW3-1): aí deixam de ser recortados. (`defer-rendering-heavy-content`) |
| Página atual do breadcrumb como texto | O guia pede link com `aria-current="page"`. | Trocar o `<span>` por link para a própria página em `AgBreadcrumb.vue`. (`breadcrumbs`) |
| Guia `client-side-encryption` não consultado | O Modern Web Guidance bloqueia o guia por cobrir recurso volátil. | Rodar `npx modern-web-guidance@latest set-allow-volatile-features` e revisar `shared/cards/vault-crypto.ts` contra ele. |

---

## 2. Onda MW2 — comportamento e regras

Itens de esforço médio. Vários mudam uma regra escrita do `AGENTS.md` ou o visual: cada um pede o
aceite do dono do produto antes (marcado com **Decisão**).

### MW2-1. Reduced motion por componente

- **Hoje:** `styles/tailwind.css:152-158` zera **todas** as animações e transições para `1ms` quando o
  sistema pede menos movimento. Isso também corta transições de cor e deixa o spinner girando na
  velocidade normal. `AgCarousel.vue:28` e `AppTabBar.vue:45` chamam `behavior: 'smooth'` direto, o
  que ignora a preferência.
- **Proposta:**
  - movimento só dentro de `@media (prefers-reduced-motion: no-preference)`;
  - transições de cor continuam ativas;
  - spinner mais lento (~6s por volta) em vez de parado;
  - os dois `scrollTo`/`scrollBy` escolhem `'auto'` quando `matchMedia('(prefers-reduced-motion: reduce)')` bate.
- **Guias:** `motion`, `spinner`, `carousel`.
- **Decisão:** reescrever a regra da §4.1 do AGENTS.md ("turns animations and transitions off").

### MW2-2. Modo de cores forçadas (forced-colors)

- **Hoje:** não há nenhum tratamento. No Windows com alto contraste:
  - a barra de `AgProgress` some (preenchimento por `background`);
  - o item ativo de `AgSegmented` e das abas em pílula some (marcado só por fundo e sombra).
- **Proposta:** um bloco `@media (forced-colors: active)` escopado a `#ag-customer` / `#ag-admin`, com
  borda ou outline em cores do sistema (`Highlight`, `CanvasText`) para:
  - estado ativo;
  - barras de progresso;
  - foco.
- **Guias:** `color`, `tabs`.

### MW2-3. Foco e título na troca de rota

- **Hoje:** ao navegar dentro do painel, o foco fica onde estava e o `document.title` nunca muda.
- **Proposta:** num `router.afterEach`, depois de `transition.finished` quando houver View Transition:
  - focar o `h1` do `AgPageHeader` (com `tabindex="-1"`);
  - atualizar `document.title` para `"<título da tela> – <loja>"`.
- **Guias:** `same-document-transitions`, `accessibility`.

### MW2-4. Tamanhos de texto e controles

- **Hoje:**
  - controles com `ag:text-sm` (14px), o que dá zoom automático no iOS ao focar;
  - botões com altura fixa (`button.ts:28-30`, `h-8/h-10/h-12`);
  - base de texto em `15px` (`Token_Schema.php:120`, `customer.css:13`);
  - rótulos da barra inferior em `text-[10px]`.
- **Proposta:**
  - fonte dos controles `max(1rem, 1em)` via token;
  - `min-h-*` no lugar de `h-*`, mantendo os 44px de toque;
  - base `0.9375rem`;
  - rótulos em `rem`.
- **Guias:** `forms`, `typography`, `respect-os-text-scale`.
- **Decisão:** muda o visual dos campos e do texto base.

### MW2-5. Modelo do botão de tema

- **Hoje:** o padrão é o tema escolhido pelo lojista (`color_scheme`, normalmente `light`). O botão cicla
  três estados numa barra apertada e grava `auto` em vez de apagar a escolha.
- **Proposta:**
  - padrão "seguir o sistema";
  - botão de dois estados na barra (sistema ↔ oposto do que está na tela), que apaga a escolha quando ela coincide com o sistema;
  - os três estados ficam no `MoreSheet` e nas configurações.
- **Guias:** `dark-mode-toggle`, `dark-mode`.
- **Decisão:** produto. Hoje o lojista escolhe o padrão, e o AGENTS.md §6 descreve o botão atual.
- **Opcional:** gerar o tema escuro com `light-dark()` no `Css_Compiler`, o que eliminaria o bloco
  duplicado, mas exige manter `compileCss()` idêntico.

### MW2-6. Validação nativa com `:user-invalid`

- **Hoje:** só erros do servidor marcam o campo (`ag:aria-invalid:`). `aria-invalid` fica ausente até haver erro.
- **Proposta:**
  - variante `ag:user-invalid:` para a borda;
  - mensagem nativa (`validationMessage`) no evento `invalid`;
  - `aria-invalid="false"` até `:user-invalid` valer;
  - regras nativas (`required`, `minlength`, `pattern`) no lugar das checagens só em JS (ex.: mínimo de 8 caracteres do cofre).
- **Guias:** `required-field-feedback`, `validate-input-after-interaction`, `forms`.

### MW2-7. Botões de envio sempre habilitados

- **Hoje:** `WhatsappCodeForm.vue:81` e `WhatsappLogin.vue:63` desabilitam o envio enquanto o campo está vazio.
- **Proposta:** manter habilitado e mostrar o erro ao enviar (`required` já existe).
- **Guia:** `forms`.

### MW2-8. Teclado do AgDropdown

- **Hoje:** foca o primeiro item em qualquer abertura, não fecha quando o foco sai e não abre com seta no gatilho.
- **Proposta:** copiar a lógica de `site-menu/menu.ts`:
  - abertura por ponteiro deixa o foco no botão;
  - abertura por teclado entra no menu;
  - fecha no `focusout`;
  - setas no gatilho.
- **Guia:** `menu`.

### MW2-9. AgTabs

- **Proposta:**
  - prop `activation: 'manual'`: em `OrdersView`, hoje cada seta dispara `router.push` e um fetch;
  - dica de rolagem (máscara com scroll-driven animation; fallback com IntersectionObserver), porque a barra de rolagem é escondida;
  - `scrollIntoView({ container: 'nearest' })` na aba ativa.
- **Guias:** `tabs`, `scrollability-affordance-hints`.

### MW2-10. AgCarousel

- **Hoje:** rola 0,85 × a largura e perde o foco quando o botão da ponta é desabilitado. Os botões vêm
  depois da trilha, e falta o anúncio "N de M".
- **Proposta:**
  - rolar até o próximo slide pelo snap;
  - mover o foco para o outro botão quando um desabilita;
  - botões antes da trilha no DOM;
  - rótulos "N de M";
  - `overscroll-behavior-x: contain`.
- **Guia:** `carousel`. O guia pede para **não** usar `::scroll-button()` / `::scroll-marker` por enquanto.

### MW2-11. AgProgress e AgSpinner

- **Proposta:**
  - migrar `AgProgress` para `<progress>` (o anel com o fallback por `mask-image` do guia);
  - `AgSpinner` sem `role="status"`: estados de carregamento são comunicados por `aria-busy` na região
    ou por um `<progress>` indeterminado.
- **Guias:** `progress`, `progress-ring`, `spinner`, `accessibility`.

### MW2-12. Acordeão do FAQ

- **Proposta:**
  - `hidden="until-found"` com `beforematch` no conteúdo, para o "Localizar na página" encontrar as respostas (no Safari vira `hidden`);
  - prop `headingLevel`;
  - seta junto do texto da pergunta.
- **Guias:** `accordion`, `search-hidden-content`.
- O acordeão próprio continua correto para FAQ (cada item tem título), por isso não vale trocar por `<details name>`.

### MW2-13. Imagem da tela de entrada e preload dos scripts

- **Imagem lateral do login** (`GuestLayout.vue:61`, `auth_image`):
  - `fetchpriority="high"`, `srcset`/`sizes` vindos de `wp_get_attachment_image_srcset`;
  - no Canvas, `<link rel="preload" as="image" media="(min-width:1024px)" imagesrcset …>`, para o celular não baixá-la à toa.
- **Scripts:** `Vite_Manifest.php` imprime `<link rel="modulepreload">` dos `imports` do entry (e do
  chunk da rota inicial), quebrando a cadeia HTML → entry → chunks → view → dados.
- **Guias:** `performance`, `optimize-image-priority`.

### MW2-14. Cancelamento e prazo das requisições

- **Proposta:**
  - `useResource()` e `OrdersView` abortam a requisição anterior quando uma nova começa (uma resposta velha de busca ou troca de aba não sobrescreve a atual);
  - prazo com `AbortSignal.any([controller.signal, AbortSignal.timeout(ms)])`;
  - o cliente de API já aceita `signal` desde a MW1.
- **Guia:** `js`.

### MW2-15. Itens pequenos

- **Busca:**
  - envolver a paleta de busca e o filtro de downloads em `<search>` (confirmar que o compilador do Vue reconhece a tag);
  - input `type="search"` na paleta.
- **Endereço:** `AgSelect` de país/estado sem autocomplete. Proposta: um input visualmente oculto com
  `autocomplete="country"` / `address-level1` sincronizado (o `AgSelect` continua sendo a lista
  própria, decisão do produto). Guia: `autofill-address-form`.
- **Cartão:**
  - validade com dica de formato visível (não só placeholder) em `AgCardForm`;
  - nome do titular aceitando `-`, `'` e `.` (`brands.ts:217`).
  - Guia: `autofill-payment-form`.
- **Checkbox e radio:** área de toque de 44px e `AgRadioGroup` lendo o contexto do `AgFormField`. Guia: `checkbox`.
- **Títulos:** `ag:text-balance` em títulos e `ag:text-pretty` em parágrafos longos. Guia: `typography`.
- **Clone:** `structuredClone` em `admin/stores/appearance.ts:79` (a entrada é crua). Em `:215` fica o
  JSON, porque a entrada é Proxy do Pinia e vira JSON de qualquer forma. Guia: `js`.

---

## 3. Onda MW3 — arquitetura

### MW3-1. Overlays nativos (`<dialog>` e `popover`)

- **O que muda:**
  - `AgModal`, `AgDrawer`, `AgCommandPalette` e a folha do `AgPopover` passam a `<dialog>` aberto com `showModal()`;
  - `AgPopover` e `AgDropdown` passam a `popover="auto"` com anchor positioning, já usado no menu do site.
- **O elemento continua dentro de `[data-ag-portal]`:** o top layer não move o DOM, então o reset e os
  tokens seguem valendo.
- **O que sai:**
  - `useFocusTrap` (Tab, Esc, devolução de foco);
  - a trava `document.documentElement.style.overflow = 'hidden'` (`useFocusTrap.ts:35`), que o guia proíbe;
  - `role="dialog"`/`aria-modal`;
  - as divs de fundo e a escala de z-index 99990/99999.
- **O que entra de graça:** o gesto de voltar no celular e o Esc nativo.
- **Bloqueio a resolver primeiro:** dentro de um modal nativo, tudo que estiver fora do `<dialog>` fica
  inerte e por baixo. Hoje `AgSelect` (lista em z 100010), `AgTooltip` e os toasts são teleportados
  para fora do diálogo. Caminhos:
  - um alvo de portal dentro de cada diálogo aberto; ou
  - esses componentes também virando `[popover]` cujo DOM fica dentro do diálogo.

  O guia também manda não mostrar toasts atrás de um modal aberto.
- **Cuidados que os guias exigem:**
  - nunca pôr `display` incondicional no `<dialog>`/`[popover]`: com os utilitários `!important`,
    `ag:flex` venceria o `display:none` fechado; usar `ag:open:flex`;
  - chamar `close()` antes de o `v-if` desmontar, para a devolução de foco nativa funcionar;
  - clique fora: `closedby="any"` (Safari sem suporte → manter o script de fallback do guia); diálogos persistentes com `closedby="none"` e proteção no `cancel`;
  - Esc de componentes aninhados (tooltip, select) precisa tratar o pedido de fechamento nativo, não só `stopPropagation`;
  - saída animada com `overlay` + `allow-discrete` (Chrome/Edge) e fallback `data-closing` + `getAnimations()` para os demais; entrada com `@starting-style`;
  - rolagem: `overscroll-behavior: contain` no diálogo e no `::backdrop` (melhoria progressiva);
  - flip do popover com `position-try-fallbacks` dentro de `@supports`; sem suporte, reaproveitar o `place()` de `site-menu/menu.ts`.
- **Guias:** `dialog`, `light-dismiss-a-dialog`, `platform-controls-dismiss-dialog`,
  `prevent-page-scroll-under-modal-dialog`, `animate-to-from-top-layer`, `viewport-aware-dropdowns`,
  `persistent-toast-notifications`, `menu`.
- **Decisão:** substitui as regras "Teleport para `[data-ag-portal]`" e a escala de z-index do AGENTS.md §4.
- **Esforço:** grande. Começar por `AgPopover` (sem dependências) e só depois o `AgModal`.
- **Destrava:** `content-visibility` nos downloads (pendência da MW1) e os toasts em `popover="manual"`.

### MW3-2. Arrastar para fechar as folhas

- **Hoje:** a alça de arrastar aparece em `AgModal`, `AgDrawer` e na folha do `AgPopover`, mas não faz nada.
- **Proposta:** arrastar para fechar com scroll-snap + IntersectionObserver, como no guia (ambos amplamente disponíveis).
- **Guias:** `navigation-drawer`, `swipe-to-remove`.
- **Decisão:** o guia pede `svh` na altura da folha (`AgDrawer.vue:38` usa `92dvh`), contra a regra
  "`dvh` em vez de `vh`" do AGENTS.md. Definir qual vale para folhas.

### MW3-3. Passkeys

- **Proposta:** novo provedor de entrada `type` em `Auth\Providers`, como o WhatsApp:
  - registro depois de um login com senha (criação condicional);
  - entrada com passkey;
  - gerenciamento junto de `ConnectedAccountsCard`;
  - reautenticação antes de ações sensíveis (trocar senha, redefinir o cofre).
- **Requisitos:**
  - HTTPS (o cofre já exige);
  - `rpId` vindo do servidor;
  - biblioteca PHP `web-auth/webauthn-framework` (indicada pelo guia).
- **Guias:**
  - antes de começar: `passkeys`, `passkey-registration`, `passkey-authentication`, `passkey-conditional-create`, `passkey-management`, `passkey-reauthentication`;
  - para o WhatsApp: `sms-otp-form` diz que passkeys são a opção resistente a phishing.
- **Decisão:** produto (novo módulo, opcional, desligado por padrão como os outros provedores).

### MW3-4. Switch nativo

- **Proposta:** `AgSwitch` como `<input type="checkbox" switch>`, com `role="switch"` de fallback (hoje
  só o Safari suporta o atributo). Ganho: participa do formulário sem código extra.
- **Guia:** `switch`.
- **Opcional:** só faz sentido junto de uma revisão dos controles de formulário.

---

## 4. Ordem sugerida

1. **MW2-3, MW2-7, MW2-14 e MW2-15:** sem decisão de produto, baixo risco.
2. **MW2-2 e MW2-8 a MW2-13:** componentes isolados.
3. **MW2-1, MW2-4 e MW2-5:** pedem as decisões marcadas (regras do AGENTS.md e visual).
4. **MW2-6:** junto com a revisão de formulários.
5. **MW3-1:** começar pelo `AgPopover`; depois MW3-2. MW3-3 e MW3-4 são independentes.

Cada item fecha com: typecheck, `npm run test:app`, `npm run test`, `npm run test:e2e` (inclui o
axe) e a convenção registrada no `AGENTS.md`.

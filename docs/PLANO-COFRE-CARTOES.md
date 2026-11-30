# Account Genius 3 — Plano do cofre de cartões (fases CV1–CV7)

Objetivo: o cliente **salva cartões no painel** para que o checkout os **preencha automaticamente**.
Os dados ficam criptografados e só aparecem depois que o cliente digita a **senha do cofre**. O
cadastro usa um **cartão 3D** que gira entre frente e verso, portado do storefront headless da Camila
Maehler (`src/components/ui/credit-card.tsx` e `src/components/checkout/CardPreview.tsx`).

Documento para o dono do produto. O código, os hooks e a documentação técnica seguem em inglês
(AGENTS.md, regra 8); este plano vira seções de `AGENTS.md`, `docs/api/customer.md` e
`docs/extending.md` à medida que as fases fecham.

---

## 1. Decisões tomadas

| Tema | Decisão |
|------|---------|
| Senha | **Senha própria do cofre**, separada da senha da conta: funciona para quem entra com Google ou WhatsApp (sem senha), e redefinir a senha da conta não destrói o cofre. Mínimo de 8 caracteres. Esqueceu: o cofre é restaurado (reautenticação) e os cartões são apagados. |
| Criptografia | **No navegador, com pepper no servidor**. O servidor guarda só texto cifrado e não consegue abri-lo sozinho; parte da chave fica no servidor e só é liberada depois de conferir a senha, com limite de tentativas. |
| CVV | **Nunca é salvo** (proibido pelo PCI DSS, mesmo criptografado). O cliente sempre digita o CVV no checkout; o cadastro não tem campo de CVV. |
| Primeira entrega | Preenchimento no **checkout clássico** (shortcode) e no **checkout em blocos**. |
| Adaptadores | **Genérico** (por `autocomplete="cc-*"`) e **Cielo** (ver 6: o plugin da Cielo não tem campos no checkout do WooCommerce). |
| Headless | Fica para depois (fase CV7). A lógica de bandeiras e criptografia já nasce sem dependência de framework para ser reaproveitada. |

### 1.1 Por que não criptografar só no servidor

Com a chave no `wp-config.php` e a senha servindo só de "porta", um vazamento do banco junto com o
`wp-config.php` expõe todos os cartões de todos os clientes, e a loja entra no escopo PCI completo
(guarda e consegue ler PAN). No desenho escolhido, o banco sozinho não permite testar senhas offline
(falta o pepper) e o servidor sozinho não abre nada (falta a senha).

### 1.2 O cofre não substitui os tokens do gateway

Os `WC_Payment_Tokens` (seção atual de "Métodos de pagamento") continuam sendo a forma recomendada de
pagar sem digitar nada: o gateway guarda o cartão e a loja só tem um token. O cofre serve para
**preencher os campos** dos gateways que não oferecem tokenização ou quando o cliente quer escolher o
cartão a cada compra. As duas listas aparecem separadas no painel.

### 1.3 Aviso ao lojista

O módulo é **opcional e vem desligado**. Ativá-lo exige marcar um aceite que explica, em linguagem
simples: o que é guardado (número, titular e validade, cifrados; nunca o CVV), que a loja continua
responsável pela segurança do site (um script malicioso no checkout lê o que estiver nos campos, como
leria um cartão digitado), que gateways com campos em iframe não são preenchidos e que a loja deve
consultar seu adquirente sobre PCI DSS. Sem HTTPS o módulo não ativa.

---

## 2. Criptografia (envelope)

```
senha do cofre ──PBKDF2 (salt, 600 mil)──► k_pw ──HKDF "auth"──► auth_hash ──► servidor confere
                                             │
                                             └──┐
server_share (32 bytes, liberado após conferir) ─┴─HKDF "kek"──► KEK ──AES-GCM──► embrulha a DEK
                                                                                    │
DEK (AES-256-GCM aleatória) ─────────────── cifra cada cartão {number, holder, exp} ┘
```

| Peça | Onde fica | Detalhe |
|------|-----------|---------|
| `salt`, `iterations` | user meta, em claro | PBKDF2-SHA256, 600 mil iterações (WebCrypto nativo, sem biblioteca). |
| `auth_hash` | só trafega | `HKDF(k_pw, "auth")`. O servidor guarda `HMAC-SHA256(ACCOUNT_GENIUS_VAULT_KEY, auth_hash)` e compara com `hash_equals()`. |
| `server_share` | user meta, cifrado | 32 bytes aleatórios por cliente, cifrados com `sodium_crypto_secretbox` sob a chave do cofre. Só sai do servidor depois de um desbloqueio correto. |
| KEK | só na memória | `HKDF(k_pw ‖ server_share, "kek")`. |
| DEK | user meta, embrulhada | AES-256-GCM aleatória (`wrapped_dek`). Trocar a senha do cofre só reembrulha a DEK; os cartões não mudam. |
| Cartão | user meta, cifrado | AES-GCM de `{number, holder, exp_month, exp_year}`, IV aleatório, AAD `ag-card:{user_id}:{uuid}` (impede trocar cartões entre contas ou posições). |
| Metadados | user meta, em claro | `id` (uuid), `brand`, `last4`, `exp_month`, `exp_year`, `nickname`, `created`, `last_used`. Bastam para listar sem desbloquear. |

**Chave do cofre no servidor**: constante `ACCOUNT_GENIUS_VAULT_KEY` no `wp-config.php` (32 bytes em
base64). O plugin gera a chave na option `account_genius_vault_key` e, quando um administrador abre o
wp-admin com o módulo ligado, grava essa mesma chave no `wp-config.php` se o arquivo e a pasta tiverem
permissão de escrita (`Config_Writer`): acima do comentário "That's all, stop editing!" (ou da linha do
`wp-settings.php`), por um arquivo temporário renomeado por cima, sem nunca duplicar a linha. Não grava
em multisite (cada site tem a própria chave), com `DISALLOW_FILE_MODS` ou com o filtro
`Account_Genius/Card_Vault/Write_Config` desligado. Se falhar, tenta de novo no dia seguinte e o diálogo
"Configurar" mostra a linha pronta para copiar. Quando a constante carrega a mesma chave, a option é
apagada. Uma constante curta (menos de 32 caracteres) é ignorada e o aviso explica.

**Sessão de desbloqueio**: a DEK vira um `CryptoKey` **não exportável** guardado só na memória (store
Pinia), nunca em `localStorage`/`sessionStorage`. O cofre trava sozinho depois de N minutos
(configurável), ao sair da conta, ao fechar a aba e ao mudar de conta.

**Restaurar o cofre** (senha esquecida): exige reautenticação (senha da conta; para contas sem senha,
código por e-mail ou WhatsApp quando o módulo estiver ativo), apaga cartões, DEK e verificador.

---

## 3. Backend (PHP)

### 3.1 Módulo `card_vault`

```
admin/src/Modules/Card_Vault/
  Card_Vault_Module.php     configurações, rotas, assets do checkout, privacidade
  Card_Vault_Service.php    estado, setup, unlock, cartões, troca de senha, restauração
  Vault_Crypto.php          verificador (HMAC), server_share (sodium), token de sessão
  Vault_Repository.php      leitura e escrita da user meta, validação do formato
  Checkout_Integration.php  enfileira o entry do checkout e entrega os adaptadores
```

Configurações (esquema `Settings\Field`, tela Recursos, diálogo "Configurar"):

| Chave | Tipo | Padrão |
|-------|------|--------|
| `acknowledged` | toggle (obrigatório para ativar) | não |
| `max_cards` | número | 5 |
| `lock_minutes` | número | 10 |
| `brands` | multiseleção | todas |
| `checkout_classic` | toggle | sim |
| `checkout_blocks` | toggle | sim |
| `notify_email` | toggle (e-mail ao adicionar cartão e ao restaurar) | sim |

### 3.2 Armazenamento

User meta `account_genius_card_vault` (JSON): cabeçalho (`version`, `salt`, `iterations`, `verifier`,
`server_share`, `wrapped_dek`, `failures`, `locked_until`) e a lista `cards`. São poucos cartões por
cliente, então não há tabela própria nem migração.

### 3.3 Rotas (`scope: customer`, `no-store`)

| Método | Rota | Função | Limite |
|--------|------|--------|--------|
| GET | `/customer/card-vault` | estado (`configured`, `salt`, `iterations`) e metadados dos cartões | padrão |
| POST | `/customer/card-vault/setup` | recebe `auth_hash`, cria o verificador e devolve um `server_share` pendente | 5 / hora |
| POST | `/customer/card-vault/setup/commit` | recebe `wrapped_dek` e confirma o cofre | 5 / hora |
| POST | `/customer/card-vault/unlock` | confere `auth_hash`; devolve `server_share`, `wrapped_dek` e o **token de sessão do cofre** | 5 / 15 min; 10 falhas em 24 h travam o cofre e avisam por e-mail |
| POST | `/customer/card-vault/cards` | adiciona um cartão cifrado + metadados | 20 / 10 min |
| PATCH | `/customer/card-vault/cards/{id}` | troca o cartão cifrado ou o apelido | 20 / 10 min |
| DELETE | `/customer/card-vault/cards/{id}` | remove um cartão | 20 / 10 min |
| POST | `/customer/card-vault/cards/{id}/used` | marca `last_used` (ordem na lista do checkout) | 30 / 10 min |
| POST | `/customer/card-vault/password` | troca a senha do cofre (`auth_hash` atual e novo, `salt`, `wrapped_dek`) | 5 / hora |
| DELETE | `/customer/card-vault` | restaura o cofre (reautenticação) | 3 / hora |

- O **token de sessão do cofre** (HMAC do usuário, da sessão WordPress e da validade, pelo tempo de
  `lock_minutes`) vai no corpo da requisição (`session`) e é exigido pelas rotas de escrita. Também
  existe POST `/customer/card-vault/reset/code`, que envia por e-mail o código da restauração.
- O servidor valida só o **formato** do que recebe (base64, tamanhos de IV e tag, metadados: bandeira
  conhecida, `last4` com 4 dígitos, validade futura). Nunca recebe nem registra o número em claro.
- Erros: `account_genius_vault_locked` (423), `account_genius_vault_wrong_password` (403),
  `account_genius_vault_session_expired` (401), `account_genius_vault_full` (422).

### 3.4 Hooks

| Hook | Tipo | Uso |
|------|------|-----|
| `Account_Genius/Card_Vault/Checkout_Adapters` | filtro | mapa `gateway_id => { selectors, expiry: single\|split, cvv }` entregue ao entry do checkout |
| `Account_Genius/Card_Vault/Brands` | filtro | bandeiras aceitas e suas faces |
| `Account_Genius/Card_Vault/Card_Added` | ação | depois de adicionar (metadados apenas) |
| `Account_Genius/Card_Vault/Unlock_Failed` | ação | cada senha errada (auditoria, alertas) |
| `Account_Genius/Card_Vault/Reset` | ação | depois de restaurar |

### 3.5 Privacidade e desinstalação

- Exportador de dados pessoais do WordPress: só metadados (bandeira, final, validade, apelido).
- Apagador: limpa o cofre inteiro.
- `uninstall.php`: apaga `account_genius_card_vault` de todos os usuários e
  `account_genius_vault_key` quando `general.delete_data_on_uninstall` está ligado.
- Exportação de configurações (Ferramentas) nunca inclui a chave do cofre.

---

## 4. Cartão 3D em Vue

Porte de `credit-card.tsx` e `CardPreview.tsx` do storefront, mantendo o que funciona:
`perspective`, `transform-style: preserve-3d`, `backface-visibility: hidden`, giro de 700 ms,
`motion-reduce` sem animação e texto em unidades `cqw` (o próprio cartão é o container, então ele
funciona dentro do `AgModal` teleportado, onde as variantes de container do painel não valem).

```
app/src/shared/cards/            TypeScript sem framework (reaproveitável no headless)
  brands.ts                      detecção de bandeira, Luhn, máscaras, tamanho do CVV, grupos de dígitos
  vault-crypto.ts                PBKDF2, HKDF, AES-GCM (WebCrypto), embrulhar/desembrulhar a DEK
  vault-client.ts                createCardVault(): o cofre no navegador (painel e checkout)
  messages.ts, VaultUnlockDialog.vue  textos de erro e o diálogo de senha (painel e checkout)
app/src/shared/ui/
  AgCreditCard.vue               o cartão 3D (frente, verso, chip, número, titular, validade, marca)
  AgCardForm.vue                 número, titular e validade com máscaras e autocomplete="cc-*"
```

- `AgCreditCard` props: `number`, `holder`, `expiry`, `brand`, `flipped`, `masked` (mostra só o
  final), `last4`, `holder-caption`. Fica em `aria-hidden`: os campos ao lado já dizem o mesmo.
- **Tokens, não valores** (regra 3): nova entrada `credit-card` em `Appearance\Component_Schema`
  (`--ag-credit-card-from`, `-to`, `-text`, `-label`, `-chip`, `-stripe`, `-panel`, `-panel-text`,
  `-shadow`). Sem faces por bandeira (todas as cores vêm dos tokens) e sem token de cantos (o validador
  de comprimentos não aceita `cqw`). Alvo `credit-card` no editor de aparência.
- **Marcas das bandeiras**: as do Boxicons (MIT, já distribuído no plugin) para Visa, Mastercard,
  Amex, Discover e UnionPay; as outras (Elo, Hipercard, Diners, JCB) aparecem pelo nome. Os SVGs do
  storefront não foram usados, então a dúvida de licença deixou de existir.
- `brands.ts` generaliza `lib/cielo/card.ts` do storefront (Visa, Mastercard, Elo, Hipercard, Hiper,
  Amex, Diners, Discover, JCB), sem a parte da Cielo.
- `AgCardForm` usa `AgInput` com `inputmode="numeric"` e `autocomplete` (estender o `AgInput` se não
  repassar esses atributos). **Sem campo de CVV**: tocar no cartão gira para o verso, que mostra "O
  código de segurança nunca é salvo".

---

## 5. Painel do cliente

- `PaymentMethodsView`: a seção atual (tokens do gateway) continua; abaixo dela entra
  **"Cartões para preenchimento"** (`data-ag-widget="card-vault"`), listando com `AgPaymentMethodCard`
  e um selo "Cofre".
- Store Pinia `customer/stores/cardVault.ts`: estado (não configurado, travado, destravado), DEK na
  memória, token de sessão, temporizador de travamento.
- Componentes em `customer/components/vault/`:
  - `VaultSetupDialog`: explica o cofre, cria a senha (`AgPasswordInput` duas vezes, força mínima).
  - `VaultUnlockDialog`: pede a senha; mostra tentativas restantes e o bloqueio temporário.
  - `CardAddModal`: `AgModal` com o `AgCreditCard` acima e o `AgCardForm` abaixo (bottom sheet no
    celular); valida Luhn, bandeira aceita e validade antes de cifrar.
  - `CardRevealModal`: número completo no cartão 3D por 30 segundos, `AgCopyField` para número e
    validade, trava ao fechar.
  - `VaultPasswordDialog` e `VaultResetDialog`.
- Ações com `data-ag-action` (`vault-setup`, `vault-unlock`, `vault-card-add`, `vault-card-reveal`,
  `vault-card-delete`) para os testes.

---

## 6. Preenchimento no checkout

- **Entry Vite `src/checkout/main.ts`**, pequeno, enfileirado por `Checkout_Integration` só no
  checkout, para cliente logado, com o cofre configurado e o módulo ligado para aquele tipo de
  checkout. Monta em `#ag-checkout`; `Css_Compiler` e o reset de `styles/tailwind.css` passam a
  incluir esse seletor para que tokens e `AgModal` funcionem fora do painel.
- **Fluxo**: botão "Preencher com cartão salvo" ao lado do gateway escolhido → lista dos cartões
  (metadados, sem desbloquear) → senha do cofre → o navegador decifra → os campos do gateway são
  preenchidos → o foco vai para o CVV → `last_used` é marcado. Trocar de gateway mostra ou esconde o
  botão.
- **Técnica de preenchimento**: valor pelo setter nativo do `HTMLInputElement` seguido de `input`,
  `change` e `blur`. Funciona com máscaras jQuery (clássico) e com inputs controlados por React
  (blocos). No checkout em blocos o entry observa a troca de método de pagamento pelo
  `wc.wcBlocksData` (store `wc/store/payment`) e o DOM do bloco.
- **Adaptadores**:
  1. **Genérico**: acha os campos por `autocomplete="cc-number"`, `cc-name`, `cc-exp` ou
     `cc-exp-month` + `cc-exp-year`, e, sem eles, por nomes e ids comuns (`card_number`,
     `cardNumber`, `*-card-number`…). Detecta validade em um campo (MM/AA ou MM/AAAA) ou em dois.
  2. **Cielo**: o plugin da loja (`wc-cielo-store-api`, Cielo para WooCommerce via Store API) declara
     `has_fields = false`: no checkout clássico e no de blocos ele não desenha campos de cartão, porque
     os campos ficam no storefront headless (`CieloCardFields`, com Silent Order Post). Não há o que
     preencher no WooCommerce, então não existe adaptador Cielo nesta entrega; o preenchimento da
     Cielo é a fase CV7. O plugin já oferece cartões salvos do próprio gateway (`tokenization`).
  - Extensão: filtro PHP `Account_Genius/Card_Vault/Checkout_Adapters` (só seletores) ou
    `window.accountGeniusCardFillers[gatewayId] = fn` (casos complexos).
- **Raiz do app no checkout**: um elemento `#ag-customer` no fim da página (os diálogos recebem o reset
  e os tokens do painel sem mudar o CSS compartilhado); o botão é teleportado para a caixa do gateway,
  que recebe os tokens pela classe `.ag-vault-fill`. A entrada não monta se a página já tiver o painel.
- **Limite**: gateways com campos em iframe (Stripe Elements, campos seguros do Mercado Pago e afins)
  não podem ser preenchidos por nenhum script; para eles o botão não aparece.

---

## 7. Segurança (lista de verificação)

- HTTPS obrigatório para ativar e para as rotas do cofre.
- Respostas `no-store`; nenhuma rota recebe ou registra número em claro; o `Logger` nunca grava
  corpo de requisição do cofre.
- Limites de tentativa no servidor, bloqueio temporário e aviso por e-mail.
- Token de sessão do cofre curto, preso à sessão WordPress, exigido nas escritas.
- DEK não exportável, só na memória, com travamento automático.
- AAD com usuário e id do cartão; validação de formato no servidor.
- Número revelado some depois de 30 segundos; nada de número completo em toasts, títulos ou URLs.
- O entry do checkout não carrega em nenhuma outra página.

---

## 8. Fases

| Fase | Entrega | Verificação |
|------|---------|-------------|
| **CV1** Base | `shared/cards` (bandeiras, máscaras, Luhn, criptografia), `AgCreditCard`, `AgCardForm`, tokens `credit-card` | Vitest: ida e volta, senha errada, AAD adulterado, troca de senha, Luhn e bandeiras; teste do componente (giro, `masked`, `aria-hidden`) |
| **CV2** Backend | módulo `card_vault`, repositório, rotas, limites, token de sessão, privacidade, desinstalação | `tests/card-vault-test.php`: verificador, bloqueio, posse do cartão, sessão expirada, apagador |
| **CV3** Painel | seção do cofre, criar, desbloquear, adicionar, revelar, apagar, trocar senha, restaurar | e2e `card-vault.e2e.ts` e `.phone.e2e.ts` com axe; larguras 320 a 1536 px |
| **CV4** Checkout | entry `src/checkout`, clássico e blocos, adaptadores genérico e Cielo | e2e com um gateway de teste de campos simples nos dois checkouts |
| **CV5** Cielo | não se aplica ao WooCommerce (o plugin não tem campos no checkout); vai para a CV7 | — |
| **CV6** Documentação | `AGENTS.md`, `docs/api/customer.md`, `docs/extending.md`, `readme.txt` (privacidade), i18n pt_BR e es_ES, texto do aceite | `npm run typecheck`, `test:app`, `test`, `lint:php`, `lint:phpcs` |
| **CV7** Headless (depois) | rotas expostas pelo Headpress e seletor de cartões salvos no `CieloCardFields` do storefront | a definir |

---

## 9. Pendências

1. Texto final do aceite do lojista sobre PCI DSS (revisão jurídica recomendada).
2. E2E do checkout em blocos: o gateway de teste não tem integração com blocos, então o preenchimento
   no bloco é coberto só pelos testes unitários de `fill.ts`.
3. CV7 (headless) quando for a hora.

---

## 10. Estado da implementação (no `v3`)

| Fase | Estado |
|------|--------|
| CV1 | Feita: `shared/cards` (bandeiras, criptografia), `AgCreditCard`, `AgCardForm`, tokens `credit-card`. |
| CV2 | Feita: módulo `card_vault`, 11 rotas, limites, sessão, privacidade, desinstalação; `tests/card-vault-test.php` (46 verificações). |
| CV3 | Feita: seção "Cartões para o checkout" em Métodos de pagamento e os diálogos. |
| CV4 | Feita: `src/checkout`, adaptador genérico, filtro de adaptadores e `accountGeniusCardFillers`. |
| CV5 | Não se aplica (ver 6). |
| CV6 | Feita: AGENTS.md, `docs/api/customer.md`, `docs/extending.md`, traduções (pt_BR e es_ES compiladas). |
| E2E | `app/e2e/card-vault.e2e.ts`: criar o cofre e salvar um cartão (número e senha nunca enviados), revelar só com a senha, trancar e preencher o checkout clássico. Passa. |
| CV7 | Não iniciada (fica para depois, como decidido). |

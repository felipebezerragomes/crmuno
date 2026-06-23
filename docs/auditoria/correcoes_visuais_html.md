# Correções Visuais HTML - Etapa 11B

Data: 2026-06-23

## Escopo

A etapa 11B aproximou a interface PHP do HTML original em layout, tokens visuais, navegação, componentes e copy/encoding. Não houve alteração intencional em regras de negócio, migrations, permissões, escopo comercial, integrações ou banco de dados.

## Alterações aplicadas

- Sidebar ajustada para 216px, fundo `ink`, marca Munó, ícones lineares inline, estados ativos em pílula clara e rótulos acentuados.
- Tokens globais de raio, sombra, superfície, tipografia e espaçamento refinados em `public_html/assets/css/app.css`.
- Cards, painéis, métricas, badges, botões, campos, tabelas e estados de foco receberam acabamento visual mais próximo do protótipo.
- Funil/kanban ganhou colunas arredondadas, cartões de negociação com hierarquia mais clara, hover leve e contagem pluralizada corretamente.
- Dashboard e telas administrativas principais receberam correções de encoding/copy em títulos, botões, cabeçalhos, labels e empty states.
- README atualizado com a seção da Etapa 11B.

## Arquivos principais

- `public_html/assets/css/app.css`
- `app/Views/layout/sidebar.php`
- `app/Views/pages/dashboard.php`
- `app/Views/pages/funil/index.php`
- `app/Views/pages/*/index.php` das rotas administrativas principais
- Views de Círculo, negociações, reuniões, orçamentos, importações e formulários com labels visíveis
- Controllers usados para títulos/topbar das rotas principais
- `README.md`

## Validação

Comandos executados:

- `docker compose up -d --build` - OK
- `docker compose exec -T app php database/migrate.php` - OK, migrations já aplicadas até `029_align_circulo_with_html_rules.sql`
- `docker compose exec -T app sh -lc "find /var/www/html -name '*.php' -print0 | xargs -0 -n1 php -l"` - OK, sem erros de sintaxe
- `git diff --check` - OK

Smoke test autenticado como admin:

| Rota | Status | Title |
| --- | --- | --- |
| `/login` sem sessão | 200 | Login - CRM Munó |
| `/dashboard` | 200 | Dashboard - CRM Munó |
| `/usuarios` | 200 | Usuários - CRM Munó |
| `/vendedores` | 200 | Vendedores - CRM Munó |
| `/escritorios` | 200 | Escritórios - CRM Munó |
| `/arquitetos` | 200 | Especificadores - CRM Munó |
| `/clientes` | 200 | Clientes - CRM Munó |
| `/funil` | 200 | Funil - CRM Munó |
| `/negociacoes` | 200 | Negociações - CRM Munó |
| `/atividades` | 200 | Atividades - CRM Munó |
| `/tentativas-reuniao` | 200 | Tentativas de reunião - CRM Munó |
| `/reunioes` | 200 | Reuniões - CRM Munó |
| `/historico-comercial` | 200 | Histórico comercial - CRM Munó |
| `/produtos` | 200 | Produtos - CRM Munó |
| `/orcamentos` | 200 | Orçamentos - CRM Munó |
| `/eventos` | 200 | Eventos - CRM Munó |
| `/circulo` | 200 | Círculo Munó - CRM Munó |
| `/importacoes` | 200 | Importações - CRM Munó |

## Screenshots

A skill de browser foi carregada, mas o tool necessário `node_repl js` não ficou disponível nesta sessão. A busca por `node_repl js` retornou 0 ferramentas, então não foi possível capturar screenshots pelo browser embutido. A validação visual ficou baseada em revisão de código, CSS, HTML renderizado via rotas HTTP e títulos retornados.

## Diferenças remanescentes

- A interface ainda não é uma cópia pixel-perfect do HTML original; é uma aproximação visual dentro do layout multi-page PHP atual.
- A tipografia declara as famílias do protótipo como stack, mas depende das fontes disponíveis no ambiente do navegador.
- Algumas mensagens internas de services/controllers e documentação legada ainda podem permanecer sem acento; a etapa concentrou a correção nas superfícies visíveis das rotas administrativas principais.

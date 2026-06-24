# Correcoes Visuais HTML - Etapa 11B

Data: 2026-06-23

## Escopo

A etapa 11B aproximou a interface PHP do HTML original em layout, tokens visuais, navegacao, componentes e copy/encoding. Nao houve alteracao intencional em regras de negocio, migrations, permissoes, escopo comercial, integracoes ou banco de dados.

## Alteracoes aplicadas

- Sidebar ajustada com fundo `ink`, marca Muno, icones lineares inline, estados ativos em pilula clara e rotulos revisados.
- Tokens globais de raio, sombra, superficie, tipografia e espacamento refinados em `public_html/assets/css/app.css`.
- Cards, paineis, metricas, badges, botoes, campos, tabelas e estados de foco receberam acabamento visual mais proximo do prototipo.
- Funil/kanban ganhou colunas arredondadas, cartoes de negociacao com hierarquia mais clara, hover leve e contagem pluralizada corretamente.
- Dashboard e telas administrativas principais receberam correcoes de encoding/copy em titulos, botoes, cabecalhos, labels e empty states.
- README atualizado com a secao da Etapa 11B.

## Arquivos principais

- `public_html/assets/css/app.css`
- `app/Views/layout/sidebar.php`
- `app/Views/pages/dashboard.php`
- `app/Views/pages/funil/index.php`
- `app/Views/pages/*/index.php` das rotas administrativas principais
- Views de Circulo, negociacoes, reunioes, orcamentos, importacoes e formularios com labels visiveis
- Controllers usados para titulos/topbar das rotas principais
- `README.md`

## Validacao

Comandos executados:

- `docker compose up -d --build` - OK
- `docker compose exec -T app php database/migrate.php` - OK, migrations aplicadas ate `029_align_circulo_with_html_rules.sql`
- `docker compose exec -T app sh -lc "find /var/www/html -name '*.php' -print0 | xargs -0 -n1 php -l"` - OK, sem erros de sintaxe
- `git diff --check` - OK

Smoke test autenticado como admin:

| Rota | Status | Title |
| --- | --- | --- |
| `/login` sem sessao | 200 | Login - CRM Muno |
| `/dashboard` | 200 | Dashboard - CRM Muno |
| `/usuarios` | 200 | Usuarios - CRM Muno |
| `/vendedores` | 200 | Vendedores - CRM Muno |
| `/escritorios` | 200 | Escritorios - CRM Muno |
| `/arquitetos` | 200 | Especificadores - CRM Muno |
| `/clientes` | 200 | Clientes - CRM Muno |
| `/funil` | 200 | Funil - CRM Muno |
| `/negociacoes` | 200 | Negociacoes - CRM Muno |
| `/atividades` | 200 | Atividades - CRM Muno |
| `/tentativas-reuniao` | 200 | Tentativas de reuniao - CRM Muno |
| `/reunioes` | 200 | Reunioes - CRM Muno |
| `/historico-comercial` | 200 | Historico comercial - CRM Muno |
| `/produtos` | 200 | Produtos - CRM Muno |
| `/orcamentos` | 200 | Orcamentos - CRM Muno |
| `/eventos` | 200 | Eventos - CRM Muno |
| `/circulo` | 200 | Circulo Muno - CRM Muno |
| `/importacoes` | 200 | Importacoes - CRM Muno |

## Screenshots

A etapa nao conseguiu registrar screenshots finais pelo browser embutido. A validacao visual ficou baseada em revisao de codigo, CSS, HTML renderizado via rotas HTTP e titulos retornados.

## Diferencas remanescentes

- A interface ainda nao e uma copia pixel-perfect do HTML original; e uma aproximacao visual dentro do layout multi-page PHP atual.
- A tipografia declara as familias do prototipo como stack, mas depende das fontes disponiveis no ambiente do navegador.
- QA visual com screenshots desktop/mobile continua recomendado.

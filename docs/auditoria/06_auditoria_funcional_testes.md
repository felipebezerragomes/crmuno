# 06 - Auditoria funcional com testes

Data da execucao: 23/06/2026.

## Comandos executados

| Comando | Resultado | Erro encontrado | Evidencia textual |
|---|---|---|---|
| `docker compose up -d --build` | Sucesso | Nenhum | Imagem `crmuno-app` buildada com cache; `crmuno_db` healthy; `crmuno_app` started |
| `docker compose exec app php database/migrate.php` | Sucesso | Nenhum | Todas as migrations `001` a `028` retornaram `[skip]`; saida final `Concluido.` |
| `docker compose exec app sh -lc "find /var/www/html -name '*.php' -print0 \| xargs -0 -n1 php -l"` | Sucesso | Nenhum | `No syntax errors detected` para controllers, core, models, services, views, config, migrate e index |
| `git diff --check` | Sucesso | Nenhum | Sem saida, exit code 0 |
| Teste HTTP com sessao PowerShell | Sucesso | Nenhum nas rotas minimas | Login admin e rotas autenticadas responderam 200 |

## Login autenticado

| Rota | Metodo | Status HTTP | Observacao | Evidencia textual |
|---|---|---:|---|---|
| `/login` | GET | 200 | Tela publica respondeu e forneceu CSRF | `GET /login 200` |
| `/login` | POST | 200 | Login com `admin@crmuno.local` / `password`, seguindo redirect | `POST /login 200` |

## Rotas principais autenticadas

| Rota testada | Status HTTP | Observacao | Evidencia textual |
|---|---:|---|---|
| `/dashboard` | 200 | Dashboard abre autenticado | `title=Dashboard - CRM Munó` |
| `/usuarios` | 200 | Lista de usuarios abre para admin | `title=Usuarios - CRM Munó` |
| `/vendedores` | 200 | Lista de vendedores abre | `title=Vendedores - CRM Munó` |
| `/escritorios` | 200 | Lista de escritorios abre | `title=Escritorios - CRM Munó` |
| `/arquitetos` | 200 | Lista de especificadores abre | `title=Especificadores - CRM Munó` |
| `/clientes` | 200 | Lista de clientes abre | `title=Clientes - CRM Munó` |
| `/funil` | 200 | Funil abre | `title=Funil - CRM Munó` |
| `/negociacoes` | 200 | Lista de negociacoes abre | `title=Negociacoes - CRM Munó` |
| `/atividades` | 200 | Lista de atividades abre | `title=Atividades - CRM Munó` |
| `/tentativas-reuniao` | 200 | Lista de tentativas abre | `title=Tentativas de reuniao - CRM Munó` |
| `/reunioes` | 200 | Lista de reunioes abre | `title=Reunioes - CRM Munó` |
| `/historico-comercial` | 200 | Historico abre | `title=Historico comercial - CRM Munó` |
| `/produtos` | 200 | Lista de produtos abre | `title=Produtos - CRM Munó` |
| `/orcamentos` | 200 | Lista de orcamentos abre | `title=Orcamentos - CRM Munó` |
| `/eventos` | 200 | Lista de eventos abre | `title=Eventos - CRM Munó` |
| `/circulo` | 200 | Dashboard do Circulo abre | `title=Circulo Muno - CRM Munó` |
| `/importacoes` | 200 | Lista de importacoes abre | `title=Importacoes - CRM Munó` |

## Screenshots

Foi tentado gerar screenshots comparativos com ferramenta de browser do app e com Edge/Chrome headless locais. A ferramenta de browser nao foi exposta pelo `tool_search` e os browsers locais encerraram sem produzir PNG/DOM neste ambiente. A auditoria visual foi mantida por analise de HTML/CSS e evidencias HTTP.

## Observacoes funcionais

- Nenhuma rota minima testada retornou 500, 403 indevido ou redirect inesperado apos login admin.
- Os testes foram basicos de disponibilidade/HTML; nao exercitaram criacao/edicao de dados para evitar alteracao funcional nesta etapa.
- A execucao de migrations confirmou que o banco ja estava no estado esperado ate a migration `028`.

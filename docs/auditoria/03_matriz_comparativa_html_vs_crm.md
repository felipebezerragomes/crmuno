# 03 - Matriz comparativa HTML vs CRM atual

Status permitidos usados: igual, equivalente, melhorado, parcial, ausente, corrigido, removido corretamente, etapa futura.

| Modulo | Funcionalidade no HTML | Existe no CRM atual? | Rota/tela atual | Status | Divergencia funcional | Divergencia visual | Severidade | Recomendacao | Etapa |
|---|---|---|---|---|---|---|---|---|---|
| Dashboard | Cards de indicadores comerciais | Sim | `/dashboard` | equivalente | Indicadores atuais sao mais amplos e ja incluem atalhos pos-11C | Visual reaproximado, sem screenshot final | baixa | Manter e validar por QA visual | Pos-11B |
| Dashboard | Diagnostico visual/atalhos do prototipo | Parcial | `/dashboard` | parcial | Nem todos os blocos editoriais do HTML foram copiados | Layout operacional multi-page | baixa | Mapear apenas atalhos que ainda importam | Futuro |
| Usuarios e permissoes | Nao existia no HTML | Sim | `/usuarios` | melhorado | Solucao backend completa substitui lacuna | Visual administrativo | baixa | Manter | Nenhuma |
| Vendedores | CRUD local | Sim | `/vendedores` | melhorado | Persistencia, ativacao e permissao real | Visual reaproximado | baixa | Manter | Nenhuma |
| Escritorios | Cadastro, detalhe e relacoes | Sim | `/escritorios` | equivalente | Escopo real por vendedor melhora regra | Visual simplificado | baixa | Manter | Nenhuma |
| Especificadores | Cadastro de arquitetos | Sim | `/arquitetos` | equivalente | Nome atual "Especificadores"; relacoes persistidas | Visual simplificado | baixa | Manter | Nenhuma |
| Clientes | Cadastro vinculado ao arquiteto | Sim | `/clientes` | equivalente | Escopo e validacao mais fortes | Visual simplificado | baixa | Manter | Nenhuma |
| Funil comercial | Kanban por etapas | Sim | `/funil` | parcial | CRM inclui etapa `orcamento`, alem do padrao base do HTML | Kanban reaproximado na 11B, mas sem QA visual final | media | Documentar se etapa orcamento e decisao de produto | Futuro |
| Negociacoes | Criar, mover, ganhar/perder/reabrir | Sim | `/negociacoes` | melhorado | Status e historico backend mais robustos | Menos microinteracao que HTML | baixa | Manter | Nenhuma |
| Atividades | Tarefas por entidade | Sim | `/atividades` | equivalente | Vocabulario operacional preservado | Tabela simples | baixa | Normalizar labels se necessario | UX futura |
| Tentativas de reuniao | Registrar contato e resposta | Sim | `/tentativas-reuniao` | corrigido | UI exibe pendente/positiva/negativa preservando valores internos | Tabela simples | baixa | Manter mapeamento | Concluido 11C |
| Reunioes | Agenda e realizacao | Sim | `/reunioes` | corrigido | Reuniao realizada nao gera mais credito automatico no Circulo | Visual simplificado | baixa | Manter regra pos-11A | Concluido 11A/11C |
| Historico comercial | Timeline/historico local | Sim | `/historico-comercial` | melhorado | Append-only no backend e eventos automaticos | Visual menos timeline | baixa | Manter; melhorar leitura se desejado | Futuro visual |
| Produtos | Catalogo `PRODS` estatico | Sim | `/produtos` | melhorado | CRUD persistente substitui array estatico | Sem busca rica do prototipo | baixa | Manter | Nenhuma |
| Orcamentos comerciais | Orcamento com itens e totais | Sim | `/orcamentos` | melhorado | Emissao/venda alimentam regras do Circulo conforme 11A | Menos layout comercial/print do HTML | media | Avaliar PDF/saida comercial se exigida | Futuro |
| Itens de orcamento | Itens com produto e total | Sim | `/orcamentos/{id}/itens` | melhorado | Snapshot e recalculo backend reduzem erro | Formulario simples | baixa | Manter | Nenhuma |
| Eventos | CRUD e detalhe | Sim | `/eventos` | corrigido | Categoria HTML e camada foram adicionadas; eventos antigos usam fallback legado | Cards/tags mais simples | baixa | Manter fallback e revisar dados reais antigos se houver | Concluido 11C |
| Convites de evento | Convidar e registrar presenca | Sim | `/eventos/{id}/convites` | corrigido | Destino de pontuacao cobre especificador, escritorio e cliente vinculado | Visual simples | baixa | Manter smoke por tipos de convidado | Concluido 11A |
| Custos de evento | Orcamento por fornecedor/status | Sim | `/eventos/{id}/orcamento` | corrigido | UI e totais usam cotado/fechado; categorias finais aceitas | Divergencia visual baixa | baixa | Manter labels e categorias finais | Concluido 11C |
| Circulo dashboard | Resumo, rankings e lancamentos | Sim | `/circulo` | corrigido | Estrutura e regras principais foram alinhadas ao HTML | Visual reaproximado, nao pixel-perfect | media | Auditar dados antigos antes de usar base real historica | Concluido 11A |
| Pontuacao | Traco/Materia/Forma/Icone e regras 3/5/15/2/5/7/10 | Sim | migrations 021/022/029, services | corrigido | Regras e categorias ativas foram alinhadas; regras antigas ficam desativadas para historico | Badges passam a refletir categorias oficiais | baixa | Saneamento manual apenas se houver lancamentos antigos | Concluido 11A |
| Rankings | Ranking geral/arquitetos/escritorios | Sim | `/circulo/ranking*` | equivalente | Ranking usa pontos pos-11A; dados pre-11A podem precisar saneamento | Visual simples | media | Recalcular/auditar base real apos saneamento | Concluido 11A |
| Extratos | Extrato de lancamentos por participante | Sim | `/circulo/arquitetos/{id}`, `/circulo/escritorios/{id}` | corrigido | Escritorio consolida lancamentos diretos e via especificadores vinculados | Visual menos rico | baixa | Manter e validar em dados reais | Concluido 11A |
| Estornos/debitos/ajustes | Lancamento manual e exclusao/ajuste | Sim | `/circulo/lancamentos` | corrigido | Estornos automaticos append-only foram adicionados para reversoes relevantes | Visual simples | baixa | Manter trilha append-only | Concluido 11A |
| Importacoes | Import/export local | Sim | `/importacoes` | melhorado | Preview/confirmacao server-side e templates | Visual administrativo | baixa | Hardening de path com `realpath` | Futuro |
| Relatorios | Tela de relatorios com tentativas/performance | Sim | `/relatorios` | corrigido | Relatorio server-side cobre comercial, tentativas, reunioes, orcamentos, eventos e Circulo | Visual administrativo, nao identico ao HTML | baixa | Exportacao pode ser etapa futura | Concluido 11C |
| Sidebar | Menu com icones e telas do HTML | Sim | layout global | corrigido | Menu por permissao, icones e copy/encoding foram reaproximados | Nao pixel-perfect | baixa | Validar visual por screenshots | Concluido 11B |
| Design visual | Paleta, fontes, radius, sombras, modais | Parcial | CSS global | parcial | Tokens, sidebar, cards e copy foram reaproximados; modais/microinteracoes nao sao padrao | Sem prova visual por screenshot | media | QA visual desktop/mobile | Pos-11B |
| Responsividade | Breakpoints e grids | Sim | CSS | equivalente | Atual tem grids responsivos, mas sem prova visual completa | Sem screenshot mobile | baixa | Testar mobile em browser real | QA visual |
| Seguranca | Nao existia no HTML | Sim | Core/controllers/services | melhorado | Auth, CSRF, permissoes e PDO sao melhoras reais | n/a | baixa | Manter padrao | Continua |
| Banco de dados | Nao existia no HTML | Sim | migrations | melhorado | Persistencia e historico server-side | n/a | baixa | Manter migration runner | Continua |
| Fluxo admin | Usuario unico no HTML | Sim | todas rotas | melhorado | Admin real com permissoes | Visual reaproximado | baixa | Manter | Nenhuma |
| Fluxo vendedor | Filtro local no HTML | Sim | rotas own | melhorado | Escopo por vendedor no backend | Visual reaproximado | baixa | Criar testes automatizados de bypass | Futuro seguranca |
| Fluxo especificador | Nao havia portal completo | Parcial | `/dashboard`, `/perfil` | etapa futura | Bloqueio intencional dos demais modulos | Area limitada | baixa | Manter bloqueio ate portal | Futuro |

## Sintese da matriz

- Cobertura funcional ampla: quase todos os modulos do HTML possuem equivalente ou solucao melhor no CRM.
- Divergencias criticas antigas do Circulo foram corrigidas na 11A.
- Relatorios, eventos/custos e labels comerciais foram completados na 11C.
- Sidebar/copy/tokens visuais foram reaproximados na 11B.
- Pendencias reais: QA visual com screenshots, hardening de importacao, portal do especificador, exportacao/PDF e saneamento eventual de dados antigos.

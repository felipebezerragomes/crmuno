# 03 - Matriz comparativa HTML vs CRM atual

Status permitidos usados: igual, equivalente, melhorado, parcial, ausente, divergente, removido corretamente, etapa futura.

| Modulo | Funcionalidade no HTML | Existe no CRM atual? | Rota/tela atual | Status | Divergencia funcional | Divergencia visual | Severidade | Recomendacao | Etapa sugerida para correcao |
|---|---|---|---|---|---|---|---|---|---|
| Dashboard | Cards de indicadores comerciais | Sim | `/dashboard` | equivalente | Indicadores atuais sao mais amplos, mas nao replicam todos os blocos visuais do HTML | Cards mais simples | baixa | Manter e ajustar visual se a referencia for obrigatoria | Etapa visual |
| Dashboard | Diagnostico visual/atalhos do prototipo | Parcial | `/dashboard` | parcial | Nao ha todos os atalhos/listas do HTML | Layout menos editorial | baixa | Mapear cards que ainda importam | Etapa futura |
| Usuarios e permissoes | Nao existia no HTML | Sim | `/usuarios` | melhorado | Solucao backend completa substitui lacuna | Visual administrativo simples | baixa | Manter | Nenhuma |
| Vendedores | CRUD local | Sim | `/vendedores` | melhorado | Persistencia, ativacao e permissao real | Sem modal/icone do HTML | baixa | Manter | Nenhuma |
| Escritorios | Cadastro, detalhe e relacoes | Sim | `/escritorios` | equivalente | Escopo real por vendedor melhora regra | Visual simplificado | baixa | Manter, revisar acentos/textos | Etapa visual |
| Especificadores | Cadastro de arquitetos | Sim | `/arquitetos` | equivalente | Nome atual "Especificadores"; relacoes persistidas | Sem cards ricos do HTML | baixa | Manter | Nenhuma |
| Clientes | Cadastro vinculado ao arquiteto | Sim | `/clientes` | equivalente | Escopo e validacao mais fortes | Visual simplificado | baixa | Manter | Nenhuma |
| Funil comercial | Kanban por etapas | Sim | `/funil` | parcial | Etapas atuais incluem `orcamento`; HTML base tinha prospeccao/proposta/negociacao/encerrada | Kanban menos proximo do HTML | media | Decidir se etapa orcamento e desejada; documentar regra | Etapa de funil |
| Negociacoes | Criar, mover, ganhar/perder/reabrir | Sim | `/negociacoes` | melhorado | Status e historico backend mais robustos | Menos microinteracao | baixa | Manter | Nenhuma |
| Atividades | Tarefas por entidade | Sim | `/atividades` | equivalente | Vocabulos de tipo/status diferem em parte | Tabela simples | baixa | Normalizar labels se necessario | Etapa de UX |
| Tentativas de reuniao | Registrar contato e resposta | Sim | `/tentativas-reuniao` | equivalente | Status `sem_resposta/aceitou/recusou/remarcar/outro` difere de `pendente/positiva/negativa` | Tabela simples | baixa | Conferir nomenclatura comercial final | Etapa de UX/regra |
| Reunioes | Agenda e realizacao | Sim | `/reunioes` | melhorado | Atual pontua reuniao realizada automaticamente, regra nao esta clara no HTML final | Visual simplificado | alta | Confirmar se reuniao realizada deve pontuar | Etapa Circulo |
| Historico comercial | Timeline/historico local | Sim | `/historico-comercial` | melhorado | Append-only no backend e eventos automaticos | Visual menos timeline | baixa | Manter; melhorar leitura visual | Etapa visual |
| Produtos | Catalogo `PRODS` estatico | Sim | `/produtos` | melhorado | CRUD persistente substitui array estatico | Sem busca rica do prototipo | baixa | Manter | Nenhuma |
| Orcamentos comerciais | Orcamento com itens e totais | Sim | `/orcamentos` | melhorado | Status atuais rascunho/enviado/aprovado/recusado/cancelado sao mais formais que aberto/venda | Menos layout comercial/print do HTML | media | Avaliar tela/saida comercial se exigida | Etapa orcamentos/PDF |
| Itens de orcamento | Itens com produto e total | Sim | `/orcamentos/{id}/itens` | melhorado | Snapshot e recalculo backend reduzem erro | Formulario simples | baixa | Manter | Nenhuma |
| Eventos | CRUD e detalhe | Sim | `/eventos` | equivalente | Categorias/status nao batem 1:1 com o HTML | Cards/tags mais simples | media | Alinhar categorias/camadas se forem regra do negocio | Etapa eventos |
| Convites de evento | Convidar e registrar presenca | Sim | `/eventos/{id}/convites` | melhorado | Duplicidade e carteira controladas; pontua arquiteto e escritorio | Visual simples | media | Revisar destino de pontuacao conforme HTML | Etapa Circulo/eventos |
| Custos de evento | Orcamento por fornecedor/status | Sim | `/eventos/{id}/orcamento` | equivalente | Atual usa previsto/aprovado/realizado/cancelado; HTML usa cotado/fechado em patches finais | Divergencia de labels | baixa | Decidir vocabulos finais | Etapa eventos |
| Circulo dashboard | Resumo, rankings e lancamentos | Sim | `/circulo` | parcial | Estrutura existe, regra de pontos/categorias diverge | Visual menos proximo | alta | Corrigir regras antes de homologar | Etapa Circulo P0/P1 |
| Pontuacao | Traco/Materia/Forma/Icone e regras 3/5/15/2/5/7/10 | Parcial | migrations 021/022, services | divergente | Atual usa Bronze/Prata/Ouro/Diamante, 50 evento, 25 reuniao, 1% orcamento aprovado | Badges refletirao categorias erradas | critica | Migrar seeds/regras para equivalencia com HTML ou registrar decisao formal | Etapa Circulo P0 |
| Rankings | Ranking geral/arquitetos/escritorios | Sim | `/circulo/ranking*` | equivalente | Base de pontos divergente distorce ranking | Visual simples | alta | Corrigir pontuacao antes de confiar | Etapa Circulo P0 |
| Extratos | Extrato de lancamentos por participante | Sim | `/circulo/arquitetos/{id}`, `/circulo/escritorios/{id}` | equivalente | Escritório atual mostra lancamentos diretos; HTML tambem consolidava arquitetos em alguns calculos | Visual menos rico | media | Confirmar consolidacao de escritorio | Etapa Circulo |
| Estornos/debitos/ajustes | Lancamento manual e exclusao/ajuste | Sim | `/circulo/lancamentos` | melhorado | Estorno admin append-only melhor que exclusao local | Visual simples | media | Manter append-only; incluir estorno automatico por cancelamento se regra exigir | Etapa Circulo |
| Importacoes | Import/export local | Sim | `/importacoes` | melhorado | Preview/confirmacao server-side e templates | Visual administrativo simples | baixa | Manter | Nenhuma |
| Relatorios | Tela de relatorios com tentativas/performance | Nao | n/a | ausente | Nao ha `/relatorios`; parte dos dados esta no dashboard/historico | Tela inexistente | media | Criar relatorios se ainda forem escopo | Etapa futura |
| Sidebar | Menu com icones e telas do HTML | Sim | layout global | parcial | Itens por permissao melhoram; nao ha icones; textos com acentos quebrados em sidebar | Divergencia relevante, `CRM MunÃ³` | media | Corrigir encoding/textos e avaliar icones | Etapa visual |
| Design visual | Paleta, fontes, radius, sombras, modais | Parcial | CSS global | parcial | Paleta preservada, mas componentes simplificados; radius de painels 8px | Identidade preservada parcialmente | media | Ajuste visual focado em sidebar/cards/tabelas/badges | Etapa visual |
| Responsividade | Breakpoints e grids | Sim | CSS | equivalente | Atual tem grids responsivos, mas sem prova visual completa | Sem screenshot mobile | baixa | Testar mobile em etapa visual | Etapa QA visual |
| Seguranca | Nao existia no HTML | Sim | Core/controllers/services | melhorado | Auth, CSRF, permissoes e PDO sao melhoras reais | n/a | baixa | Manter padrao | Continua |
| Banco de dados | Nao existia no HTML | Sim | migrations | melhorado | Persistencia e historico server-side | n/a | baixa | Manter migration runner | Continua |
| Fluxo admin | Usuario unico no HTML | Sim | todas rotas | melhorado | Admin real com permissoes | Visual simples | baixa | Manter | Nenhuma |
| Fluxo vendedor | Filtro local no HTML | Sim | rotas own | melhorado | Escopo por vendedor no backend | Visual simples | baixa | Manter e testar tentativas de bypass | Etapa seguranca |
| Fluxo especificador | Nao havia portal | Parcial | `/dashboard`, `/perfil` | etapa futura | Bloqueio intencional dos demais modulos | Area em construcao | baixa | Manter bloqueio ate portal | Etapa futura |

## Sintese da matriz

- Cobertura funcional ampla: quase todos os modulos do HTML possuem equivalente ou solucao melhor no CRM.
- Divergencia critica: regras e categorias do Circulo Muno nao batem com o prototipo.
- Divergencia media: visual/sidebar/encoding e ausencia de tela dedicada de relatorios.
- Melhorias reais: autenticacao, permissoes, escopo, migrations, historico append-only, recalculos backend e importacao com preview.

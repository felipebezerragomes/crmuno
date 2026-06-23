# 07 - Auditoria de seguranca e escopo

## Veredito

O CRM atual esta substancialmente melhor que o HTML original em seguranca, porque possui login, roles, permissoes, CSRF, PDO/prepared statements, escopo por vendedor e armazenamento fora de `public_html` para importacoes. Foram encontrados riscos de regra/escopo no Circulo, especialmente ausencia de estorno automatico em cancelamentos posteriores e divergencia de destino de pontuacao.

## Checklist

| Item verificado | Status | Evidencia | Risco |
|---|---|---|---|
| CSRF em POSTs | Aparentemente implementado | Controllers usam `validCsrf()`/`Csrf::verify`; logout/login tambem validam token | Baixo; manter revisao em novas rotas |
| Login obrigatorio em rotas internas | Implementado | `Permission::require*` chama `Auth::requireLogin`; dashboard chama `Auth::requireLogin` | Baixo |
| Bloqueio de especificador | Implementado | Permissoes do papel especificador limitam dashboard/perfil | Baixo |
| Escopo por vendedor | Implementado | `Scope::currentVendedorIdOrFail`, `Scope::canAccessVendedorResource`, `allWithScope` | Baixo/medio conforme cobertura futura |
| Impossibilidade de forcar `vendedor_id` | Implementado nos services criticos | `ComercialContextService`, `NegociacaoService`, `ClienteService`, `ArquitetoService`, `EscritorioService`, `EventoService`, `ImportacaoService` forcam ou validam carteira | Baixo |
| Consultas PDO/prepared statements | Implementado | Models usam `prepare/execute`; queries dinamicas usam parametros | Baixo |
| Ausencia de dados sensiveis no Git | Parcial | Config local contem credenciais de desenvolvimento (`crmuno/crmuno`, `root`) no README/config | Baixo em dev; alto se reutilizado em producao |
| Uploads fora de `public_html` | Implementado | CSV salvo em `storage/imports` | Baixo |
| Storage protegido | Parcial | `storage` fica fora de `public_html`; sem evidencia de regras adicionais de acesso | Baixo |
| Importacoes sem path traversal | Parcial | Upload usa `basename` e nome aleatorio; leitura usa caminho persistido com `BASE_PATH` | Medio se caminho no banco for adulterado |
| Lancamentos do Circulo sem edicao direta | Implementado | Service permite criar manual e estornar, nao editar livremente lancamento existente | Baixo |
| Historico append-only | Implementado por design | `HistoricoComercialService` registra eventos; sem CRUD publico de edicao | Baixo |
| Orcamento com total recalculado no backend | Implementado | `OrcamentoService::recalculate`, `OrcamentoItemService` chama recalculo | Baixo |
| Custos de evento recalculados no backend | Implementado | `EventoOrcamentoService::recalculate` atualiza custos no evento | Baixo |

## Pontos fortes

- Separacao clara de papeis admin/vendedor/especificador.
- Vendedor nao depende apenas de campos ocultos; services substituem/validam `vendedor_id`.
- CSRF aplicado de forma repetida nos controllers com POST.
- Prepared statements reduzem risco de SQL injection.
- Importacao tem preview/confirmacao e valida tipos permitidos por papel.
- Estorno do Circulo e append-only, preservando trilha de auditoria.

## Riscos encontrados

### Alta - Estorno automatico do Circulo

Pontuacoes automaticas por presenca em evento, reuniao realizada e orcamento aprovado nao demonstram reversao automatica quando o fato posterior muda. Exemplo: marcar presente pontua; marcar ausente ou cancelar evento depois nao cria estorno automatico observado.

**Impacto**
Pontos validos podem ficar inflados e ranking incorreto.

**Recomendacao**
Definir regra de produto e implementar estorno automatico em etapa futura, mantendo append-only.

### Alta - Regras e categorias do Circulo

Categorias e pontuacoes atuais divergem do HTML. Isso e risco de regra de negocio mais que de seguranca, mas afeta dados exibidos para admin/vendedor.

**Impacto**
Ranking, categoria e extratos podem estar matematicamente corretos para a regra atual, mas incorretos frente ao prototipo.

### Media - Destino de pontuacao em eventos

HTML possui logica de destino para arquiteto, escritorio e cliente->arquiteto. CRM atual pontua arquiteto e escritorio do arquiteto quando convite presente tem `arquiteto_id`; convites de escritorio/cliente podem nao reproduzir destino do HTML.

**Impacto**
Ponto pode ir para entidade diferente ou deixar de ir para entidade esperada.

### Media - Path persistido de importacao

Upload gera caminho seguro, mas `read()` abre `BASE_PATH . '/' . ltrim($relativePath)`. Se um caminho malicioso for inserido diretamente no banco, pode haver leitura fora de `storage/imports`.

**Impacto**
Baixo no fluxo normal; medio contra adulteracao interna/SQL.

**Recomendacao**
Em etapa futura, restringir leitura a `storage/imports` com `realpath` e prefix check.

### Baixa - Credenciais de desenvolvimento documentadas

README/config usam credenciais locais previsiveis. Isso e comum em dev, mas deve ser substituido em producao.

## Fluxos por papel

**Admin**
Consegue acessar todos os modulos, regras, categorias, lancamentos, estornos, recalculos, importacoes e usuarios. Fluxo aprovado para auditoria interna.

**Vendedor**
Tem permissoes own nos modulos comerciais e services aplicam carteira por `vendedor_id`. Fluxo aprovado nos pontos de leitura/validacao analisados.

**Especificador**
Permissoes restritas a dashboard/perfil. Fluxo aprovado para fase atual, pois evita exposicao prematura de modulos internos.

## Recomendacao

Priorizar os riscos do Circulo antes de abrir ranking/extrato como fonte de verdade comercial. Depois, reforcar importacao com `realpath` e teste automatizado de bypass de `vendedor_id`.

# 07 - Auditoria de seguranca e escopo

## Veredito pos-11A/11B/11C

O CRM atual esta substancialmente melhor que o HTML original em seguranca, porque possui login, roles, permissoes, CSRF, PDO/prepared statements, escopo por vendedor, armazenamento fora de `public_html` para importacoes, ledger append-only do Circulo e relatorios com escopo por papel.

Os riscos criticos antigos do Circulo foram tratados na etapa 11A. O risco remanescente e operacional: dados antigos pre-11A podem precisar saneamento antes de uso historico definitivo.

## Checklist

| Item verificado | Status | Evidencia | Risco |
|---|---|---|---|
| CSRF em POSTs | Implementado | Controllers usam `validCsrf()`/`Csrf::verify`; logout/login tambem validam token | Baixo |
| Login obrigatorio em rotas internas | Implementado | `Permission::require*` chama `Auth::requireLogin`; dashboard chama `Auth::requireLogin` | Baixo |
| Bloqueio de especificador | Implementado | Permissoes do papel especificador limitam dashboard/perfil; `/relatorios` redireciona ao dashboard | Baixo |
| Escopo por vendedor | Implementado | `Scope::currentVendedorIdOrFail`, `Scope::canAccessVendedorResource`, `allWithScope`, relatorios own | Baixo/medio conforme cobertura futura |
| Impossibilidade de forcar `vendedor_id` | Implementado nos services criticos | Services forcam ou validam carteira | Baixo |
| Consultas PDO/prepared statements | Implementado | Models usam `prepare/execute`; queries dinamicas usam parametros | Baixo |
| Ausencia de dados sensiveis no Git | Parcial | Config local contem credenciais de desenvolvimento no README/config | Baixo em dev; alto se reutilizado em producao |
| Uploads fora de `public_html` | Implementado | CSV salvo em `storage/imports` | Baixo |
| Storage protegido | Parcial | `storage` fica fora de `public_html`; sem evidencia de regras adicionais de acesso | Baixo |
| Importacoes sem path traversal | Parcial | Upload usa nome aleatorio; leitura pode receber hardening com `realpath` | Medio se caminho no banco for adulterado |
| Lancamentos do Circulo sem edicao direta | Implementado | Service permite criar manual e estornar, nao editar livremente lancamento existente | Baixo |
| Estornos automaticos do Circulo | Implementado nos fluxos corrigidos | Etapa 11A ligou estornos append-only a reversoes relevantes | Baixo para dados novos |
| Historico append-only | Implementado por design | `HistoricoComercialService` registra eventos; sem CRUD publico de edicao | Baixo |
| Orcamento com total recalculado no backend | Implementado | `OrcamentoService::recalculate`, `OrcamentoItemService` chama recalculo | Baixo |
| Custos de evento recalculados no backend | Implementado | `EventoOrcamentoService::recalculate` atualiza custos no evento | Baixo |
| Relatorios por papel | Implementado | Admin ve geral/filtra vendedor; vendedor ve propria carteira; especificador bloqueado | Baixo |

## Pontos fortes

- Separacao clara de papeis admin/vendedor/especificador.
- Vendedor nao depende apenas de campos ocultos; services substituem/validam `vendedor_id`.
- CSRF aplicado de forma repetida nos controllers com POST.
- Prepared statements reduzem risco de SQL injection.
- Importacao tem preview/confirmacao e valida tipos permitidos por papel.
- Estorno do Circulo e append-only, preservando trilha de auditoria.
- Regras de pontuacao e destino de eventos foram alinhados ao HTML na 11A.
- Relatorios respeitam escopo no backend.

## Riscos remanescentes

### Media - Dados antigos do Circulo

Lancamentos automaticos gravados antes da etapa 11A nao sao apagados por migration. Eventos antigos sem `camada` usam fallback por categoria legada.

**Impacto**
Rankings historicos em bases reais podem exigir saneamento antes de homologacao final.

**Recomendacao**
Auditar dados pre-11A, estornar via ledger append-only quando necessario e recalcular resumos.

### Media - Path persistido de importacao

Upload gera caminho seguro, mas a leitura ainda pode ser reforcada com `realpath` e verificacao de prefixo em `storage/imports`.

**Impacto**
Baixo no fluxo normal; medio contra adulteracao interna/SQL.

**Recomendacao**
Restringir leitura a `storage/imports` com `realpath` e prefix check.

### Media - Falta de testes automatizados de bypass

O escopo por vendedor foi implementado e validado por smoke tests, mas ainda nao ha suite automatizada ampla contra regressao.

**Impacto**
Futuras rotas podem introduzir regressao de escopo se nao forem cobertas.

**Recomendacao**
Criar testes para own/all, `vendedor_id` forcado e bloqueio de especificador.

### Baixa - Credenciais de desenvolvimento documentadas

README/config usam credenciais locais previsiveis. Isso e comum em dev, mas deve ser substituido em producao.

## Fluxos por papel

**Admin**
Consegue acessar todos os modulos, regras, categorias, lancamentos, estornos, recalculos, importacoes, relatorios e usuarios. Fluxo aprovado para auditoria interna.

**Vendedor**
Tem permissoes own nos modulos comerciais e relatorios; services aplicam carteira por `vendedor_id`. Fluxo aprovado nos pontos de leitura/validacao analisados.

**Especificador**
Permissoes restritas a dashboard/perfil. Fluxo aprovado para fase atual, pois evita exposicao prematura de modulos internos.

## Recomendacao

Priorizar saneamento se houver dados reais anteriores a 11A, hardening de importacao e testes automatizados de escopo por vendedor. Nao ha pendencia critica conhecida de regra do Circulo para dados novos pos-11A.

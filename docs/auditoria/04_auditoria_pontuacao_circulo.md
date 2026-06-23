# 04 - Auditoria de pontuacao do Circulo Muno

## Veredito

O calculo atual nao bate com o HTML original nas regras e categorias principais. A infraestrutura do CRM atual e melhor que o prototipo, pois usa ledger, estornos, vencimento, resumos materializados, permissoes e escopo por vendedor. Porem, os valores e nomes de categorias semeados no banco divergem da regra de negocio do HTML.

Conclusao especifica do Circulo: nao aprovado para homologacao ate alinhar regras/categorias ou registrar uma decisao formal de substituicao do prototipo.

## Comparacao das categorias

| Item | HTML original | CRM atual | Status | Risco |
|---|---|---|---|---|
| Categoria inicial | Traco, 0 a 49 pontos | Bronze, 0 a 499 pontos | divergente | Ranking e camada ficam semanticamente errados |
| Segunda categoria | Materia, 50 a 149 | Prata, 500 a 1499 | divergente | Participante demora 10x mais para subir |
| Terceira categoria | Forma, 150 a 299 | Ouro, 1500 a 2999 | divergente | Beneficios/camadas nao correspondem |
| Categoria topo | Icone, 300+ | Diamante, 3000+ | divergente | Topo fica incompatível com comunicacao do programa |

Arquivo atual relacionado: `database/migrations/021_create_circulo_categorias.sql`.

## Comparacao das regras de pontos

| Origem/regra | HTML original | CRM atual | Status | Observacao |
|---|---:|---:|---|---|
| Orcamento gerado/emitido | 3 pontos | nao existe como regra seed | ausente | HTML pontua emissao/geracao, nao apenas aprovacao |
| Orcamento acima de R$ 20 mil | 5 pontos | nao existe como regra seed | ausente | Regra de threshold ausente |
| Orcamento acima de R$ 50 mil | 15 pontos | nao existe como regra seed | ausente | Regra de threshold ausente |
| Venda a cada R$ 1.000 | 2 pontos, teto 100 | nao existe como seed | ausente | CRM atual usa orcamento aprovado percentual |
| Orcamento aprovado | nao e a regra principal do HTML; venda/orcamento gerado eram explicitados | 1% do total aprovado | divergente | Em R$ 50.000 gera 500 pontos, muito acima do HTML |
| Presenca em evento leve | 5 pontos | 50 pontos fixos | divergente | Multiplicador 10x e sem diferenciar categoria |
| Presenca em evento tecnico | 7 pontos | 50 pontos fixos | divergente | Camada/categoria do evento nao influencia |
| Presenca em evento premium | 10 pontos | 50 pontos fixos | divergente | Evento premium perde diferenciacao |
| Reuniao realizada | fluxo existe no HTML, mas nao aparece como regra principal final de pontos | 25 pontos | divergente/depende decisao | Precisa validacao de negocio |
| Conteudo/fotos/posts/cases | 5/10 pontos manuais conforme regra | nao existe como seed especifica | ausente | Pode ser lancado manualmente, mas sem regra nomeada |
| Ajuste manual | lancamentos manuais | regra `ajuste_manual` | equivalente | Infraestrutura existe |

Arquivo atual relacionado: `database/migrations/022_create_circulo_regras.sql`.

## Calculo atual no CRM

- Lancamentos automaticos sao criados por `CirculoLancamentoService::awardAutomatic`.
- A duplicidade automatica e bloqueada por combinacao de `regra_id`, `entidade_tipo`, `entidade_id`, `origem_tipo` e `origem_id`.
- Pontos percentuais usam `round(valor_base * percentual_valor / 100)`.
- Validade vem de `validade_dias`; seeds atuais usam 365 dias para regras automaticas.
- Resumo vem de `CirculoResumoService::recalculate`.
- Pontos validos consideram `ativo = 1`, `estornado = 0`, data lancamento ate agora e `vence_em` nulo ou futuro.
- Pontos expirados sao somados separadamente quando `vence_em < CURRENT_DATE`.
- Estorno manual cria lancamento negativo do tipo `estorno` e marca original como estornado.

## Respostas obrigatorias

**O calculo atual bate com o HTML?**
Nao. A estrutura de calculo e solida, mas regras, categorias e escala numerica divergem.

**As categorias atuais batem com o HTML?**
Nao. HTML usa Traco, Materia, Forma e Icone. CRM usa Bronze, Prata, Ouro e Diamante.

**As regras atuais usam nomes e camadas corretas?**
Nao. Eventos no HTML dependem de camada/categoria e pontuam 5/7/10. CRM usa presenca em evento fixa de 50 pontos para arquiteto e tambem escritorio quando aplicavel.

**Existe risco de ponto duplicado?**
Baixo para o mesmo evento/reuniao/orcamento, pois `automaticExists` evita duplicidade por origem. Medio para cenarios de regra alterada ou lancamento manual duplicado, pois admin pode inserir creditos manuais semelhantes.

**Existe risco de ponto nao estornado?**
Alto. A aprovacao de orcamento, realizacao de reuniao e presenca em evento geram lancamentos automaticos, mas os fluxos de cancelamento posterior nao demonstram estorno automatico correspondente. O estorno existe, mas depende de admin.

**Existe risco de pontuacao em entidade errada?**
Medio. O HTML pontua cliente convidado no arquiteto do cliente e pode consolidar escritorio por arquitetos. O CRM pontua presenca de arquiteto no arquiteto e tambem no escritorio do arquiteto. Para convite de escritorio ou cliente, a pontuacao automatica nao cobre todos os destinos do HTML.

**O vendedor ve apenas sua carteira?**
Sim, pelo desenho atual. `CirculoService`, `CirculoLancamentoService`, `CirculoResumo::ranking` e `CirculoLancamento::allWithScope` aplicam `vendedor_id` quando o papel e vendedor.

**O admin consegue auditar o extrato?**
Sim. Admin tem permissoes de dashboard, ranking, lancamentos, extratos, regras, categorias, estorno e recalculo.

**O especificador esta corretamente bloqueado nesta fase?**
Sim. `config/permissions.php` limita especificador a `dashboard.view_self` e `perfil.view_own`. Dashboard mostra area em construcao.

## Impacto de cancelamentos posteriores

| Fonte | Gera pontos | Cancelamento posterior observado | Risco |
|---|---|---|---|
| Orcamento aprovado | Sim, ao aprovar | `cancel` so permite rascunho/enviado, nao aprovado | Medio: nao ha reversao se houver ajuste operacional posterior |
| Reuniao realizada | Sim, ao concluir | `cancel` existe, mas nao estorna lancamento ja criado | Alto |
| Presenca em evento | Sim, ao marcar presente | marcar ausente/cancelar evento nao estorna automaticamente | Alto |
| Lancamento manual | Sim | estorno manual admin existe | Baixo |

## Diferenca arquiteto vs escritorio

- HTML: escritorios podem ter lancamentos diretos e consolidacao de pontos de arquitetos vinculados em algumas funcoes.
- CRM atual: `circulo_resumos` calcula por entidade/lancamentos diretos. `EventoConviteService` cria pontos para arquiteto e para escritorio do arquiteto quando ha presenca do arquiteto. Isso nao e a mesma coisa que consolidar todos os lancamentos dos arquitetos no escritorio.
- Risco: ranking de escritorios pode representar apenas creditos diretos/duplicados, nao a visao consolidada prevista no HTML.

## Recomendacao

Prioridade P0/P1: alinhar as seeds e services do Circulo ao HTML ou documentar uma decisao formal de produto. Antes disso, ranking, categorias e pontos validos nao devem ser considerados homologados.

# 00 - Resumo executivo da auditoria

## Status geral do CRM

O CRM atual tem cobertura funcional ampla em PHP/MySQL e supera o prototipo HTML em persistencia, autenticacao, permissoes, escopo por vendedor, validacoes server-side, historico append-only, importacoes com preview, recalculos de orcamento/custos e auditoria de lancamentos.

O principal ponto de nao conformidade esta no Circulo Muno: categorias, regras de pontuacao e alguns destinos/estornos automaticos divergem materialmente do HTML original.

**Conclusao geral:** aprovado com ressalvas.  
**Conclusao para homologacao do Circulo Muno:** nao aprovado ate alinhar regras/categorias ou registrar decisao formal de produto.

## Aderencia estimada

- Aderencia funcional geral ao HTML: 78% a 82%.
- Aderencia visual: 60% a 70%.
- Aderencia especifica do Circulo Muno: 45% a 55%, por divergencia de regras/categorias.

## Modulos completos ou melhores que o HTML

- Autenticacao, usuarios e permissoes.
- Vendedores.
- Escritorios.
- Especificadores/arquitetos.
- Clientes.
- Negociacoes.
- Atividades.
- Tentativas de reuniao.
- Reunioes.
- Historico comercial.
- Produtos.
- Orcamentos e itens de orcamento.
- Eventos, convites e custos de evento como infraestrutura.
- Importacoes CSV.
- Escopo por vendedor.
- Migration runner.

## Modulos parciais

- Dashboard: funcional e amplo, mas visualmente diferente do prototipo.
- Funil: funcional, com etapa extra de orcamento e visual menos aderente.
- Circulo Muno: infraestrutura boa, regra de negocio divergente.
- Rankings/extratos: funcionais, mas dependem de pontos divergentes.
- Sidebar/navegacao: permissao melhorada, visual/textos divergentes.
- Design visual e responsividade: identidade parcialmente preservada, sem screenshots finais.

## Modulos ausentes

- Tela dedicada de relatorios (`/relatorios`) com desempenho/tentativas como no HTML.
- Portal completo do especificador, corretamente tratado como etapa futura nesta fase.
- Regras nomeadas de conteudo/foto/post/case no Circulo.

## Divergencias criticas

1. Categorias do Circulo: HTML usa Traco/Materia/Forma/Icone; CRM usa Bronze/Prata/Ouro/Diamante.
2. Faixas do Circulo: HTML usa 0-49, 50-149, 150-299, 300+; CRM usa 0-499, 500-1499, 1500-2999, 3000+.
3. Regras de pontos: HTML usa orcamento 3/5/15, venda 2 por R$1.000 com teto 100 e eventos 5/7/10; CRM usa evento 50, reuniao 25 e orcamento aprovado 1%.
4. Estorno automatico: cancelamentos/ausencias posteriores nao demonstram reversao automatica dos pontos ja lancados.
5. Destino de pontuacao em convites: logica atual nao cobre todos os destinos do HTML.

## Divergencias visuais relevantes

- Sidebar sem icones e com largura/cor diferentes.
- Texto `CRM MunÃ³` e labels sem acentuacao em navegacao/titulos.
- Cards e paineis com radius/espacamento mais administrativos.
- Funil e dashboard menos proximos do visual original.
- Modais e microinteracoes do HTML nao foram reproduzidos como padrao.

## Erros de pontuacao encontrados

- Escala de pontuacao atual pode multiplicar pontos por 10 ou mais em relacao ao HTML.
- Orcamento aprovado percentual pode gerar centenas de pontos onde o HTML geraria poucos pontos fixos/por venda com teto.
- Reuniao realizada pontua no CRM, mas nao esta alinhada claramente com as regras finais do HTML.
- Presenca em evento pontua fixo, sem diferenciar leve/tecnico/premium.
- Pontos de eventos sao lancados para arquiteto e escritorio do arquiteto em alguns casos, divergindo da funcao de destino do HTML.

## Riscos tecnicos

- Ranking e extrato do Circulo podem ser tecnicamente consistentes, mas incorretos para o negocio.
- Cancelamentos posteriores podem deixar pontos validos indevidos.
- Leitura de CSV por caminho persistido deve ser limitada com `realpath` em etapa futura.
- Credenciais locais documentadas sao aceitaveis em dev, mas nao para producao.
- Falta teste automatizado de bypass de `vendedor_id`.

## Recomendacoes de correcao

1. Congelar homologacao do Circulo ate decidir regra oficial.
2. Alinhar categorias/faixas/pontos ao HTML ou documentar substituicao aprovada.
3. Implementar estornos automaticos append-only para reversoes.
4. Revisar destino de pontuacao de eventos por tipo de convidado.
5. Corrigir encoding/copy da sidebar e marca.
6. Criar relatorios se ainda fizerem parte do escopo.
7. Reforcar testes de escopo por vendedor e importacao.
8. Rodar QA visual com screenshots em ambiente com browser funcional.

## Ordem sugerida de ajustes

1. P0 - Regras/categorias do Circulo.
2. P0 - Estornos automaticos do Circulo.
3. P1 - Destino de pontuacao por convite.
4. P1 - Encoding/copy da sidebar.
5. P2 - Relatorios.
6. P2 - Ajustes visuais de sidebar/dashboard/funil.
7. P2 - Hardening de importacao.
8. P3 - Icones, microinteracoes e refinamentos responsivos.

## Resultado dos testes

- Docker build/up: sucesso.
- Migrations: sucesso, todas as migrations ate `028` ja aplicadas.
- PHP lint: sucesso.
- `git diff --check`: sucesso.
- Rotas minimas autenticadas: todas responderam HTTP 200 com admin.

## Conclusao

O CRM esta maduro como base operacional interna e respeita muito melhor seguranca/escopo do que o prototipo. A ressalva forte e o Circulo Muno: enquanto regras e categorias nao forem alinhadas, rankings e extratos nao devem ser usados como fonte final de pontuacao.

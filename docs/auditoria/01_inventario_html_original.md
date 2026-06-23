# 01 - Inventario do HTML original

Fonte principal: `docs/referencia/00__CRM_Muno_v9.html`.

Este inventario descreve o prototipo HTML/JS original. O prototipo e uma aplicacao client-side com estado em `localStorage`, colecoes em `S.*`, catalogo `PRODS`, funcoes de renderizacao por tela, modais internos e regras de pontuacao do Circulo Muno embutidas em JavaScript.

## Estrutura global

**Descricao**
Aplicacao single-page com sidebar fixa, topbar, telas alternadas por `screen`, cards, tabelas, funil/kanban, modais e formularios dinamicos.

**Campos**
`LSKEY`, `S`, `screen`, `editing`, filtros locais por tela, sequencial `S.seq`, timestamp `S.salvoEm`.

**Acoes**
Navegar entre telas, criar/editar/excluir registros locais, importar/exportar dados, abrir modais, aplicar filtros, resetar base local e salvar estado.

**Regras**
Dados vivem no navegador; relacoes sao feitas por ids locais; funcoes de normalizacao garantem arrays default e campos novos quando o schema evolui.

**Calculos**
KPIs do painel, totais de funil, totais de orcamento, custos de evento, pontos validos/expirados e rankings sao calculados no JS.

**Elementos visuais**
Sidebar escura de 216px, paleta creme/preto/mostarda/vinho/verde/petrol, cards arredondados, sombras suaves, botao pill, tabelas compactas, badges coloridos, kanban, modais em overlay e icones lineares/SVG.

**Dependencias**
HTML, CSS e JavaScript embutidos; fontes `Neue Machina`, `Stolzl`, `Archivo`, `Inter`; imagens/logos embutidos ou placeholders.

**Observacoes**
Nao ha backend, autenticacao real, banco, CSRF ou permissoes reais no prototipo.

## Dashboard / Painel

**Descricao**
Tela inicial com visao geral comercial, cards de indicadores, listas recentes e atalhos.

**Campos**
Contadores de vendedores, escritorios, arquitetos, clientes, negociacoes abertas/ganhas/perdidas, valor em funil, atividades pendentes, tentativas, reunioes, eventos, orcamentos, pontos do Circulo e importacoes.

**Acoes**
Abrir telas por cards/links, filtrar visualmente por listas, acessar funil e cadastros.

**Regras**
Indicadores sao derivados das colecoes locais e dependem de status/etapas.

**Calculos**
Soma de valores de negociacoes, contagem por etapa/status, atividades vencidas/pendentes, rankings do Circulo.

**Elementos visuais**
Metric cards com destaque numerico, cards em grid, acentos coloridos, layout responsivo com quebra de colunas.

**Dependencias**
`S.vendedores`, `S.escritorios`, `S.arquitetos`, `S.clientes`, `S.negociacoes`, `S.atividades`, `S.tentativas`, `S.reunioes`, `S.eventos`, `S.orcamentos`, `S.circuloLancamentos`.

**Observacoes**
E uma tela analitica e visual, mas sem persistencia server-side.

## Usuarios e permissoes

**Descricao**
O HTML original nao tem modulo completo de usuarios, login ou perfis com permissao real.

**Campos**
Nao ha colecao `S.usuarios` como fonte principal; o comportamento e implicitamente de usuario unico.

**Acoes**
Nao ha CRUD de usuarios nem troca de papel real.

**Regras**
Nao existe controle de acesso real.

**Calculos**
Nao aplicavel.

**Elementos visuais**
Nao ha tela dedicada.

**Dependencias**
Nenhuma.

**Observacoes**
Esse modulo depende de implementacao backend e foi naturalmente substituido no CRM atual.

## Vendedores

**Descricao**
Cadastro local de vendedores usado para carteira e filtros comerciais.

**Campos**
`id`, `nome`, `telefone`, `email`, `obs`, `criadaEm`, marcador local de ativo quando aplicavel.

**Acoes**
Criar, editar, remover/desativar, listar, vincular em escritorios, arquitetos, clientes, negociacoes, eventos e historico.

**Regras**
Vendedor e referencia de carteira; filtros do painel e relatorios dependem do vendedor associado.

**Calculos**
Contagem de registros por vendedor, desempenho por vendedor, funil por vendedor e tentativas por vendedor.

**Elementos visuais**
Tabela/lista compacta, formulario em modal, badges/indicadores de carteira.

**Dependencias**
`S.vendedores`, relacoes por `vendedorId`.

**Observacoes**
Sem escopo real; qualquer usuario do prototipo visualiza tudo.

## Escritorios

**Descricao**
Cadastro de escritorios de arquitetura, com dados comerciais e participacao no Circulo.

**Campos**
`id`, `nome`, `nomePrimeiro`, `sobrenome`, `telefone`, `email`, `instagram`, `site`, `endereco`, `cidade`, `uf`, `obs`, `categoriaArquiteto`, `pontos`, `cupons`, `criadaEm`, `vendedorId` em evolucoes do prototipo.

**Acoes**
Criar, editar, listar, abrir detalhe, relacionar arquitetos, criar atividades/tentativas/reunioes, convidar para eventos e consultar extrato.

**Regras**
Escritorio pode receber pontos diretos e tambem consolidar lancamentos de arquitetos vinculados em alguns calculos do prototipo.

**Calculos**
Pontuacao direta e indireta, categoria do Circulo, ranking por pontos validos, historico por vendedor.

**Elementos visuais**
Cards/listas, detalhe com blocos, badges de categoria e pontos.

**Dependencias**
`S.escritorios`, `S.arquitetos`, `S.atividades`, `S.tentativas`, `S.reunioes`, `S.convites`, `S.circuloLancamentos`.

**Observacoes**
O prototipo trata escritorio como entidade de relacionamento e tambem participante do Circulo.

## Especificadores / Arquitetos

**Descricao**
Cadastro de arquitetos/especificadores vinculados a escritorios e vendedores.

**Campos**
`id`, `nome`, `nomePrimeiro`, `sobrenome`, `cargo`, `escritorioId`, `vendedorId`, `telefone`, `email`, `instagram`, `cau`, `endereco`, `cidade`, `uf`, `obs`, `categoriaArquiteto`, `pontos`, `cupons`, `criadaEm`.

**Acoes**
Criar, editar, listar, abrir detalhe, criar cliente/negociacao/atividade/tentativa/reuniao, convidar para evento e consultar extrato do Circulo.

**Regras**
Arquiteto pode pontuar por orcamento, venda, evento e acoes manuais; pode pertencer a escritorio.

**Calculos**
Pontuacao valida/expirada, categoria, ranking, vinculo com escritorio e historico por vendedor.

**Elementos visuais**
Listas com escritorio/vendedor, detalhe com cards, badges e formularios em modal.

**Dependencias**
`S.arquitetos`, `S.escritorios`, `S.vendedores`, demais colecoes comerciais.

**Observacoes**
No prototipo, especificador nao tem portal autenticado separado.

## Clientes

**Descricao**
Cadastro de clientes finais relacionados a arquitetos e negociacoes.

**Campos**
`id`, `nome`, `arquitetoId`, `telefone`, `email`, `instagram`, `origem`, `endereco`, `cidade`, `uf`, `obs`, `vendedorId` por inferencia do arquiteto/carteira.

**Acoes**
Criar, editar, listar, abrir detalhe, iniciar negociacao e usar como destino de orcamento.

**Regras**
Cliente pode levar a pontuacao de evento ao arquiteto relacionado quando convidado/presente.

**Calculos**
Contagem por vendedor/arquiteto e vinculos com negociacoes/orcamentos.

**Elementos visuais**
Tabela/lista e modal de cadastro.

**Dependencias**
`S.clientes`, `S.arquitetos`, `S.negociacoes`, `S.orcamentos`, `S.convites`.

**Observacoes**
Cliente nao e participante direto do Circulo final; atua como ponte para arquiteto.

## Funil comercial

**Descricao**
Kanban de negociacoes por etapa.

**Campos**
`S.etapas` com `id/codigo/nome/ordem/ativo` em versoes evoluidas; fallback `ETAPAS` com prospeccao, proposta, negociacao e encerrada.

**Acoes**
Mover negociacao entre etapas, configurar etapas, abrir detalhe, ganhar/perder/reabrir.

**Regras**
Encerramento e etapa especial; status/resultado da negociacao altera cards e calculos.

**Calculos**
Quantidade e valor por etapa, probabilidade visual e totais do funil.

**Elementos visuais**
Kanban horizontal, colunas com cards, badges por etapa, cores de status.

**Dependencias**
`S.negociacoes`, `S.etapas`, clientes, arquitetos, vendedores.

**Observacoes**
O prototipo tem funil visual forte e edicao rapida.

## Negociacoes

**Descricao**
Oportunidades comerciais vinculadas a cliente, arquiteto, vendedor e etapa.

**Campos**
`id`, `titulo`, `clienteId`, `arquitetoId`, `vendedorId`, `valor`, `qualificacao`, `etapa`, `resultado`, `encerradaEm`, `criadaEm`, `descricao`, `orcamentoEmitido`, `orcamentoCategoria`, `dataOrcamento`.

**Acoes**
Criar, editar, mover etapa, ganhar, perder, reabrir, criar atividade/tentativa/reuniao/orcamento vinculado.

**Regras**
Valor pode ser sincronizado com ultimo orcamento ligado; orcamento emitido e venda geram pontuacao no Circulo no prototipo.

**Calculos**
Valor aberto, total por etapa, resultado por vendedor, pontuacao por orcamento/venda.

**Elementos visuais**
Formulario detalhado, tags de qualificacao, cards no funil e pagina de detalhe.

**Dependencias**
`S.negociacoes`, `S.clientes`, `S.arquitetos`, `S.vendedores`, `S.orcamentos`.

**Observacoes**
O prototipo usa status comerciais mais simples que o CRM persistente.

## Atividades / tarefas

**Descricao**
Tarefas e interacoes comerciais leves.

**Campos**
`id`, `entTipo`, `entId`, `tipo`, `status`, `data`, `descricao`, `criadaEm`, `arquitetoId` quando a tarefa parte de escritorio.

**Acoes**
Criar, editar, concluir, cancelar/remover, filtrar por status/tipo/entidade.

**Regras**
Tipos finais tendem a excluir reuniao/visita/evento da lista de tarefas comuns, por existirem modulos especificos.

**Calculos**
Pendentes, realizadas, vencidas e proximas atividades.

**Elementos visuais**
Lista/tabela, badges de status e formularios compactos.

**Dependencias**
Entidades comerciais e `S.atividades`.

**Observacoes**
E uma agenda simples sem notificacao real.

## Tentativas de reuniao

**Descricao**
Registro de contatos para marcar reuniao.

**Campos**
`id`, `entTipo`, `entId`, `arquitetoId`, `dataTentativa`, `meio`, `resposta`, `dataResposta`, `justificativa`, `reuniaoData`, `reuniaoCriada`, `reuniaoId`, `reuniaoRealizada`, `tipoReuniao`, `assuntoReuniao`, `conteudoReuniao`, `reuniaoLocal`, `obsReuniao`.

**Acoes**
Registrar tentativa, atualizar resposta, converter tentativa positiva em reuniao, marcar reuniao realizada.

**Regras**
Meios: whatsapp, telefone, email, evento, presencial, outro. Respostas: pendente, positiva, negativa.

**Calculos**
Contagem por meio, resposta, vendedor e periodo.

**Elementos visuais**
Tabela/lista responsiva, badges de resposta, modal de conversao.

**Dependencias**
`S.tentativas`, entidades comerciais, `S.reunioes`.

**Observacoes**
E uma funcionalidade distinta de reunioes realizadas.

## Reunioes

**Descricao**
Agenda e registro de reunioes comerciais.

**Campos**
`id`, `entTipo`, `entId`, `tentativaId`, `data`, `tipo`, `titulo`, `conteudo`, `obs`, `local`, `status`/`realizada`.

**Acoes**
Criar, editar, marcar realizada, consultar historico e vincular a tentativa/negociacao.

**Regras**
Tipos: apresentacao, tecnica, orcamento, obra, relacionamento, outro.

**Calculos**
Agendadas, realizadas, por vendedor e por entidade.

**Elementos visuais**
Cards/listas, detalhe com resumo e badges.

**Dependencias**
`S.reunioes`, `S.tentativas`, entidades comerciais.

**Observacoes**
No HTML, reuniao realizada aparece no fluxo, mas a pontuacao principal documentada do Circulo se concentra em eventos, orcamentos, vendas e conteudo.

## Historico comercial

**Descricao**
Timeline local de eventos comerciais e historico de carteira/vendedores.

**Campos**
`S.historicoVendedores`: `id`, `entTipo`, `entId`, `vendedorNome`, `periodo`, `obs`; eventos derivados de outras colecoes.

**Acoes**
Consultar historico por entidade, registrar observacoes e mudancas relevantes.

**Regras**
Historico representa eventos append-like no prototipo, embora localmente possa ser alterado pelo usuario.

**Calculos**
Filtros por entidade, vendedor e periodo.

**Elementos visuais**
Timeline/lista com datas e descricoes.

**Dependencias**
Todas as colecoes comerciais.

**Observacoes**
Nao ha imutabilidade real no localStorage.

## Produtos

**Descricao**
Catalogo de produtos usado em orcamentos.

**Campos**
`PRODS`: `sku`, `descricao`, `grupo`, `preco`, `pecas_m2`, `peso`.

**Acoes**
Selecionar produto em item de orcamento e preencher preco/dados auxiliares.

**Regras**
Catalogo e estatico no JS.

**Calculos**
Valor por item, metro quadrado/quantidade e total de orcamento.

**Elementos visuais**
Busca/seletor de produto e linhas de itens.

**Dependencias**
`PRODS`, `S.orcamentos`.

**Observacoes**
Nao ha CRUD real no prototipo.

## Orcamentos comerciais

**Descricao**
Modulo de orcamentos comerciais vinculados a negociacao/cliente/arquiteto.

**Campos**
`id`, `num`, `data`, `val`, `vend`, `negociacaoId`, `clienteId`, `arquitetoId`, `cli`, `doc`, `tel`, `mail`, `arq`, `end`, `cep`, `cid`, `uf`, `itens`, `dtipo`, `desc`, `ftipo`, `frete`, `pgto`, `pgtoCond`, `obs`, `obsi`, `status`, `vendaEm`.

**Acoes**
Criar, editar, duplicar, marcar venda/aprovado, imprimir/exportar visualmente, vincular negociacao.

**Regras**
Status principais: aberto e venda; venda influencia pontuacao.

**Calculos**
Subtotal, desconto, frete e total; valor de venda para pontos.

**Elementos visuais**
Formulario com itens, totais e layout comercial.

**Dependencias**
`S.orcamentos`, `PRODS`, `S.negociacoes`, clientes/arquitetos.

**Observacoes**
O prototipo tem experiencia de orcamento mais visual, mas sem validacao backend.

## Itens de orcamento

**Descricao**
Linhas internas do orcamento.

**Campos**
Produto/SKU, descricao, grupo, quantidade, m2, preco, desconto, total e observacoes por item.

**Acoes**
Adicionar, editar, remover e recalcular.

**Regras**
Cada item usa snapshot do produto selecionado.

**Calculos**
Total por linha e total geral.

**Elementos visuais**
Tabela de itens com campos numericos.

**Dependencias**
`S.orcamentos[].itens`, `PRODS`.

**Observacoes**
Calculo no cliente.

## Eventos

**Descricao**
Planejamento de eventos de relacionamento/especificacao.

**Campos**
`id`, `nome`, `data`, `statusEvento`, `categoriaEvento`, `camada`, `tipoEvento`, `orcamentoLimite`, `publico`, `local`, `objetivo`, `checklist`, `obs`.

**Acoes**
Criar, editar, listar, abrir detalhe, gerenciar convites e orcamentos/custos.

**Regras**
Categorias e camadas influenciam pontuacao; status inclui aguardando/planejamento/agendado/finalizado/encerrado conforme evolucao.

**Calculos**
Orcamento previsto/fechado, presencas, convites e pontos por evento.

**Elementos visuais**
Cards/listas de evento, badges de status/camada, detalhe com abas/secoes.

**Dependencias**
`S.eventos`, `S.convites`, `S.eventoOrcamentos`, Circulo.

**Observacoes**
O prototipo define categorias como cafe_atelie, portas_abertas, atelie_vivo, industria_aberta, muno_talks, circuito_design, celebra_muno e outro.

## Convites de evento

**Descricao**
Gestao de convidados e presenca.

**Campos**
`id`, `eventoId`, `entTipo`, `entId`, `respostaConvite`, `presencaEvento`, `status`, `obs`, `criadaEm`.

**Acoes**
Convidar, confirmar/recusar, registrar compareceu/nao compareceu, editar observacoes.

**Regras**
Presenca confirmada gera pontuacao para arquiteto, escritorio ou arquiteto do cliente conforme destino.

**Calculos**
Total de convidados, confirmados, presencas e pontos por evento.

**Elementos visuais**
Tabela de convidados, badges de resposta/presenca.

**Dependencias**
`S.convites`, `S.eventos`, entidades comerciais, Circulo.

**Observacoes**
Cliente convidado pontua o arquiteto relacionado.

## Custos/orcamentos de evento

**Descricao**
Planejamento financeiro do evento.

**Campos**
`id`, `eventoId`, `categoria`, `fornecedor`, `produto`, `quantidade`, `valor`, `status`, `obs`.

**Acoes**
Criar, editar, marcar status e somar custos.

**Regras**
Nas evolucoes do HTML, status cotado/fechado determinam o que entra como custo fechado.

**Calculos**
Soma por evento e por status/categoria.

**Elementos visuais**
Tabela de custos e resumo financeiro.

**Dependencias**
`S.eventoOrcamentos`, `S.eventos`.

**Observacoes**
E um orcamento simples de evento, nao uma contabilidade.

## Circulo Muno

**Descricao**
Programa de pontos para arquitetos e escritorios, com extrato, ranking, categorias e lancamentos manuais/automaticos.

**Campos**
`S.circuloLancamentos`: `id`, `entTipo`, `entId`, `regra`, `grupo`, `descricao`, `pontos`, `data`, `venceEm`, `origem`, `obs`, `auto`, `sourceKey`, `criadaEm`.

**Acoes**
Consultar dashboard/ranking/extrato, criar lancamento manual, excluir manual, recalcular automaticos por fontes do CRM local.

**Regras**
Categorias: Traco 0-49, Materia 50-149, Forma 150-299, Icone 300+. Pontos vencem em 12 meses. Lancamentos automaticos usam `sourceKey` para evitar duplicidade.

**Calculos**
Pontos validos, expirados em 30 dias, expirados, categoria, ranking geral/arquitetos/escritorios, consolidacao de escritorio com arquitetos quando aplicavel.

**Elementos visuais**
Dashboard do Circulo, extratos, rankings, badges de categoria e pontos.

**Dependencias**
Eventos, convites, negociacoes, orcamentos, arquitetos e escritorios.

**Observacoes**
E a area com regras mais especificas do prototipo e a mais sensivel para aderencia.

## Regras de pontuacao

**Descricao**
Conjunto de regras fixas embutidas no JS.

**Campos**
Regras com codigo, grupo, label, pontos, origem e validade.

**Acoes**
Gerar creditos automaticos e lancamentos manuais.

**Regras**
Orcamento gerado/emitido: 3 pts. Orcamento acima de R$ 20 mil: 5 pts. Orcamento acima de R$ 50 mil: 15 pts. Venda: 2 pts a cada R$ 1.000 vendidos, teto 100 pts. Evento leve: 5 pts. Evento tecnico: 7 pts. Evento premium: 10 pts. Foto simples: 5 pts. Foto profissional: 10 pts. Post marcando: 5 pts. Post colaborativo: 10 pts. Video/case: 10 pts.

**Calculos**
Validade de 12 meses por `vence12m(data)`, pontos validos se `venceEm >= hoje`, pontos a vencer em 30 dias, ranking por pontos validos.

**Elementos visuais**
Badges por regra, grupos e extrato.

**Dependencias**
`CIRCULO_REGRAS`, eventos, orcamentos, vendas e conteudo manual.

**Observacoes**
Essa regra difere materialmente da seed atual do CRM.

## Rankings e extratos

**Descricao**
Classificacao e detalhamento do Circulo.

**Campos**
Participante, tipo, pontos total/validos/expirados, categoria, ultimos lancamentos.

**Acoes**
Filtrar ranking, abrir extrato de participante.

**Regras**
Ordenacao por pontos validos e desempate por total/nome.

**Calculos**
Pontuacao por entidade e consolidacao de escritorio.

**Elementos visuais**
Tabelas ranqueadas, medalhas/badges, cards de resumo.

**Dependencias**
`S.circuloLancamentos`, entidades.

**Observacoes**
Ranking e extrato sao centrais para auditoria do admin.

## Importacoes

**Descricao**
O prototipo traz importacao/exportacao local e recursos de massa em evolucoes.

**Campos**
JSON/CSV local, dados das colecoes e templates visuais.

**Acoes**
Exportar backup, importar dados e/ou planilhas locais, validar visualmente.

**Regras**
Sem controle de permissao ou armazenamento protegido.

**Calculos**
Contagem de registros importados/ignorados conforme implementacao visual.

**Elementos visuais**
Botoes de import/export e feedback em modal/toast.

**Dependencias**
Todas as colecoes.

**Observacoes**
E menos robusto que uma importacao server-side.

## Sidebar / navegacao

**Descricao**
Menu lateral fixo com telas principais e icones.

**Campos**
Itens de menu para painel, funil, escritorio, arquiteto, cliente, vendedor, dados, eventos, circulo, relatorios e orcamentos conforme patches do HTML.

**Acoes**
Trocar tela e destacar item ativo.

**Regras**
Todos os itens ficam disponiveis ao usuario unico.

**Calculos**
Nao aplicavel.

**Elementos visuais**
Sidebar 216px, fundo `--ink`, logo/brand, links com icones lineares e estado ativo.

**Dependencias**
CSS e funcoes de renderizacao.

**Observacoes**
Nao ha ocultacao por permissao.

## Design visual

**Descricao**
Identidade visual sofisticada, editorial e compacta para CRM.

**Campos**
Variaveis CSS: `--cream`, `--ink`, `--mustard`, `--wine`, `--green`, `--petrol`, `--orange`, `--coral`, `--teal`, `--mint`, `--taupe`, `--gray`, `--bg`, `--paper`, `--line`, `--sh`, `--disp`, `--body`, `--r`, `--r-lg`.

**Acoes**
Hover/focus em botoes, links, cards e controles.

**Regras**
Cards grandes com radius 20/28, botoes pill, sombras suaves, cores de status consistentes, tipografia display em titulos.

**Calculos**
Nao aplicavel.

**Elementos visuais**
Paleta Muno, gradientes discretos, sombras, bordas finas, tabelas, kanban, badges, formularios e modais.

**Dependencias**
CSS embutido e fontes.

**Observacoes**
O design e parte relevante da referencia, nao apenas decoracao.

## Responsividade

**Descricao**
Layout se adapta em breakpoints para tablets e mobile.

**Campos**
Media queries em torno de 980px, 900px, 860px, 820px e 640px.

**Acoes**
Grid colapsa, tabelas passam a overflow, formularios quebram colunas, sidebar/topbar simplificam.

**Regras**
Evitar overflow em modais, cards e tabelas.

**Calculos**
Nao aplicavel.

**Elementos visuais**
Grids responsivos, modais com max-width, tabelas scrollaveis.

**Dependencias**
CSS.

**Observacoes**
Nao ha teste automatizado de responsividade no prototipo.

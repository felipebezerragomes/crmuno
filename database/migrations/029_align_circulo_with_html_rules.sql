ALTER TABLE circulo_regras
    MODIFY COLUMN origem ENUM(
        'manual',
        'evento_presenca',
        'reuniao_realizada',
        'orcamento_aprovado',
        'negociacao_ganha',
        'ajuste',
        'orcamento_emitido',
        'venda_realizada',
        'conteudo'
    ) NOT NULL;

ALTER TABLE circulo_lancamentos
    MODIFY COLUMN origem ENUM(
        'manual',
        'evento_presenca',
        'reuniao_realizada',
        'orcamento_aprovado',
        'negociacao_ganha',
        'ajuste',
        'orcamento_emitido',
        'venda_realizada',
        'conteudo'
    ) NOT NULL;

UPDATE circulo_categorias
SET ativo = 0
WHERE codigo IN ('bronze', 'prata', 'ouro', 'diamante');

INSERT INTO circulo_categorias
    (codigo, nome, descricao, pontos_minimos, pontos_maximos, ordem, beneficios, ativo)
VALUES
    ('traco', 'Traço', 'Categoria inicial do Círculo Munó: 0 a 49 pontos válidos.', 0, 49, 1, NULL, 1),
    ('materia', 'Matéria', 'Categoria do Círculo Munó: 50 a 149 pontos válidos.', 50, 149, 2, NULL, 1),
    ('forma', 'Forma', 'Categoria do Círculo Munó: 150 a 299 pontos válidos.', 150, 299, 3, NULL, 1),
    ('icone', 'Ícone', 'Categoria topo do Círculo Munó: 300 pontos válidos ou mais.', 300, NULL, 4, NULL, 1)
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    descricao = VALUES(descricao),
    pontos_minimos = VALUES(pontos_minimos),
    pontos_maximos = VALUES(pontos_maximos),
    ordem = VALUES(ordem),
    beneficios = VALUES(beneficios),
    ativo = VALUES(ativo);

UPDATE circulo_regras
SET automatico = 0,
    ativo = 0
WHERE codigo IN (
    'evento_presenca_arquiteto',
    'reuniao_realizada_arquiteto',
    'orcamento_aprovado_arquiteto'
);

INSERT INTO circulo_regras
    (codigo, nome, descricao, origem, entidade_tipo, tipo_pontuacao, pontos, percentual_valor, validade_dias, automatico, ativo)
VALUES
    ('orcamento_emitido', 'Orçamento emitido', 'Crédito automático ao enviar/emitir orçamento.', 'orcamento_emitido', 'arquiteto', 'fixa', 3, NULL, 365, 1, 1),
    ('orcamento_acima_20k', 'Orçamento acima de R$ 20 mil', 'Crédito automático cumulativo para orçamento acima de R$ 20.000 conforme HTML original.', 'orcamento_emitido', 'arquiteto', 'fixa', 5, NULL, 365, 1, 1),
    ('orcamento_acima_50k', 'Orçamento acima de R$ 50 mil', 'Crédito automático cumulativo para orçamento acima de R$ 50.000 conforme HTML original.', 'orcamento_emitido', 'arquiteto', 'fixa', 15, NULL, 365, 1, 1),
    ('venda_realizada', 'Venda realizada', 'Crédito automático de 2 pontos a cada R$ 1.000 vendidos, com teto de 100 pontos.', 'venda_realizada', 'arquiteto', 'fixa', 2, NULL, 365, 1, 1),
    ('evento_leve', 'Evento leve / Traço', 'Crédito automático por presença em evento leve.', 'evento_presenca', 'ambos', 'fixa', 5, NULL, 365, 1, 1),
    ('evento_tecnico', 'Evento técnico ou experiência', 'Crédito automático por presença em evento técnico ou experiência.', 'evento_presenca', 'ambos', 'fixa', 7, NULL, 365, 1, 1),
    ('evento_premium', 'Evento premium ou estratégico', 'Crédito automático por presença em evento premium ou estratégico.', 'evento_presenca', 'ambos', 'fixa', 10, NULL, 365, 1, 1),
    ('foto_simples', 'Foto simples de obra', 'Lançamento manual nomeado para foto simples de obra.', 'manual', 'ambos', 'fixa', 5, NULL, 365, 0, 1),
    ('foto_profissional', 'Foto profissional de obra', 'Lançamento manual nomeado para foto profissional de obra.', 'manual', 'ambos', 'fixa', 10, NULL, 365, 0, 1),
    ('post_marcando', 'Post marcando a Munó', 'Lançamento manual nomeado para post marcando a Munó.', 'manual', 'ambos', 'fixa', 5, NULL, 365, 0, 1),
    ('post_colaborativo', 'Post colaborativo aprovado', 'Lançamento manual nomeado para post colaborativo aprovado.', 'manual', 'ambos', 'fixa', 10, NULL, 365, 0, 1),
    ('video_case', 'Vídeo, depoimento ou case', 'Lançamento manual nomeado para vídeo, depoimento ou case.', 'manual', 'ambos', 'fixa', 10, NULL, 365, 0, 1),
    ('ajuste_manual', 'Ajuste manual', 'Regra opcional para lançamentos manuais administrativos sem vencimento obrigatório.', 'manual', 'ambos', 'fixa', 0, NULL, NULL, 0, 1)
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    descricao = VALUES(descricao),
    origem = VALUES(origem),
    entidade_tipo = VALUES(entidade_tipo),
    tipo_pontuacao = VALUES(tipo_pontuacao),
    pontos = VALUES(pontos),
    percentual_valor = VALUES(percentual_valor),
    validade_dias = VALUES(validade_dias),
    automatico = VALUES(automatico),
    ativo = VALUES(ativo);

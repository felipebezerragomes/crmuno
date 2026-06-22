CREATE TABLE IF NOT EXISTS circulo_regras (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(100) NOT NULL,
    nome VARCHAR(160) NOT NULL,
    descricao TEXT NULL,
    origem ENUM('manual', 'evento_presenca', 'reuniao_realizada', 'orcamento_aprovado', 'negociacao_ganha', 'ajuste') NOT NULL,
    entidade_tipo ENUM('arquiteto', 'escritorio', 'ambos') NOT NULL,
    tipo_pontuacao ENUM('fixa', 'percentual_valor') NOT NULL DEFAULT 'fixa',
    pontos INT NOT NULL DEFAULT 0,
    percentual_valor DECIMAL(8,4) NULL,
    validade_dias INT NULL,
    automatico TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    UNIQUE KEY circulo_regras_codigo_unique (codigo),
    KEY circulo_regras_origem_index (origem),
    KEY circulo_regras_entidade_tipo_index (entidade_tipo),
    KEY circulo_regras_automatico_ativo_index (automatico, ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO circulo_regras
    (codigo, nome, descricao, origem, entidade_tipo, tipo_pontuacao, pontos, percentual_valor, validade_dias, automatico, ativo)
VALUES
    ('evento_presenca_arquiteto', 'Presenca em evento', 'Credito automatico por presenca confirmada em evento.', 'evento_presenca', 'arquiteto', 'fixa', 50, NULL, 365, 1, 1),
    ('reuniao_realizada_arquiteto', 'Reuniao realizada', 'Credito automatico por reuniao realizada.', 'reuniao_realizada', 'arquiteto', 'fixa', 25, NULL, 365, 1, 1),
    ('orcamento_aprovado_arquiteto', 'Orcamento aprovado', 'Credito automatico percentual sobre o total aprovado.', 'orcamento_aprovado', 'arquiteto', 'percentual_valor', 0, 1.0000, 365, 1, 1),
    ('ajuste_manual', 'Ajuste manual', 'Regra opcional para lancamentos manuais administrativos.', 'manual', 'ambos', 'fixa', 0, NULL, NULL, 0, 1)
ON DUPLICATE KEY UPDATE codigo = VALUES(codigo);

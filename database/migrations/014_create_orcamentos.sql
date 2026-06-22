CREATE TABLE IF NOT EXISTS orcamentos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(40) NOT NULL,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    arquiteto_id BIGINT UNSIGNED NULL,
    escritorio_id BIGINT UNSIGNED NULL,
    negociacao_id BIGINT UNSIGNED NULL,
    status ENUM('rascunho', 'enviado', 'aprovado', 'recusado', 'cancelado') NOT NULL DEFAULT 'rascunho',
    data_orcamento DATE NOT NULL,
    valido_ate DATE NULL,
    titulo VARCHAR(180) NULL,
    observacoes TEXT NULL,
    condicoes_pagamento TEXT NULL,
    prazo_entrega VARCHAR(160) NULL,
    frete_tipo ENUM('nenhum', 'cif', 'fob', 'valor') NOT NULL DEFAULT 'nenhum',
    frete_valor DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    desconto_tipo ENUM('nenhum', 'percentual', 'valor') NOT NULL DEFAULT 'nenhum',
    desconto_valor DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    desconto_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    aprovado_em DATETIME NULL,
    recusado_em DATETIME NULL,
    cancelado_em DATETIME NULL,
    enviado_em DATETIME NULL,
    motivo_recusa VARCHAR(255) NULL,
    criado_por BIGINT UNSIGNED NULL,
    atualizado_por BIGINT UNSIGNED NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    UNIQUE KEY orcamentos_numero_unique (numero),
    KEY orcamentos_vendedor_id_index (vendedor_id),
    KEY orcamentos_cliente_id_index (cliente_id),
    KEY orcamentos_arquiteto_id_index (arquiteto_id),
    KEY orcamentos_escritorio_id_index (escritorio_id),
    KEY orcamentos_negociacao_id_index (negociacao_id),
    KEY orcamentos_status_index (status),
    KEY orcamentos_data_orcamento_index (data_orcamento),
    KEY orcamentos_ativo_index (ativo),
    KEY orcamentos_deletado_em_index (deletado_em),
    CONSTRAINT orcamentos_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT,
    CONSTRAINT orcamentos_cliente_id_foreign
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE RESTRICT,
    CONSTRAINT orcamentos_arquiteto_id_foreign
        FOREIGN KEY (arquiteto_id) REFERENCES arquitetos(id)
        ON DELETE SET NULL,
    CONSTRAINT orcamentos_escritorio_id_foreign
        FOREIGN KEY (escritorio_id) REFERENCES escritorios(id)
        ON DELETE SET NULL,
    CONSTRAINT orcamentos_negociacao_id_foreign
        FOREIGN KEY (negociacao_id) REFERENCES negociacoes(id)
        ON DELETE SET NULL,
    CONSTRAINT orcamentos_criado_por_foreign
        FOREIGN KEY (criado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT orcamentos_atualizado_por_foreign
        FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

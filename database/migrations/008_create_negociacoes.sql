CREATE TABLE IF NOT EXISTS negociacoes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    cliente_id BIGINT UNSIGNED NOT NULL,
    arquiteto_id BIGINT UNSIGNED NULL,
    escritorio_id BIGINT UNSIGNED NULL,
    etapa_id BIGINT UNSIGNED NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    valor_estimado DECIMAL(12,2) NULL,
    probabilidade TINYINT UNSIGNED NOT NULL DEFAULT 0,
    origem VARCHAR(120) NULL,
    temperatura ENUM('fria', 'morna', 'quente') NOT NULL DEFAULT 'morna',
    status ENUM('aberta', 'ganha', 'perdida') NOT NULL DEFAULT 'aberta',
    resultado VARCHAR(120) NULL,
    motivo_perda VARCHAR(255) NULL,
    data_abertura DATE NOT NULL,
    data_previsao_fechamento DATE NULL,
    encerrada_em DATETIME NULL,
    criado_por BIGINT UNSIGNED NULL,
    atualizado_por BIGINT UNSIGNED NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY negociacoes_vendedor_id_index (vendedor_id),
    KEY negociacoes_cliente_id_index (cliente_id),
    KEY negociacoes_arquiteto_id_index (arquiteto_id),
    KEY negociacoes_escritorio_id_index (escritorio_id),
    KEY negociacoes_etapa_id_index (etapa_id),
    KEY negociacoes_status_index (status),
    KEY negociacoes_ativo_index (ativo),
    KEY negociacoes_data_previsao_index (data_previsao_fechamento),
    KEY negociacoes_deletado_em_index (deletado_em),
    CONSTRAINT negociacoes_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT,
    CONSTRAINT negociacoes_cliente_id_foreign
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE RESTRICT,
    CONSTRAINT negociacoes_arquiteto_id_foreign
        FOREIGN KEY (arquiteto_id) REFERENCES arquitetos(id)
        ON DELETE SET NULL,
    CONSTRAINT negociacoes_escritorio_id_foreign
        FOREIGN KEY (escritorio_id) REFERENCES escritorios(id)
        ON DELETE SET NULL,
    CONSTRAINT negociacoes_etapa_id_foreign
        FOREIGN KEY (etapa_id) REFERENCES funil_etapas(id)
        ON DELETE RESTRICT,
    CONSTRAINT negociacoes_criado_por_foreign
        FOREIGN KEY (criado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT negociacoes_atualizado_por_foreign
        FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

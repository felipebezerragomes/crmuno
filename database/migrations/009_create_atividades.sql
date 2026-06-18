CREATE TABLE IF NOT EXISTS atividades (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NULL,
    negociacao_id BIGINT UNSIGNED NULL,
    cliente_id BIGINT UNSIGNED NULL,
    arquiteto_id BIGINT UNSIGNED NULL,
    escritorio_id BIGINT UNSIGNED NULL,
    entidade_tipo VARCHAR(60) NULL,
    entidade_id BIGINT UNSIGNED NULL,
    tipo ENUM('tarefa', 'ligacao', 'whatsapp', 'email', 'follow_up', 'visita', 'outro') NOT NULL DEFAULT 'tarefa',
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    prioridade ENUM('baixa', 'media', 'alta') NOT NULL DEFAULT 'media',
    status ENUM('pendente', 'realizada', 'cancelada') NOT NULL DEFAULT 'pendente',
    data_prevista DATETIME NULL,
    data_realizada DATETIME NULL,
    criado_por BIGINT UNSIGNED NULL,
    atualizado_por BIGINT UNSIGNED NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY atividades_vendedor_id_index (vendedor_id),
    KEY atividades_usuario_id_index (usuario_id),
    KEY atividades_negociacao_id_index (negociacao_id),
    KEY atividades_cliente_id_index (cliente_id),
    KEY atividades_arquiteto_id_index (arquiteto_id),
    KEY atividades_escritorio_id_index (escritorio_id),
    KEY atividades_entidade_index (entidade_tipo, entidade_id),
    KEY atividades_status_index (status),
    KEY atividades_data_prevista_index (data_prevista),
    KEY atividades_ativo_index (ativo),
    KEY atividades_deletado_em_index (deletado_em),
    CONSTRAINT atividades_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT,
    CONSTRAINT atividades_usuario_id_foreign
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT atividades_negociacao_id_foreign
        FOREIGN KEY (negociacao_id) REFERENCES negociacoes(id)
        ON DELETE SET NULL,
    CONSTRAINT atividades_cliente_id_foreign
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE SET NULL,
    CONSTRAINT atividades_arquiteto_id_foreign
        FOREIGN KEY (arquiteto_id) REFERENCES arquitetos(id)
        ON DELETE SET NULL,
    CONSTRAINT atividades_escritorio_id_foreign
        FOREIGN KEY (escritorio_id) REFERENCES escritorios(id)
        ON DELETE SET NULL,
    CONSTRAINT atividades_criado_por_foreign
        FOREIGN KEY (criado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT atividades_atualizado_por_foreign
        FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

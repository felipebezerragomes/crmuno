CREATE TABLE IF NOT EXISTS reunioes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NULL,
    negociacao_id BIGINT UNSIGNED NULL,
    cliente_id BIGINT UNSIGNED NULL,
    arquiteto_id BIGINT UNSIGNED NULL,
    escritorio_id BIGINT UNSIGNED NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    formato ENUM('presencial', 'online', 'telefone') NOT NULL DEFAULT 'presencial',
    local VARCHAR(180) NULL,
    link VARCHAR(255) NULL,
    data_reuniao DATETIME NOT NULL,
    data_fim DATETIME NULL,
    status ENUM('agendada', 'realizada', 'cancelada', 'remarcada') NOT NULL DEFAULT 'agendada',
    resumo TEXT NULL,
    proximos_passos TEXT NULL,
    resultado ENUM('pendente', 'produtiva', 'sem_avanco', 'reagendar', 'oportunidade', 'outro') NOT NULL DEFAULT 'pendente',
    criado_por BIGINT UNSIGNED NULL,
    atualizado_por BIGINT UNSIGNED NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY reunioes_vendedor_id_index (vendedor_id),
    KEY reunioes_usuario_id_index (usuario_id),
    KEY reunioes_negociacao_id_index (negociacao_id),
    KEY reunioes_cliente_id_index (cliente_id),
    KEY reunioes_arquiteto_id_index (arquiteto_id),
    KEY reunioes_escritorio_id_index (escritorio_id),
    KEY reunioes_data_reuniao_index (data_reuniao),
    KEY reunioes_status_index (status),
    KEY reunioes_ativo_index (ativo),
    KEY reunioes_deletado_em_index (deletado_em),
    CONSTRAINT reunioes_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT,
    CONSTRAINT reunioes_usuario_id_foreign
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT reunioes_negociacao_id_foreign
        FOREIGN KEY (negociacao_id) REFERENCES negociacoes(id)
        ON DELETE SET NULL,
    CONSTRAINT reunioes_cliente_id_foreign
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE SET NULL,
    CONSTRAINT reunioes_arquiteto_id_foreign
        FOREIGN KEY (arquiteto_id) REFERENCES arquitetos(id)
        ON DELETE SET NULL,
    CONSTRAINT reunioes_escritorio_id_foreign
        FOREIGN KEY (escritorio_id) REFERENCES escritorios(id)
        ON DELETE SET NULL,
    CONSTRAINT reunioes_criado_por_foreign
        FOREIGN KEY (criado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT reunioes_atualizado_por_foreign
        FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

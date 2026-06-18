CREATE TABLE IF NOT EXISTS tentativas_reuniao (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NULL,
    negociacao_id BIGINT UNSIGNED NULL,
    cliente_id BIGINT UNSIGNED NULL,
    arquiteto_id BIGINT UNSIGNED NULL,
    escritorio_id BIGINT UNSIGNED NULL,
    entidade_tipo VARCHAR(60) NULL,
    entidade_id BIGINT UNSIGNED NULL,
    meio ENUM('whatsapp', 'telefone', 'email', 'presencial', 'outro') NOT NULL,
    objetivo VARCHAR(180) NULL,
    data_tentativa DATETIME NOT NULL,
    resposta ENUM('sem_resposta', 'aceitou', 'recusou', 'remarcar', 'outro') NOT NULL DEFAULT 'sem_resposta',
    observacoes TEXT NULL,
    gerou_reuniao TINYINT(1) NOT NULL DEFAULT 0,
    reuniao_id BIGINT UNSIGNED NULL,
    criado_por BIGINT UNSIGNED NULL,
    atualizado_por BIGINT UNSIGNED NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY tentativas_vendedor_id_index (vendedor_id),
    KEY tentativas_usuario_id_index (usuario_id),
    KEY tentativas_negociacao_id_index (negociacao_id),
    KEY tentativas_cliente_id_index (cliente_id),
    KEY tentativas_arquiteto_id_index (arquiteto_id),
    KEY tentativas_escritorio_id_index (escritorio_id),
    KEY tentativas_entidade_index (entidade_tipo, entidade_id),
    KEY tentativas_reuniao_id_index (reuniao_id),
    KEY tentativas_data_tentativa_index (data_tentativa),
    KEY tentativas_ativo_index (ativo),
    KEY tentativas_deletado_em_index (deletado_em),
    CONSTRAINT tentativas_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT,
    CONSTRAINT tentativas_usuario_id_foreign
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT tentativas_negociacao_id_foreign
        FOREIGN KEY (negociacao_id) REFERENCES negociacoes(id)
        ON DELETE SET NULL,
    CONSTRAINT tentativas_cliente_id_foreign
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE SET NULL,
    CONSTRAINT tentativas_arquiteto_id_foreign
        FOREIGN KEY (arquiteto_id) REFERENCES arquitetos(id)
        ON DELETE SET NULL,
    CONSTRAINT tentativas_escritorio_id_foreign
        FOREIGN KEY (escritorio_id) REFERENCES escritorios(id)
        ON DELETE SET NULL,
    CONSTRAINT tentativas_criado_por_foreign
        FOREIGN KEY (criado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT tentativas_atualizado_por_foreign
        FOREIGN KEY (atualizado_por) REFERENCES usuarios(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS historico_comercial (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NULL,
    negociacao_id BIGINT UNSIGNED NULL,
    cliente_id BIGINT UNSIGNED NULL,
    arquiteto_id BIGINT UNSIGNED NULL,
    escritorio_id BIGINT UNSIGNED NULL,
    entidade_tipo VARCHAR(60) NULL,
    entidade_id BIGINT UNSIGNED NULL,
    tipo_evento ENUM(
        'atividade_criada',
        'atividade_realizada',
        'atividade_cancelada',
        'tentativa_reuniao',
        'reuniao_agendada',
        'reuniao_realizada',
        'reuniao_cancelada',
        'negociacao_criada',
        'negociacao_atualizada',
        'etapa_alterada',
        'negociacao_ganha',
        'negociacao_perdida',
        'negociacao_reaberta',
        'observacao',
        'sistema'
    ) NOT NULL,
    titulo VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    dados_antes LONGTEXT NULL,
    dados_depois LONGTEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY historico_vendedor_id_index (vendedor_id),
    KEY historico_usuario_id_index (usuario_id),
    KEY historico_negociacao_id_index (negociacao_id),
    KEY historico_cliente_id_index (cliente_id),
    KEY historico_arquiteto_id_index (arquiteto_id),
    KEY historico_escritorio_id_index (escritorio_id),
    KEY historico_entidade_index (entidade_tipo, entidade_id),
    KEY historico_tipo_evento_index (tipo_evento),
    KEY historico_criado_em_index (criado_em),
    CONSTRAINT historico_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT,
    CONSTRAINT historico_usuario_id_foreign
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE SET NULL,
    CONSTRAINT historico_negociacao_id_foreign
        FOREIGN KEY (negociacao_id) REFERENCES negociacoes(id)
        ON DELETE SET NULL,
    CONSTRAINT historico_cliente_id_foreign
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON DELETE SET NULL,
    CONSTRAINT historico_arquiteto_id_foreign
        FOREIGN KEY (arquiteto_id) REFERENCES arquitetos(id)
        ON DELETE SET NULL,
    CONSTRAINT historico_escritorio_id_foreign
        FOREIGN KEY (escritorio_id) REFERENCES escritorios(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

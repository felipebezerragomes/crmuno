CREATE TABLE IF NOT EXISTS importacao_linhas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    importacao_id BIGINT UNSIGNED NOT NULL,
    numero_linha INT UNSIGNED NOT NULL,
    status ENUM('valida', 'invalida', 'importada', 'atualizada', 'ignorada', 'erro') NOT NULL,
    acao ENUM('criar', 'atualizar', 'ignorar', 'erro') NOT NULL,
    entidade_tipo VARCHAR(60) NULL,
    entidade_id BIGINT UNSIGNED NULL,
    dados_json LONGTEXT NULL,
    erros_json LONGTEXT NULL,
    avisos_json LONGTEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY importacao_linhas_importacao_id_index (importacao_id),
    KEY importacao_linhas_status_index (status),
    KEY importacao_linhas_entidade_index (entidade_tipo, entidade_id),
    CONSTRAINT importacao_linhas_importacao_id_foreign
        FOREIGN KEY (importacao_id) REFERENCES importacoes(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS importacoes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id BIGINT UNSIGNED NOT NULL,
    vendedor_id BIGINT UNSIGNED NULL,
    tipo ENUM('vendedores', 'escritorios', 'arquitetos', 'clientes', 'produtos') NOT NULL,
    status ENUM('rascunho', 'preview', 'confirmado', 'processando', 'concluido', 'concluido_com_erros', 'cancelado', 'erro') NOT NULL DEFAULT 'preview',
    nome_arquivo_original VARCHAR(255) NOT NULL,
    caminho_arquivo VARCHAR(255) NOT NULL,
    delimitador CHAR(1) NOT NULL DEFAULT ',',
    total_linhas INT UNSIGNED NOT NULL DEFAULT 0,
    linhas_validas INT UNSIGNED NOT NULL DEFAULT 0,
    linhas_invalidas INT UNSIGNED NOT NULL DEFAULT 0,
    linhas_importadas INT UNSIGNED NOT NULL DEFAULT 0,
    linhas_atualizadas INT UNSIGNED NOT NULL DEFAULT 0,
    linhas_ignoradas INT UNSIGNED NOT NULL DEFAULT 0,
    iniciado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    confirmado_em DATETIME NULL,
    cancelado_em DATETIME NULL,
    finalizado_em DATETIME NULL,
    erro_geral TEXT NULL,
    observacoes TEXT NULL,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY importacoes_usuario_id_index (usuario_id),
    KEY importacoes_vendedor_id_index (vendedor_id),
    KEY importacoes_tipo_index (tipo),
    KEY importacoes_status_index (status),
    KEY importacoes_criado_em_index (criado_em),
    KEY importacoes_deletado_em_index (deletado_em),
    CONSTRAINT importacoes_usuario_id_foreign
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE RESTRICT,
    CONSTRAINT importacoes_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

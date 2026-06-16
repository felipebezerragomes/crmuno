CREATE TABLE IF NOT EXISTS clientes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    arquiteto_id BIGINT UNSIGNED NULL,
    nome VARCHAR(180) NOT NULL,
    documento VARCHAR(40) NULL,
    telefone VARCHAR(40) NULL,
    email VARCHAR(180) NULL,
    instagram VARCHAR(120) NULL,
    cidade VARCHAR(120) NULL,
    uf CHAR(2) NULL,
    endereco VARCHAR(255) NULL,
    origem VARCHAR(120) NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY clientes_vendedor_id_index (vendedor_id),
    KEY clientes_arquiteto_id_index (arquiteto_id),
    KEY clientes_nome_index (nome),
    KEY clientes_documento_index (documento),
    KEY clientes_email_index (email),
    KEY clientes_ativo_index (ativo),
    KEY clientes_deletado_em_index (deletado_em),
    CONSTRAINT clientes_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT,
    CONSTRAINT clientes_arquiteto_id_foreign
        FOREIGN KEY (arquiteto_id) REFERENCES arquitetos(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

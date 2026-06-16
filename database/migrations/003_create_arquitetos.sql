CREATE TABLE IF NOT EXISTS arquitetos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NULL,
    nome VARCHAR(160) NOT NULL,
    email VARCHAR(180) NULL,
    telefone VARCHAR(40) NULL,
    escritorio VARCHAR(180) NULL,
    cidade VARCHAR(120) NULL,
    uf CHAR(2) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    UNIQUE KEY arquitetos_email_unique (email),
    KEY arquitetos_vendedor_id_index (vendedor_id),
    KEY arquitetos_deletado_em_index (deletado_em),
    CONSTRAINT arquitetos_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

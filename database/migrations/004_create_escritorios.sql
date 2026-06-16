CREATE TABLE IF NOT EXISTS escritorios (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    nome VARCHAR(180) NOT NULL,
    telefone VARCHAR(40) NULL,
    email VARCHAR(180) NULL,
    instagram VARCHAR(120) NULL,
    site VARCHAR(180) NULL,
    cidade VARCHAR(120) NULL,
    uf CHAR(2) NULL,
    endereco VARCHAR(255) NULL,
    observacoes TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY escritorios_vendedor_id_index (vendedor_id),
    KEY escritorios_nome_index (nome),
    KEY escritorios_email_index (email),
    KEY escritorios_ativo_index (ativo),
    KEY escritorios_deletado_em_index (deletado_em),
    CONSTRAINT escritorios_vendedor_id_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

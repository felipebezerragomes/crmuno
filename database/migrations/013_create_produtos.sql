CREATE TABLE IF NOT EXISTS produtos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(80) NULL,
    nome VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    categoria VARCHAR(120) NULL,
    unidade VARCHAR(20) NOT NULL DEFAULT 'un',
    preco_unitario DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    pecas_por_m2 DECIMAL(10,4) NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    UNIQUE KEY produtos_sku_unique (sku),
    KEY produtos_nome_index (nome),
    KEY produtos_categoria_index (categoria),
    KEY produtos_ativo_index (ativo),
    KEY produtos_deletado_em_index (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orcamento_itens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    orcamento_id BIGINT UNSIGNED NOT NULL,
    produto_id BIGINT UNSIGNED NULL,
    produto_sku VARCHAR(80) NULL,
    produto_nome VARCHAR(180) NOT NULL,
    descricao TEXT NULL,
    unidade VARCHAR(20) NOT NULL DEFAULT 'un',
    quantidade DECIMAL(12,4) NOT NULL DEFAULT 1.0000,
    m2 DECIMAL(12,4) NULL,
    valor_unitario DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    desconto_tipo ENUM('nenhum', 'percentual', 'valor') NOT NULL DEFAULT 'nenhum',
    desconto_valor DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    desconto_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    KEY orcamento_itens_orcamento_id_index (orcamento_id),
    KEY orcamento_itens_produto_id_index (produto_id),
    KEY orcamento_itens_ordem_index (ordem),
    KEY orcamento_itens_deletado_em_index (deletado_em),
    CONSTRAINT orcamento_itens_orcamento_id_foreign
        FOREIGN KEY (orcamento_id) REFERENCES orcamentos(id)
        ON DELETE CASCADE,
    CONSTRAINT orcamento_itens_produto_id_foreign
        FOREIGN KEY (produto_id) REFERENCES produtos(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

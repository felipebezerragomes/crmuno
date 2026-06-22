CREATE TABLE IF NOT EXISTS circulo_resumos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vendedor_id BIGINT UNSIGNED NOT NULL,
    entidade_tipo ENUM('arquiteto', 'escritorio') NOT NULL,
    entidade_id BIGINT UNSIGNED NOT NULL,
    pontos_total INT NOT NULL DEFAULT 0,
    pontos_validos INT NOT NULL DEFAULT 0,
    pontos_expirados INT NOT NULL DEFAULT 0,
    pontos_estornados INT NOT NULL DEFAULT 0,
    pontos_debitos INT NOT NULL DEFAULT 0,
    categoria_id BIGINT UNSIGNED NULL,
    ultimo_lancamento_em DATETIME NULL,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY circulo_resumos_entidade_unique (entidade_tipo, entidade_id),
    KEY circulo_resumos_vendedor_index (vendedor_id),
    KEY circulo_resumos_ranking_index (entidade_tipo, pontos_validos),
    KEY circulo_resumos_categoria_index (categoria_id),
    CONSTRAINT circulo_resumos_vendedor_foreign
        FOREIGN KEY (vendedor_id) REFERENCES vendedores(id) ON DELETE RESTRICT,
    CONSTRAINT circulo_resumos_categoria_foreign
        FOREIGN KEY (categoria_id) REFERENCES circulo_categorias(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

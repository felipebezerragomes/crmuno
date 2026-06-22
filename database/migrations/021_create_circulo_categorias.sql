CREATE TABLE IF NOT EXISTS circulo_categorias (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(80) NOT NULL,
    nome VARCHAR(140) NOT NULL,
    descricao TEXT NULL,
    pontos_minimos INT NOT NULL DEFAULT 0,
    pontos_maximos INT NULL,
    ordem INT NOT NULL DEFAULT 0,
    beneficios TEXT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    UNIQUE KEY circulo_categorias_codigo_unique (codigo),
    KEY circulo_categorias_faixa_index (pontos_minimos, pontos_maximos),
    KEY circulo_categorias_ordem_index (ordem),
    KEY circulo_categorias_ativo_index (ativo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO circulo_categorias
    (codigo, nome, descricao, pontos_minimos, pontos_maximos, ordem, ativo)
VALUES
    ('bronze', 'Bronze', 'Categoria inicial do Circulo Muno.', 0, 499, 1, 1),
    ('prata', 'Prata', 'Participantes com 500 a 1499 pontos validos.', 500, 1499, 2, 1),
    ('ouro', 'Ouro', 'Participantes com 1500 a 2999 pontos validos.', 1500, 2999, 3, 1),
    ('diamante', 'Diamante', 'Participantes com 3000 pontos validos ou mais.', 3000, NULL, 4, 1)
ON DUPLICATE KEY UPDATE codigo = VALUES(codigo);

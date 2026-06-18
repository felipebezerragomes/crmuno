CREATE TABLE IF NOT EXISTS funil_etapas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(60) NOT NULL,
    nome VARCHAR(120) NOT NULL,
    descricao TEXT NULL,
    cor VARCHAR(20) NULL,
    ordem INT UNSIGNED NOT NULL DEFAULT 0,
    fixa TINYINT(1) NOT NULL DEFAULT 0,
    ativo TINYINT(1) NOT NULL DEFAULT 1,
    criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deletado_em DATETIME NULL,
    UNIQUE KEY funil_etapas_codigo_unique (codigo),
    KEY funil_etapas_ordem_index (ordem),
    KEY funil_etapas_ativo_index (ativo),
    KEY funil_etapas_deletado_em_index (deletado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO funil_etapas (codigo, nome, descricao, cor, ordem, fixa, ativo)
VALUES
    ('prospeccao', 'Prospecção', 'Primeiro contato ou oportunidade recém-identificada.', '#ac7913', 10, 1, 1),
    ('qualificacao', 'Qualificação', 'Validação de perfil, necessidade e potencial.', '#04525a', 20, 1, 1),
    ('apresentacao', 'Apresentação', 'Apresentação comercial ou institucional.', '#27a7bd', 30, 1, 1),
    ('orcamento', 'Orçamento', 'Etapa reservada para solicitação ou envio de orçamento futuro.', '#e8932c', 40, 1, 1),
    ('negociacao', 'Negociação', 'Condições comerciais em discussão.', '#a62a50', 50, 1, 1),
    ('fechamento', 'Fechamento', 'Últimos ajustes antes da decisão.', '#4d463b', 60, 1, 1),
    ('ganho', 'Ganha', 'Negociação encerrada como ganha.', '#36694d', 70, 1, 1),
    ('perdido', 'Perdida', 'Negociação encerrada como perdida.', '#e5592d', 80, 1, 1)
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    descricao = VALUES(descricao),
    cor = VALUES(cor),
    ordem = VALUES(ordem),
    fixa = VALUES(fixa),
    ativo = VALUES(ativo),
    deletado_em = NULL;

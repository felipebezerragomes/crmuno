ALTER TABLE eventos
    ADD COLUMN categoria_html VARCHAR(60) NULL AFTER categoria,
    ADD COLUMN camada ENUM('leve', 'tecnico', 'premium') NULL AFTER categoria_html,
    ADD KEY eventos_categoria_html_index (categoria_html),
    ADD KEY eventos_camada_index (camada);

ALTER TABLE evento_orcamentos
    MODIFY COLUMN categoria ENUM(
        'espaco',
        'buffet',
        'decoracao',
        'brindes',
        'transporte',
        'midia',
        'equipe',
        'outros',
        'alimentacao',
        'materiais',
        'estrutura',
        'foto_video_brindes'
    ) NOT NULL;

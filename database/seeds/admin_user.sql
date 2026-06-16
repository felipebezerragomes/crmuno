INSERT INTO usuarios (
    nome,
    email,
    senha_hash,
    papel,
    vendedor_id,
    arquiteto_id,
    ativo,
    primeiro_acesso
) VALUES (
    'Administrador CRM Muno',
    'admin@crmuno.local',
    '$2y$10$1rf.wAHeTHZ7wjZoXyn/CuIHaOIkgvu1hzmhDffQmaCrpxG9zHjGm',
    'admin',
    NULL,
    NULL,
    1,
    1
) ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    papel = VALUES(papel),
    ativo = VALUES(ativo),
    atualizado_em = CURRENT_TIMESTAMP;

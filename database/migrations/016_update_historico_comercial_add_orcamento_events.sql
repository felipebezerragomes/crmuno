DELIMITER //

CREATE PROCEDURE update_historico_comercial_orcamento()
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'historico_comercial'
            AND COLUMN_NAME = 'orcamento_id'
    ) THEN
        ALTER TABLE historico_comercial
            ADD COLUMN orcamento_id BIGINT UNSIGNED NULL AFTER negociacao_id;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'historico_comercial'
            AND INDEX_NAME = 'historico_orcamento_id_index'
    ) THEN
        ALTER TABLE historico_comercial
            ADD KEY historico_orcamento_id_index (orcamento_id);
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'historico_comercial'
            AND CONSTRAINT_NAME = 'historico_orcamento_id_foreign'
    ) THEN
        ALTER TABLE historico_comercial
            ADD CONSTRAINT historico_orcamento_id_foreign
                FOREIGN KEY (orcamento_id) REFERENCES orcamentos(id)
                ON DELETE SET NULL;
    END IF;
END//

DELIMITER ;

CALL update_historico_comercial_orcamento();
DROP PROCEDURE update_historico_comercial_orcamento;

ALTER TABLE historico_comercial
    MODIFY COLUMN tipo_evento ENUM(
        'atividade_criada',
        'atividade_realizada',
        'atividade_cancelada',
        'tentativa_reuniao',
        'reuniao_agendada',
        'reuniao_realizada',
        'reuniao_cancelada',
        'negociacao_criada',
        'negociacao_atualizada',
        'etapa_alterada',
        'negociacao_ganha',
        'negociacao_perdida',
        'negociacao_reaberta',
        'orcamento_criado',
        'orcamento_atualizado',
        'orcamento_item_adicionado',
        'orcamento_item_atualizado',
        'orcamento_item_removido',
        'orcamento_enviado',
        'orcamento_aprovado',
        'orcamento_recusado',
        'orcamento_cancelado',
        'observacao',
        'sistema'
    ) NOT NULL;

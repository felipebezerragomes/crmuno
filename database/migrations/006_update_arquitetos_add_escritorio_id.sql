DELIMITER //

CREATE PROCEDURE add_escritorio_id_to_arquitetos()
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'arquitetos'
            AND COLUMN_NAME = 'escritorio_id'
    ) THEN
        ALTER TABLE arquitetos
            ADD COLUMN escritorio_id BIGINT UNSIGNED NULL AFTER vendedor_id;
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'arquitetos'
            AND INDEX_NAME = 'arquitetos_escritorio_id_index'
    ) THEN
        ALTER TABLE arquitetos
            ADD KEY arquitetos_escritorio_id_index (escritorio_id);
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'arquitetos'
            AND CONSTRAINT_NAME = 'arquitetos_escritorio_id_foreign'
    ) THEN
        ALTER TABLE arquitetos
            ADD CONSTRAINT arquitetos_escritorio_id_foreign
                FOREIGN KEY (escritorio_id) REFERENCES escritorios(id)
                ON DELETE SET NULL;
    END IF;
END//

DELIMITER ;

CALL add_escritorio_id_to_arquitetos();
DROP PROCEDURE add_escritorio_id_to_arquitetos;

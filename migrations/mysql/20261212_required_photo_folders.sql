-- Archive existing available photos that are not assigned to an active folder
-- belonging to their event. Their image and metadata remain stored.
UPDATE fotos AS f
LEFT JOIN subcarpetas AS s
    ON s.id = f.subcarpeta_id
    AND s.evento_id = f.evento_id
    AND s.activo = 1
SET f.disponible = 0
WHERE f.disponible = 1
    AND (f.evento_id IS NULL OR f.subcarpeta_id IS NULL OR s.id IS NULL);

DELIMITER //
CREATE TRIGGER IF NOT EXISTS fotos_require_event_folder_insert
BEFORE INSERT ON fotos
FOR EACH ROW
BEGIN
    IF NEW.disponible = 1 AND (
        NEW.evento_id IS NULL
        OR NEW.subcarpeta_id IS NULL
        OR NOT EXISTS (
            SELECT 1
            FROM subcarpetas
            WHERE subcarpetas.id = NEW.subcarpeta_id
              AND subcarpetas.evento_id = NEW.evento_id
              AND subcarpetas.activo = 1
        )
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Available photos require an active folder in their event';
    END IF;
END//

CREATE TRIGGER IF NOT EXISTS fotos_require_event_folder_update
BEFORE UPDATE ON fotos
FOR EACH ROW
BEGIN
    IF NEW.disponible = 1 AND (
        NEW.evento_id IS NULL
        OR NEW.subcarpeta_id IS NULL
        OR NOT EXISTS (
            SELECT 1
            FROM subcarpetas
            WHERE subcarpetas.id = NEW.subcarpeta_id
              AND subcarpetas.evento_id = NEW.evento_id
              AND subcarpetas.activo = 1
        )
    ) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Available photos require an active folder in their event';
    END IF;
END//
DELIMITER ;

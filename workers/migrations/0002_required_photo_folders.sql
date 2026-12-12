-- Archive existing available photos that are not assigned to a folder in their event.
UPDATE fotos
SET disponible = 0
WHERE disponible = 1
  AND (
    evento_id IS NULL
    OR subcarpeta_id IS NULL
    OR NOT EXISTS (
      SELECT 1
      FROM subcarpetas
      WHERE subcarpetas.id = fotos.subcarpeta_id
        AND subcarpetas.evento_id = fotos.evento_id
        AND subcarpetas.activo = 1
    )
  );

CREATE TRIGGER IF NOT EXISTS fotos_require_event_folder_insert
BEFORE INSERT ON fotos
WHEN NEW.disponible = 1 AND (
  NEW.evento_id IS NULL
  OR NEW.subcarpeta_id IS NULL
  OR NOT EXISTS (
    SELECT 1
    FROM subcarpetas
    WHERE subcarpetas.id = NEW.subcarpeta_id
      AND subcarpetas.evento_id = NEW.evento_id
      AND subcarpetas.activo = 1
  )
)
BEGIN
  SELECT RAISE(ABORT, 'Available photos require an event and folder');
END;

CREATE TRIGGER IF NOT EXISTS fotos_require_event_folder_update
BEFORE UPDATE OF disponible, evento_id, subcarpeta_id ON fotos
WHEN NEW.disponible = 1 AND (
  NEW.evento_id IS NULL
  OR NEW.subcarpeta_id IS NULL
  OR NOT EXISTS (
    SELECT 1
    FROM subcarpetas
    WHERE subcarpetas.id = NEW.subcarpeta_id
      AND subcarpetas.evento_id = NEW.evento_id
      AND subcarpetas.activo = 1
  )
)
BEGIN
  SELECT RAISE(ABORT, 'Available photos require an event and folder');
END;

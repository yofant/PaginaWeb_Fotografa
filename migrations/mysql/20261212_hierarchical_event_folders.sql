ALTER TABLE subcarpetas
    ADD COLUMN parent_id INT DEFAULT NULL AFTER descripcion,
    ADD INDEX idx_parent_sub (parent_id),
    ADD CONSTRAINT fk_subcarpetas_parent
        FOREIGN KEY (parent_id) REFERENCES subcarpetas(id) ON DELETE SET NULL;

-- MySQL 8.0.19+ ou MariaDB : exécuter une seule fois sur la base Cône déjà installée.
-- Sauvegarder la base avant cette migration. Les notes existantes sont conservées.
-- Ne pas réimporter schema.sql sur une base existante.
ALTER TABLE reviews
    DROP CONSTRAINT chk_reviews_rating,
    MODIFY COLUMN rating DECIMAL(2,1) NOT NULL COMMENT 'Note de 1 à 5 par pas de 0,5.',
    ADD CONSTRAINT chk_reviews_rating_step CHECK (rating BETWEEN 1 AND 5 AND MOD(rating * 2, 1) = 0);

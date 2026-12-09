-- Migration des bases existantes uniquement : exécuter si alt_text est absent.
-- Ne pas exécuter après une installation du schema.sql actualisé.
ALTER TABLE shop_images
    ADD COLUMN alt_text VARCHAR(255) NULL AFTER image_url;

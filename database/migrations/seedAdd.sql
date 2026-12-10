ALTER TABLE shop_images
    ADD COLUMN alt_text VARCHAR(255) NULL AFTER image_url;
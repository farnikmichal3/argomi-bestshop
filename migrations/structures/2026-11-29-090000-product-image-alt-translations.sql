-- ArgoMi BestShop · F5-32 · Localized product image ALT text
-- Preserve existing ALT values as translations of the default active language.

CREATE TABLE product_image_alt_translation (
    product_image_id BIGINT UNSIGNED NOT NULL,
    locale VARCHAR(10) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,
    PRIMARY KEY (product_image_id, locale),
    KEY idx_product_image_alt_translation_locale (locale),
    CONSTRAINT fk_product_image_alt_translation_image FOREIGN KEY (product_image_id)
        REFERENCES product_image (id) ON DELETE CASCADE,
    CONSTRAINT fk_product_image_alt_translation_language FOREIGN KEY (locale)
        REFERENCES language (code) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

INSERT INTO product_image_alt_translation (product_image_id, locale, alt_text)
SELECT image.id, language.code, image.alt_text
FROM product_image AS image
CROSS JOIN language
WHERE language.is_default = 1
  AND language.is_active = 1
  AND image.alt_text IS NOT NULL
  AND TRIM(image.alt_text) <> '';

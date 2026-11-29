-- ArgoMi BestShop · F5-32 follow-up · Preserve explicitly empty ALT values
-- The empty ALT attribute is meaningful for decorative images and must be
-- preserved just like non-empty ALT text. Backfill rows omitted by the initial
-- migration without overwriting translations that may already exist.

INSERT IGNORE INTO product_image_alt_translation (product_image_id, locale, alt_text)
SELECT image.id, language.code, image.alt_text
FROM product_image AS image
CROSS JOIN language
WHERE language.is_default = 1
  AND language.is_active = 1
  AND image.alt_text IS NOT NULL;

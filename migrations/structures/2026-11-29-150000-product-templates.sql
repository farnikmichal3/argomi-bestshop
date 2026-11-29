-- ArgoMi BestShop · F5-40 · Product templates
-- Šablona je samostatné označení konceptu, nikoli nový stav produktu.
-- Samostatné ID respektuje jednotnou konvenci primárních klíčů;
-- product_id je unikátní, protože jeden produkt může být pouze jednou šablonou.

CREATE TABLE product_template (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_template_product (product_id),
    CONSTRAINT fk_product_template_product
        FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

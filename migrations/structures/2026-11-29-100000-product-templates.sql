-- ArgoMi BestShop · F5-40 · Product templates
-- Šablona je samostatné označení konceptu, nikoli nový stav produktu.
-- Smazání produktu odstraní i jeho označení šablony; archivace šablony
-- je blokována aplikační službou, dokud není označení odebráno.

CREATE TABLE product_template (
    product_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id),
    CONSTRAINT fk_product_template_product
        FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

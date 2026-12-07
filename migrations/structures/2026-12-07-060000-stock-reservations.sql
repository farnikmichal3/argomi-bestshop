-- F6-17 · Autoritativní životní cyklus fyzických skladových rezervací.
-- Časy jsou ukládány v UTC; množství má stejnou přesnost jako stock_item.

CREATE TABLE stock_reservation (
    id                 BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    public_id          CHAR(26) NOT NULL,
    product_variant_id BIGINT UNSIGNED NOT NULL,
    quantity           DECIMAL(12,3) NOT NULL,
    status             ENUM('active','released','expired') NOT NULL DEFAULT 'active',
    expires_at         DATETIME(6) NOT NULL,
    created_at         DATETIME(6) NOT NULL,
    finished_at        DATETIME(6) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_stock_reservation_public_id (public_id),
    KEY idx_stock_reservation_expiration (status, expires_at, id),
    KEY idx_stock_reservation_variant_status (product_variant_id, status),
    CONSTRAINT fk_stock_reservation_variant FOREIGN KEY (product_variant_id)
        REFERENCES product_variant (id) ON DELETE RESTRICT,
    CONSTRAINT ck_stock_reservation_quantity CHECK (quantity > 0),
    CONSTRAINT ck_stock_reservation_lifecycle CHECK (
        (status = 'active' AND finished_at IS NULL)
        OR (status IN ('released','expired') AND finished_at IS NOT NULL)
    ),
    CONSTRAINT ck_stock_reservation_expiration CHECK (expires_at > created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

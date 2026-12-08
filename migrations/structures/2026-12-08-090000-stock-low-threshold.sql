-- F6-21 · Per-variant threshold for low-stock domain events.
-- Zero disables StockLow notifications for the variant.
ALTER TABLE stock_item
    ADD COLUMN low_stock_threshold DECIMAL(12,3) NOT NULL DEFAULT 0.000
        AFTER quantity_reserved,
    ADD CONSTRAINT ck_stock_item_low_stock_threshold CHECK (low_stock_threshold >= 0);

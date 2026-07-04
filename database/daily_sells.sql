-- ============================================================
-- Daily Sells — Migration
-- ============================================================

USE coffee_shop;

DROP TABLE IF EXISTS daily_buys;

CREATE TABLE IF NOT EXISTS daily_sells (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sell_date   DATE         NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  qty         DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_revenue DECIMAL(10,2) GENERATED ALWAYS AS (qty * unit_price) STORED,
  notes       TEXT,
  created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_daily_sells_date    ON daily_sells(sell_date);
CREATE INDEX idx_daily_sells_product ON daily_sells(product_id);

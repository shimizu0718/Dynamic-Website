-- =========================================
-- ÉLLE® UPDATE: adds checkout / orders to an EXISTING database.
-- Import this ONCE in phpMyAdmin (it keeps your users, products and content).
-- =========================================

USE elle_db;

-- Customer orders (one row per checkout)
CREATE TABLE IF NOT EXISTS orders (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_number   VARCHAR(30)   NOT NULL UNIQUE,
    user_id        INT UNSIGNED  NULL,
    ship_name      VARCHAR(100)  NOT NULL,
    ship_phone     VARCHAR(20)   NOT NULL,
    ship_address   VARCHAR(255)  NOT NULL,
    payment_method ENUM('cod','gcash','maya','bank') NOT NULL DEFAULT 'cod',
    subtotal       DECIMAL(10,2) NOT NULL,
    discount       DECIMAL(10,2) NOT NULL DEFAULT 0,
    total          DECIMAL(10,2) NOT NULL,
    status         ENUM('pending','confirmed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
    notes          VARCHAR(255)  NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- The products inside each order (name and price are copied, so old orders never change)
CREATE TABLE IF NOT EXISTS order_items (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id     INT UNSIGNED  NOT NULL,
    product_id   INT UNSIGNED  NULL,
    product_name VARCHAR(120)  NOT NULL,
    size         VARCHAR(20)   NOT NULL,
    unit_price   DECIMAL(10,2) NOT NULL,
    qty          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_items_order   FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO site_content (content_key,label,content_value,field_type,page_name,sort_order) VALUES
('payment_cod_info','Cash on Delivery instructions','Please prepare the exact amount. You will pay our rider in cash when your order arrives.','textarea','checkout',100),
('payment_gcash_info','GCash instructions','Send your payment to GCash number 0900 000 0000 (ÉLLE Fashion). Then send a screenshot of the receipt to hello@ellefashion.com. Your order ships once payment is confirmed.','textarea','checkout',101),
('payment_maya_info','Maya instructions','Send your payment to Maya number 0900 000 0000 (ÉLLE Fashion). Then send a screenshot of the receipt to hello@ellefashion.com. Your order ships once payment is confirmed.','textarea','checkout',102),
('payment_bank_info','Bank transfer instructions','Bank: SAMPLE BANK / Account name: ÉLLE Fashion / Account no.: 0000-0000-00. Send the deposit slip to hello@ellefashion.com. Your order ships once payment is confirmed.','textarea','checkout',103);

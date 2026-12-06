-- =========================================
-- ÉLLE® DATABASE  (MySQL / MariaDB)
-- Import in phpMyAdmin:  Import -> choose this file -> Go
-- Admin login : admin@elle.com / Admin@123   (change it after first login!)
-- =========================================

CREATE DATABASE IF NOT EXISTS elle_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE elle_db;

DROP TABLE IF EXISTS order_items, orders, inquiries, subscribers, products, categories, site_content, users;

-- Accounts: role 'admin' manages the site, role 'user' are customers
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100)  NOT NULL,
    email         VARCHAR(150)  NOT NULL UNIQUE,
    password_hash VARCHAR(255)  NOT NULL,
    phone         VARCHAR(20)   NULL,
    address       VARCHAR(255)  NULL,
    role          ENUM('admin','user') NOT NULL DEFAULT 'user',
    created_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Product categories (Outfits, Accessories, Shoes)
CREATE TABLE categories (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug       VARCHAR(40)  NOT NULL UNIQUE,
    name       VARCHAR(60)  NOT NULL,
    tagline    VARCHAR(100) NOT NULL DEFAULT '',
    image_url  VARCHAR(500) NOT NULL DEFAULT '',
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Products belong to one category
CREATE TABLE products (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(20)   NOT NULL UNIQUE,
    category_id INT UNSIGNED  NOT NULL,
    name        VARCHAR(120)  NOT NULL,
    description TEXT          NOT NULL,
    price       DECIMAL(10,2) NOT NULL DEFAULT 0,
    sizes       VARCHAR(100)  NOT NULL DEFAULT 'ONE SIZE',
    image_url   VARCHAR(500)  NOT NULL,
    badge       VARCHAR(20)   NULL,
    is_active   TINYINT(1)    NOT NULL DEFAULT 1,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Editable website text (Home / About / Contact), changed by the admin
CREATE TABLE site_content (
    content_key   VARCHAR(60)  NOT NULL PRIMARY KEY,
    label         VARCHAR(100) NOT NULL,
    content_value TEXT         NOT NULL,
    field_type    ENUM('text','textarea','url') NOT NULL DEFAULT 'text',
    page_name     VARCHAR(30)  NOT NULL,
    sort_order    SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Messages sent from the Contact page
CREATE TABLE inquiries (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    subject    VARCHAR(60)  NOT NULL,
    message    TEXT         NOT NULL,
    status     ENUM('new','read') NOT NULL DEFAULT 'new',
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_inquiries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Newsletter signups from the Home page
CREATE TABLE subscribers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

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

-- ---------- SEED DATA ----------
INSERT INTO users (full_name,email,password_hash,role) VALUES
('ÉLLE Admin','admin@elle.com','$2y$12$xsaST9ill6Hq.MkDzsmJfulPw17FYErkn/24hEEFJMdgvfnkkgVEi','admin'),
('Sample Customer','customer@elle.com','$2y$12$Jl7KCRV7BThb11dFzLmlFuKLYUH6u0eh1Wt6Igr4ZsQ3YHx5Jbk82','user');

INSERT INTO categories (slug,name,tagline,image_url,sort_order) VALUES
('outfits','OUTFITS','MAIN CHARACTER ENERGY','https://i.postimg.cc/Px3Lpkjn/O1CN01WE6V9i0C4o-K32p-Kq-3781894116.webp',1),
('accessories','ACCESSORIES','DETAILS MATTER','https://i.postimg.cc/YSBDVJTp/Image-Re-01-2be6c2f3-81d4-44e0-8646-27ec22ddda10.webp',2),
('shoes','SHOES','WALK LIKE YOU MEAN IT','https://i.postimg.cc/V6LgP1gQ/s000001845-6.webp',3);

INSERT INTO products (code,category_id,name,description,price,sizes,image_url,badge) VALUES
('EL-OUT-001',1,'CREAM//404 SET','A soft cream Y2K set with a fitted long-sleeve top and relaxed denim bottom.',2999,'XS,S,M,L,XL','https://i.postimg.cc/j2BBjC3X/Image-Re-02-f4cbc2c6-30d7-4e95-b8f0-71e0b465c730.webp','NEW'),
('EL-OUT-002',1,'HONEY//CTRL SET','A sweet yellow polo paired with a brown mini skirt for a playful retro look.',3999,'XS,S,M,L,XL','https://i.postimg.cc/J03dRKJG/s0000018024-3.webp','HOT'),
('EL-OUT-003',1,'BLUSH//BYTE JACKET','A statement pink jacket made for adding a bright cyber-Y2K edge to any outfit.',3999,'XS,S,M,L,XL','https://i.postimg.cc/Y9z19PXZ/Image-Re-01-2d2b6012-1b35-4a82-a668-5f1010643048.webp',NULL),
('EL-OUT-004',1,'PINK//PROTOCOL DRESS','A fitted pink bodycon dress that brings bold, confident Y2K energy.',1399,'XS,S,M,L,XL','https://i.postimg.cc/DzyW6z5P/Image-Re-04-fa6481e5-bbd3-49cb-8b13-57dfbabd0943.webp',NULL),
('EL-OUT-005',1,'CASH//CRASH SET','A fun sleeveless top and cash-print skirt combo with a playful streetwear attitude.',1499,'XS,S,M,L,XL','https://i.postimg.cc/0y9r5Qgb/Image-Re-04-526ce9b9-d0f9-4612-84ea-d820a766e190.webp','NEW'),
('EL-OUT-006',1,'SAKURA//GLITCH TEE','A cute anime-inspired pink tee with a soft Y2K street style feel.',1599,'XS,S,M,L,XL','https://i.postimg.cc/s2vj1GTV/s0000017345-3.webp',NULL),
('EL-OUT-007',1,'NEON//ERROR TEE','A cyberpunk-inspired graphic tee made for an edgy futuristic street look.',1699,'XS,S,M,L,XL','https://i.postimg.cc/4NWRtN7f/Image-Re-17-0bf8e453-5368-49cc-974b-d71e3c07ae4b.webp',NULL),
('EL-OUT-008',1,'DELULU.EXE SET','A matching shirt and skirt set made for maximum cute, chaotic cyberpunk energy.',1299,'XS,S,M,L,XL','https://i.postimg.cc/8zfX51LZ/Image-Re-21-a0b5a44f-8c52-45bf-a9cb-ffb3fc811b0d.webp','HOT'),
('EL-OUT-009',1,'PIXEL//RUSH HOODIE','A blue hoodie with pink stripes for a sporty, colorful Y2K throwback look.',1499,'XS,S,M,L,XL','https://i.postimg.cc/DzFQTF6J/Image-Re-01-3d8b32f6-d854-4013-9e5c-11e70d4c320e.webp',NULL),
('EL-OUT-010',1,'TOXIC//POP JACKET','A colorful green statement jacket that adds loud, playful energy to your fit.',1599,'XS,S,M,L,XL','https://i.postimg.cc/FRzLrKL4/Image-Re-02-f0343fe7-b244-4f0a-a233-f367f1340c66.webp','NEW'),
('EL-ACC-001',2,'HEART//CRASH BRACELET','Colorful heart bracelets with a grunge-inspired stacked look.',499,'ONE SIZE','https://i.postimg.cc/kgWZsJDN/Image-Re-06-2a90976d-678b-40ea-8b2b-4683a18cc19b.jpg','NEW'),
('EL-ACC-002',2,'CHROME//STATIC EARRINGS','Metallic statement earrings with a sleek futuristic finish.',599,'ONE SIZE','https://i.postimg.cc/ZK5pjVRj/Image-Re-04-291a9013-7774-44ac-aadb-afe80385b799.webp',NULL),
('EL-ACC-003',2,'SNOOPY//RIOT PIN','A playful Snoopy-inspired grunge pin for bags, jackets, and streetwear.',549,'ONE SIZE','https://i.postimg.cc/tJTJdv57/s0000018634-4.webp',NULL),
('EL-ACC-004',2,'LUNAR//LINK HEADPHONE CHARM','A metallic moon charm designed to clip onto your headphones or accessories.',899,'ONE SIZE','https://i.postimg.cc/L5CTv7Fw/3-24cfcd36-f030-4942-8d5b-882bef7aa1a5.webp','HOT'),
('EL-ACC-005',2,'FROST//FUR LEG WARMERS','Soft black-and-white furry leg warmers that bring extra Y2K drama to any look.',399,'ONE SIZE','https://i.postimg.cc/hPYsdHr4/1c85a75b-a1b5-42cf-8519-2e0ce2ef5ddc-result.webp',NULL),
('EL-ACC-006',2,'GRUNGE//STACK SET','A mix-and-match stacking accessory set made for a layered grunge look.',449,'ONE SIZE','https://i.postimg.cc/fLMfsZz4/1-48a0fd6d-a1f5-4721-95bc-793c87b65d67.webp',NULL),
('EL-ACC-007',2,'ANIME//GLITCH BONNET','A colorful bonnet featuring playful anime-style eyes for a cute weird-girl aesthetic.',599,'ONE SIZE','https://i.postimg.cc/YSLSbDJK/002-0a44bbce-362e-43e6-a8ee-64e57e47bc97.webp',NULL),
('EL-ACC-008',2,'CHROME//CHAIN NECKLACE','A bold chrome chain necklace with a clean industrial Y2K finish.',449,'ONE SIZE','https://i.postimg.cc/7PsMFpjj/Image-Re-01-a46133ed-f70f-4b41-9e57-77db8f89a4e9.webp','NEW'),
('EL-ACC-009',2,'BLACK//CAT SIGNAL NECKLACE','A black cat necklace with a cute-but-edgy Y2K charm aesthetic.',699,'ONE SIZE','https://i.postimg.cc/FHcyJ11v/Image-Re-10-3718f46d-0a4a-4b52-9060-fdf562ab8695.webp',NULL),
('EL-ACC-010',2,'NOTE//NOISE EARRINGS','Music-note earrings made for adding a playful pop-girl detail to your outfit.',799,'ONE SIZE','https://i.postimg.cc/MKrxNb7F/Image-Re-06-31c85a2c-49ff-4884-94de-d4d2039aa461.jpg','HOT'),
('EL-SHO-001',3,'VOID//FLAT 01','Minimal black flats with a sleek everyday silhouette and Y2K attitude.',1099,'35,36,37,38,39,40','https://i.postimg.cc/RhKsdmTZ/s0000017388-2.webp','NEW'),
('EL-SHO-002',3,'CYBER//SLING HEELS','Sleek slingback heels that balance a feminine shape with cyber-inspired styling.',1299,'35,36,37,38,39,40','https://i.postimg.cc/Xvqshdgg/s0000017386-2.webp',NULL),
('EL-SHO-003',3,'LEOPARD//RIOT PLATFORMS','Chunky leopard-print shoes that bring wild, loud energy to your Y2K fit.',1799,'35,36,37,38,39,40','https://i.postimg.cc/0QJc5vFn/s0000017382-7.webp','HOT'),
('EL-SHO-004',3,'BLACKOUT//CHUNKY LEATHER','Chunky black leather shoes with a bold grunge and cyberpunk edge.',1199,'35,36,37,38,39,40','https://i.postimg.cc/BQCNnMYN/s0000017381-3.webp',NULL),
('EL-SHO-005',3,'AFTERDARK//HEELED SLIDES','Easy slip-on heels with a cute after-dark silhouette for going-out looks.',1399,'35,36,37,38,39,40','https://i.postimg.cc/KYCDHVjk/s0000017374-1.webp',NULL),
('EL-SHO-006',3,'NEON//VOLTAGE KICKS','Bright yellow and blue statement shoes inspired by futuristic cyber styling.',1899,'35,36,37,38,39,40','https://i.postimg.cc/8cmdszHt/s0000016778-4.webp','NEW'),
('EL-SHO-007',3,'SAVAGE//PRINT KICKS','Chunky leopard shoes designed to make any simple outfit look instantly louder.',1199,'35,36,37,38,39,40','https://i.postimg.cc/4NwbgnyQ/s00000015983-12.webp',NULL),
('EL-SHO-008',3,'DOT//DOLL MARY JANES','Playful polka-dot Mary Janes with a cute doll-inspired Y2K finish.',1499,'35,36,37,38,39,40','https://i.postimg.cc/5N9Ln1gD/s00000015985-10.webp',NULL),
('EL-SHO-009',3,'CHROME//GEL RUNNERS','Silver metallic rubber shoes with a futuristic, glossy streetwear feel.',1399,'35,36,37,38,39,40','https://i.postimg.cc/SRS2T766/s00000015979-1.webp','HOT'),
('EL-SHO-010',3,'RIBBON//GLITCH SLIPPERS','Cute ribbon slippers with a soft feminine look and a quirky Y2K twist.',1599,'35,36,37,38,39,40','https://i.postimg.cc/TYP5n02s/Image-Re-07-9367dabb-c302-43dc-bd80-3544455af436.webp','NEW');

INSERT INTO site_content (content_key,label,content_value,field_type,page_name,sort_order) VALUES
('home_hero_small','Hero small label','ÉLLE® / EST. 2026','text','home',0),
('home_hero_title','Hero heading (first word)','BE','text','home',1),
('home_hero_accent','Hero heading (pink word)','ICONIC.','text','home',2),
('home_hero_desc','Hero description','Y2K FASHION FOR GIRLS
WHO WERE NEVER MEANT TO BLEND IN.','textarea','home',3),
('home_intro_title','Intro heading (black part)','YOU WERE
NEVER','textarea','home',4),
('home_intro_accent','Intro heading (pink word)','ORDINARY.','text','home',5),
('home_intro_text','Intro paragraph','ÉLLE is made for girls who dress like they have nothing to prove. Inspired by Y2K fashion, pop culture, chrome details, baby pink, and unapologetic confidence.','textarea','home',6),
('home_drop_image','New drop image URL','https://i.postimg.cc/8c082ZVS/Image-Re-04-8fda6bb2-6362-4790-af88-f22e67957d77.webp','url','home',7),
('home_drop_title','New drop heading (black)','MAIN','text','home',8),
('home_drop_accent','New drop heading (pink)','CHARACTER.','text','home',9),
('home_drop_text','New drop paragraph','Statement pieces made for late nights, flash photography, bedroom mirrors, and every moment you want to feel unforgettable.','textarea','home',10),
('home_statement_line1','Statement line 1','TOO PRETTY','text','home',11),
('home_statement_line2','Statement line 2 (pink)','TO CARE.','text','home',12),
('home_statement_bottom','Statement bottom text','WEAR WHAT YOU WANT. BE WHO YOU WANT.','text','home',13),
('about_hero_title','Hero heading (black lines)','WEAR
YOUR','textarea','about',14),
('about_hero_accent','Hero heading (pink word)','ERA.','text','about',15),
('about_hero_text','Hero paragraph','ÉLLE was created for girls who were never meant to blend in. We take the energy of Y2K fashion, mix it with modern street style, and turn it into pieces made to be seen.','textarea','about',16),
('about_story_1','Story paragraph 1','ÉLLE started with one simple idea: fashion should feel like you.','textarea','about',17),
('about_story_2','Story paragraph 2','We wanted to create a space where girls could experiment with their style without feeling like they had to follow one specific aesthetic.','textarea','about',18),
('about_story_3','Story paragraph 3','Inspired by the boldness of the late 90s and early 2000s, ÉLLE brings together baby tees, mini skirts, statement pieces, shiny details, platform shoes and accessories that make an outfit impossible to ignore.','textarea','about',19),
('about_story_4','Story paragraph 4','What started as a love for Y2K fashion became a brand built around confidence, individuality and having fun with what you wear.','textarea','about',20),
('about_highlight','Pink highlight quote','YOU DON''T NEED PERMISSION TO BE THE MAIN CHARACTER.','text','about',21),
('about_owner_name','Owner name','Masangya','text','about',22),
('about_owner_role','Owner role','Founder & Owner','text','about',23),
('about_owner_bio','Owner bio','ÉLLE began as a personal love for Y2K fashion and grew into a brand for girls who dress with confidence. Every piece in the collection is picked to help you stand out, have fun with your style and feel like the main character.','textarea','about',24),
('about_started_desc','Timeline description','Every part of ÉLLE comes from the same belief: your clothes should never make you feel smaller. They should make you feel more like yourself.','textarea','about',25),
('about_timeline_1_title','Timeline 1 title','IT STARTED WITH STYLE.','text','about',26),
('about_timeline_1_text','Timeline 1 text','A love for Y2K fashion, bold outfits and the freedom to dress differently became the beginning of ÉLLE.','textarea','about',27),
('about_timeline_2_title','Timeline 2 title','MAKE IT YOURS.','text','about',28),
('about_timeline_2_text','Timeline 2 text','ÉLLE was imagined as a fashion space where people could mix aesthetics, experiment with trends and create outfits that actually feel personal.','textarea','about',29),
('about_timeline_3_title','Timeline 3 title','BECOME ÉLLE.','text','about',30),
('about_timeline_3_text','Timeline 3 text','Today, ÉLLE represents confidence, individuality and the courage to stand out instead of fitting in.','textarea','about',31),
('about_belief_1_title','Belief 1 title','WEAR IT
LOUD.','textarea','about',32),
('about_belief_1_text','Belief 1 text','Fashion can be a form of confidence. Wear the things that make you feel like yourself.','textarea','about',33),
('about_belief_2_title','Belief 2 title','BE
DIFFERENT.','textarea','about',34),
('about_belief_2_text','Belief 2 text','Trends are inspiration, not rules. Mix things up and create your own version of style.','textarea','about',35),
('about_belief_3_title','Belief 3 title','MAKE IT
YOU.','textarea','about',36),
('about_belief_3_text','Belief 3 text','Your outfit tells a story before you even say a word. Make yours unforgettable.','textarea','about',37),
('contact_intro','Intro paragraph','Have a question about your order, a product, or just want to say hi? We would love to hear from you.','textarea','contact',38),
('contact_email','Contact email','hello@ellefashion.com','text','contact',39),
('contact_instagram','Instagram link','https://www.instagram.com/','url','contact',40),
('contact_hours','Customer care hours','Monday — Friday
9:00 AM — 6:00 PM','textarea','contact',41);

INSERT IGNORE INTO site_content (content_key,label,content_value,field_type,page_name,sort_order) VALUES
('payment_cod_info','Cash on Delivery instructions','Please prepare the exact amount. You will pay our rider in cash when your order arrives.','textarea','checkout',100),
('payment_gcash_info','GCash instructions','Send your payment to GCash number 0900 000 0000 (ÉLLE Fashion). Then send a screenshot of the receipt to hello@ellefashion.com. Your order ships once payment is confirmed.','textarea','checkout',101),
('payment_maya_info','Maya instructions','Send your payment to Maya number 0900 000 0000 (ÉLLE Fashion). Then send a screenshot of the receipt to hello@ellefashion.com. Your order ships once payment is confirmed.','textarea','checkout',102),
('payment_bank_info','Bank transfer instructions','Bank: SAMPLE BANK / Account name: ÉLLE Fashion / Account no.: 0000-0000-00. Send the deposit slip to hello@ellefashion.com. Your order ships once payment is confirmed.','textarea','checkout',103);

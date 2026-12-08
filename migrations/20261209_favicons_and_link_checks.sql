USE linkkeeper;

ALTER TABLE links
    ADD COLUMN favicon_url TEXT NULL AFTER description,
    ADD COLUMN broken TINYINT(1) NOT NULL DEFAULT 0 AFTER favicon_url;

ALTER TABLE links
    ADD INDEX idx_links_user_created_id (user_id, created_at, id),
    ADD INDEX idx_links_user_title_id (user_id, title, id),
    ADD INDEX idx_links_user_category_created_id (user_id, category_id, created_at, id),
    ADD INDEX idx_links_user_favorite_created_id (user_id, is_favorite, created_at, id);

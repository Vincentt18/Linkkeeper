-- Optional sample data for a fresh Linkkeeper database.
-- Before importing, replace both password-hash placeholders with hashes generated locally:
-- php -r '$a=defined("PASSWORD_ARGON2ID") ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT; echo password_hash(readline("Password: "), $a), PHP_EOL;'
-- Do not use a shared or publicly known demo password.
USE linkkeeper;

INSERT INTO users (id, name, email, password_hash, role) VALUES
(1, 'Linkkeeper Admin', 'admin@example.com', '__ADMIN_PASSWORD_HASH__', 'admin'),
(2, 'Demo User', 'user@example.com', '__USER_PASSWORD_HASH__', 'user');

INSERT INTO categories (id, user_id, name, is_public) VALUES
(1, 1, 'Getting started', 0),
(2, 2, 'Reading list', 0),
(3, 2, 'Work', 0);

INSERT INTO tags (id, user_id, name) VALUES
(1, 1, 'demo'),
(2, 2, 'design'),
(3, 2, 'reference');

INSERT INTO links (id, user_id, category_id, url, title, description, is_favorite) VALUES
(1, 1, 1, 'https://www.php.net/', 'PHP: Hypertext Preprocessor', 'The PHP documentation.', 1),
(2, 2, 2, 'https://developer.mozilla.org/', 'MDN Web Docs', 'Web platform documentation.', 1);

INSERT INTO link_tags (link_id, tag_id) VALUES
(1, 1),
(2, 2),
(2, 3);

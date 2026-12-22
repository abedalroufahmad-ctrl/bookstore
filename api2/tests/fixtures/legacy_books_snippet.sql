-- Minimal excerpt for LegacyBookCategorySqlReader tests
INSERT INTO `authors` (`id`, `name`) VALUES (1, 'Noise');
INSERT INTO `books` (`id`, `title`, `author_ids`, `category_id`, `size`, `weight`, `cover_image`, `cover_image_thumb`, `has_cover`, `description`, `price`, `prices`, `pages`, `isbn`, `publish_year`, `edition_number`, `binding_type`, `paper_type`, `publisher_id`, `publisher_ids`, `warehouse_id`, `stock_quantity`, `discount_percent`, `condition`, `is_visible`, `is_sold`, `created_at`, `updated_at`) VALUES
(1001, 'أصول الفقه الإسلامي', '["1"]', '14', '17x24', 500, '', '', 0, NULL, 10, NULL, 200, '111', 2020, 1, NULL, NULL, '1', '["1"]', '1', 5, NULL, 'new', 1, 0, '2026-01-01 00:00:00', '2026-01-01 00:00:00'),
(1002, 'Sample', '["1"]', '99', '17x24', 500, '', '', 0, NULL, 10, NULL, 200, '222', 2020, 1, NULL, NULL, '1', '["1"]', '1', 5, NULL, 'new', 1, 0, '2026-01-01 00:00:00', '2026-01-01 00:00:00');
INSERT INTO `categories` (`id`) VALUES (1);
-- 006_product_launchpad_enhancements.sql
-- Adds tags, gallery media, alternatives, launch options/tiers, and launch badges

CREATE TABLE IF NOT EXISTS tags (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    slug VARCHAR(80) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tags_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_tags (
    product_id BIGINT UNSIGNED NOT NULL,
    tag_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, tag_id),
    INDEX idx_product_tags_tag (tag_id),
    CONSTRAINT fk_product_tags_product
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_product_tags_tag
        FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_media (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    organization_id BIGINT UNSIGNED NOT NULL,
    media_type ENUM('logo', 'screenshot', 'gallery', 'video') NOT NULL DEFAULT 'screenshot',
    url VARCHAR(500) NOT NULL,
    alt_text VARCHAR(160) NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_product_media_product (product_id, media_type, sort_order),
    INDEX idx_product_media_org (organization_id),
    CONSTRAINT fk_product_media_product
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_product_media_org
        FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_alternatives (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id BIGINT UNSIGNED NOT NULL,
    alternative_product_id BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(255) NULL,
    upvotes_count INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_product_alternative_pair (product_id, alternative_product_id),
    INDEX idx_product_alt_target (alternative_product_id),
    CONSTRAINT fk_pa_product
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_pa_alternative
        FOREIGN KEY (alternative_product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extend product_launches with launch option tiers and badge support
ALTER TABLE product_launches
    ADD COLUMN launch_option ENUM('free_waitlist', 'fast_track', 'skip_the_line', 'relaunch')
        NOT NULL DEFAULT 'free_waitlist' AFTER status,
    ADD COLUMN queue_priority INT NOT NULL DEFAULT 0 AFTER launch_option,
    ADD COLUMN relaunch_number INT UNSIGNED NOT NULL DEFAULT 0 AFTER queue_priority,
    ADD COLUMN badge_code VARCHAR(60) NULL AFTER comments_count,
    ADD INDEX idx_launches_option_priority (launch_option, queue_priority, launch_date);

CREATE TABLE IF NOT EXISTS launch_badges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(60) NOT NULL,
    label VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    period_type ENUM('daily', 'weekly', 'monthly', 'yearly', 'special') NOT NULL DEFAULT 'daily',
    min_rank INT UNSIGNED NULL,
    max_rank INT UNSIGNED NULL,
    color_token VARCHAR(40) NOT NULL DEFAULT 'indigo',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_launch_badges_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_launch_badges (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    launch_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    badge_id BIGINT UNSIGNED NOT NULL,
    period_key VARCHAR(20) NOT NULL,
    awarded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plb_launch_badge_period (launch_id, badge_id, period_key),
    INDEX idx_plb_product (product_id),
    CONSTRAINT fk_plb_launch
        FOREIGN KEY (launch_id) REFERENCES product_launches(id) ON DELETE CASCADE,
    CONSTRAINT fk_plb_product
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_plb_badge
        FOREIGN KEY (badge_id) REFERENCES launch_badges(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

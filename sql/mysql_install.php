<?php
/**
 * Gift 0.7.0 | sql/mysql_install.php
 * Fresh MySQL/MariaDB schema for campaigns, publications and operational data.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
$_SQL[] = "CREATE TABLE {$_TABLES['gift_campaign']} (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    resources TEXT NOT NULL,
    presentation TEXT NULL,
    presentation_v050 TEXT NULL,
    image_url VARCHAR(500) NOT NULL DEFAULT '',
    starts_at BIGINT NULL,
    ends_at BIGINT NULL,
    state VARCHAR(12) NOT NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
$_SQL[] = "CREATE TABLE {$_TABLES['gift_publication']} (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    campaign_id INT UNSIGNED NOT NULL,
    prefix CHAR(3) NOT NULL,
    copy TEXT NOT NULL,
    original_url VARCHAR(500) NOT NULL DEFAULT '',
    published_at BIGINT NULL,
    enabled TINYINT NOT NULL DEFAULT 1,
    access_mode VARCHAR(12) NOT NULL DEFAULT 'inherit',
    image_url VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    image_alt VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
    KEY gift_publication_campaign (campaign_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
$_SQL[] = "CREATE TABLE {$_TABLES['gift_options']} (
    id TINYINT NOT NULL PRIMARY KEY,
    current_id INT UNSIGNED NOT NULL DEFAULT 0,
    measure TINYINT NOT NULL DEFAULT 0,
    retention_days SMALLINT UNSIGNED NOT NULL DEFAULT 90
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
$_SQL[] = "CREATE TABLE {$_TABLES['gift_visit']} (
    event_day DATE NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (event_day, source_id, campaign_id)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
$_SQL[] = "CREATE TABLE {$_TABLES['gift_acquisition']} (
    uid INT UNSIGNED NOT NULL PRIMARY KEY,
    source_id BIGINT UNSIGNED NOT NULL,
    captured_at BIGINT NOT NULL,
    confirmed_at BIGINT NULL,
    KEY gift_acquisition_confirmation (confirmed_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
$_SQL[] = "CREATE TABLE {$_TABLES['gift_retrieval']} (
    uid INT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL,
    member_kind TINYINT NOT NULL DEFAULT 0,
    first_at BIGINT NOT NULL,
    repeats INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (uid, campaign_id),
    KEY gift_retrieval_date (first_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
$_SQL[] = "CREATE TABLE {$_TABLES['gift_touch']} (
    token_hash CHAR(64) NOT NULL PRIMARY KEY,
    source_id BIGINT UNSIGNED NOT NULL,
    campaign_id INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at BIGINT NOT NULL,
    KEY gift_touch_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";

require_once dirname(__DIR__) . '/upgrade.php';
require_once dirname(__DIR__) . '/subscribers.php';
require_once __DIR__ . '/statistics.php';
$_SQL[] = gift_return_sql(false);
$_SQL = array_merge($_SQL, gift_stats_install_sql());
$_SQL[] = gift_stats_touch_sql(false);

$_SQL[] = gift_sb_sql(false);

require_once __DIR__ . '/email.php';
$_SQL[] = GiftEmail::ddl();

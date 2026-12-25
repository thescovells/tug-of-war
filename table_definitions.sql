/* Table definitions for Direction */
/* Please run this manually on the MySQL server. */
/* All table names are prefixed with 'direction_' */

CREATE TABLE IF NOT EXISTS `direction_users` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `magic_link_hash` VARCHAR(255) DEFAULT NULL,
    `token_expires_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_projects` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `user_id` CHAR(36) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `randomize_rating_questions` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `direction_users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_waves` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `previous_wave_id` CHAR(36) DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `reference_date` DATE,
    `status` ENUM('draft', 'active', 'closed') DEFAULT 'draft',
    `slug` VARCHAR(64) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`project_id`) REFERENCES `direction_projects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`previous_wave_id`) REFERENCES `direction_waves`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_questions_profile` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `short_id` VARCHAR(64) NOT NULL,
    `question_text` TEXT NOT NULL,
    `options_json` JSON NOT NULL,
    `is_required` TINYINT(1) DEFAULT 1,
    FOREIGN KEY (`project_id`) REFERENCES `direction_projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_questions_rating` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `short_id` VARCHAR(64) NOT NULL,
    `question_text` TEXT NOT NULL,
    `left_label` VARCHAR(500) NOT NULL,
    `right_label` VARCHAR(500) NOT NULL,
    `include_certainty` TINYINT(1) DEFAULT 0,
    FOREIGN KEY (`project_id`) REFERENCES `direction_projects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_matrices` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `project_id` CHAR(36) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `x_question_id` CHAR(36) NOT NULL,
    `y_question_id` CHAR(36) NOT NULL,
    `quad_tl_name` VARCHAR(500) NOT NULL,
    `quad_tr_name` VARCHAR(500) NOT NULL,
    `quad_bl_name` VARCHAR(500) NOT NULL,
    `quad_br_name` VARCHAR(500) NOT NULL,
    FOREIGN KEY (`project_id`) REFERENCES `direction_projects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`x_question_id`) REFERENCES `direction_questions_rating`(`id`),
    FOREIGN KEY (`y_question_id`) REFERENCES `direction_questions_rating`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_respondents` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `wave_id` CHAR(36) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`wave_id`) REFERENCES `direction_waves`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_answers_profile` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `respondent_id` CHAR(36) NOT NULL,
    `question_profile_id` CHAR(36) NOT NULL,
    `selected_option` VARCHAR(500) NOT NULL,
    FOREIGN KEY (`respondent_id`) REFERENCES `direction_respondents`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`question_profile_id`) REFERENCES `direction_questions_profile`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `direction_answers_rating` (
    `id` CHAR(36) NOT NULL PRIMARY KEY,
    `respondent_id` CHAR(36) NOT NULL,
    `question_rating_id` CHAR(36) NOT NULL,
    `score_value` TINYINT NOT NULL CHECK(score_value >= -2 AND score_value <= 2),
    `certainty_weight` TINYINT NULL CHECK(certainty_weight >= 1 AND certainty_weight <= 3),
    FOREIGN KEY (`respondent_id`) REFERENCES `direction_respondents`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`question_rating_id`) REFERENCES `direction_questions_rating`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: initial tenant admin
-- INSERT INTO `direction_users` (`id`, `email`, `created_at`) VALUES (UUID(), 'you@example.com', NOW());

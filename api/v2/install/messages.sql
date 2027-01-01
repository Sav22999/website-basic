-- Messages to who uses Notefox: block 15 of migration.sql, alone.
-- It adds one empty table and touches nothing else; running it twice does nothing.
-- phpMyAdmin: choose the database of Notefox, open "SQL", paste everything and run it.

CREATE TABLE IF NOT EXISTS `sav_messages`
(
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `status`       VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'draft',
    `content`      LONGTEXT                                          NOT NULL,
    `start-date`   DATETIME                                                   DEFAULT NULL,
    `end-date`     DATETIME                                                   DEFAULT NULL,
    `created-date` DATETIME                                          NOT NULL,
    `updated-date` DATETIME                                          NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_messages_public` (`status`, `end-date`)
) ENGINE = InnoDB
  DEFAULT CHARSET = utf8mb4;

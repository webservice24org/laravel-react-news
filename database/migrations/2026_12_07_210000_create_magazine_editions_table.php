<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $owner = (int) DB::table('homepage_layouts')->where('key', 'magazine-edition')->value('id');
        if ($owner < 1) {
            throw new RuntimeException('Magazine layout not found.');
        }

        DB::statement(<<<SQL
            CREATE TABLE magazine_editions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                homepage_layout_id BIGINT UNSIGNED NOT NULL,
                edition_type VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                edition_key VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                `year` SMALLINT UNSIGNED NOT NULL,
                `month` TINYINT UNSIGNED NOT NULL,
                `week` TINYINT UNSIGNED NULL,
                period_start DATE NOT NULL,
                period_end DATE NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(191) NOT NULL,
                description TEXT NULL,
                cover_image VARCHAR(255) NULL,
                status VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'draft',
                version INT UNSIGNED NOT NULL DEFAULT 1,
                published_at DATETIME NULL,
                archived_at DATETIME NULL,
                created_by BIGINT UNSIGNED NULL,
                updated_by BIGINT UNSIGNED NULL,
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL,
                UNIQUE KEY mag_ed_key_uq (edition_key),
                UNIQUE KEY mag_ed_slug_uq (slug),
                UNIQUE KEY mag_ed_period_uq (homepage_layout_id, edition_type, period_start),
                KEY mag_ed_current_idx (status, edition_type, period_start, period_end),
                CONSTRAINT mag_ed_owner_fk FOREIGN KEY (homepage_layout_id) REFERENCES homepage_layouts(id),
                CONSTRAINT mag_ed_creator_fk FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT mag_ed_updater_fk FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT mag_ed_owner_chk CHECK (homepage_layout_id = $owner),
                CONSTRAINT mag_ed_period_chk CHECK (`year` BETWEEN 1900 AND 9998 AND `month` BETWEEN 1 AND 12 AND period_start >= '1899-12-25' AND period_end >= period_start AND CHAR_LENGTH(edition_type) = CHAR_LENGTH(TRIM(edition_type)) AND CHAR_LENGTH(edition_key) = 15 AND ((edition_type = 'weekly' AND `week` IS NOT NULL AND `week` BETWEEN 1 AND 53 AND DATEDIFF(period_end, period_start) = 6 AND DAYOFWEEK(period_start) = 2 AND YEARWEEK(period_start, 3) IS NOT NULL AND YEARWEEK(period_start, 3) = `year` * 100 + `week` AND MONTH(period_start) = `month` AND edition_key = CONCAT('weekly-', `year`, '-w', LPAD(`week`, 2, '0'))) OR (edition_type = 'monthly' AND `week` IS NULL AND DAYOFMONTH(period_start) = 1 AND YEAR(period_start) = `year` AND MONTH(period_start) = `month` AND LAST_DAY(period_start) IS NOT NULL AND period_end = LAST_DAY(period_start) AND edition_key = CONCAT('monthly-', `year`, '-', LPAD(`month`, 2, '0'))))),
                CONSTRAINT mag_ed_state_chk CHECK (version >= 1 AND CHAR_LENGTH(status) = CHAR_LENGTH(TRIM(status)) AND ((status = 'draft' AND published_at IS NULL AND archived_at IS NULL) OR (status = 'published' AND published_at IS NOT NULL AND archived_at IS NULL) OR (status = 'archived' AND published_at IS NOT NULL AND archived_at IS NOT NULL AND archived_at >= published_at)))
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        if (Schema::hasTable('magazine_editions') && DB::table('magazine_editions')->exists()) {
            throw new RuntimeException('Refusing to drop nonempty magazine editions.');
        }

        Schema::dropIfExists('magazine_editions');
    }
};

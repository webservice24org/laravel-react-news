<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE magazine_edition_articles (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                magazine_edition_id BIGINT UNSIGNED NOT NULL,
                news_post_id BIGINT UNSIGNED NOT NULL,
                role VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT 'standard',
                position INT UNSIGNED NOT NULL,
                assigned_by BIGINT UNSIGNED NULL,
                created_at TIMESTAMP NULL,
                updated_at TIMESTAMP NULL,
                UNIQUE KEY mag_art_pair_uq (magazine_edition_id, news_post_id),
                UNIQUE KEY mag_art_position_uq (magazine_edition_id, position),
                KEY mag_art_role_idx (magazine_edition_id, role, position),
                CONSTRAINT mag_art_ed_fk FOREIGN KEY (magazine_edition_id) REFERENCES magazine_editions(id) ON DELETE RESTRICT,
                CONSTRAINT mag_art_news_fk FOREIGN KEY (news_post_id) REFERENCES news_posts(id) ON DELETE CASCADE,
                CONSTRAINT mag_art_actor_fk FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT mag_art_role_chk CHECK (role IN ('featured', 'highlighted', 'standard') AND CHAR_LENGTH(role) = CHAR_LENGTH(TRIM(role)) AND position >= 1)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        if (Schema::hasTable('magazine_edition_articles') && DB::table('magazine_edition_articles')->exists()) {
            throw new RuntimeException('Refusing to drop nonempty magazine assignments.');
        }

        Schema::dropIfExists('magazine_edition_articles');
    }
};

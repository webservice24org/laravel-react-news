<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(<<<'SQL'
            CREATE TABLE magazine_edition_events (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                magazine_edition_id BIGINT UNSIGNED NOT NULL,
                action VARCHAR(32) NOT NULL,
                actor_id BIGINT UNSIGNED NULL,
                previous_version INT UNSIGNED NOT NULL,
                new_version INT UNSIGNED NOT NULL,
                before_snapshot JSON NULL,
                after_snapshot JSON NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY mag_evt_version_uq (magazine_edition_id, new_version),
                CONSTRAINT mag_evt_ed_fk FOREIGN KEY (magazine_edition_id) REFERENCES magazine_editions(id) ON DELETE RESTRICT,
                CONSTRAINT mag_evt_actor_fk FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
                CONSTRAINT mag_evt_version_chk CHECK (new_version = previous_version + 1 AND CHAR_LENGTH(action) > 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL);
    }

    public function down(): void
    {
        if (Schema::hasTable('magazine_edition_events') && DB::table('magazine_edition_events')->exists()) {
            throw new RuntimeException('Refusing to drop nonempty magazine events.');
        }

        Schema::dropIfExists('magazine_edition_events');
    }
};

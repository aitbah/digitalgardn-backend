<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Cree une procedure stockee pour recuperer une hierarchie ordonnee
     */
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS ordered_hierarchy');
        DB::unprepared("
            CREATE PROCEDURE ordered_hierarchy(IN table_name VARCHAR(64))
            BEGIN
                SET @sql = CONCAT('
                    SELECT
                        c.*
                    FROM ', table_name, ' c
                    LEFT JOIN ', table_name, ' p ON c.parent_id = p.id
                    ORDER BY
                        CASE
                            WHEN c.parent_id IS NULL THEN c.ordre
                            ELSE p.ordre
                        END ASC,
                        CASE
                            WHEN c.parent_id IS NULL THEN c.id
                            ELSE c.parent_id
                        END ASC,
                        (c.parent_id IS NOT NULL) ASC,
                        c.ordre ASC
                ');

                PREPARE stmt FROM @sql;
                EXECUTE stmt;
                DEALLOCATE PREPARE stmt;
            END
        ");
    }
    /**
     * Supprime la procedure stockee
     */
    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS ordered_hierarchy');
    }
};

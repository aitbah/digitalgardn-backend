<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Cree un trigger pour desactiver automatiquement les categories parentes (est_active = 0) lors de leur creation
     */
    public function up(): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS auto_deactivate_new_parent_categories;");
        // DB::unprepared("
        //     CREATE TRIGGER auto_deactivate_new_parent_categories BEFORE INSERT ON categories
        //     FOR EACH ROW BEGIN
        //         IF NEW.parent_id IS NULL THEN
        //             SET NEW.est_active = 0;
        //         END IF;
        //     END
        // ");
    }
    /**
     * Supprime le trigger cree lors de la migration
     */
    public function down(): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS auto_deactivate_new_parent_categories;");
    }
};

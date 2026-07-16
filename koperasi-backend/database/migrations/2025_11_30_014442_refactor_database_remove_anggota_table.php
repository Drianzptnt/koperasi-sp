<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Disable foreign key checks sementara
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        
        echo "\n=== STARTING MIGRATION ===\n";
        
        // ============================================
        // STEP 1: BUAT MAPPING id_anggota → user.id
        // ============================================
        
        $mapping = DB::table('anggota')
            ->select('id_anggota', 'id_user')
            ->get()
            ->keyBy('id_anggota')
            ->map(fn($item) => $item->id_user);
        
        echo "✅ Mapping created. Total anggota: " . $mapping->count() . "\n";
        
        // ============================================
        // STEP 2: UPDATE SIMPANAN
        // ============================================
        
        echo "\n📝 Updating simpanan table...\n";
        
        // Update user_id dari mapping
        $updated = 0;
        foreach ($mapping as $idAnggota => $userId) {
            $count = DB::table('simpanan')
                ->where('id_anggota', $idAnggota)
                ->update(['user_id' => $userId]);
            $updated += $count;
        }
        echo "  ✅ Updated {$updated} rows\n";
        
        // Get all foreign keys for simpanan table
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'simpanan' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        // Drop all foreign keys related to id_anggota
        foreach ($foreignKeys as $fk) {
            try {
                DB::statement("ALTER TABLE simpanan DROP FOREIGN KEY {$fk->CONSTRAINT_NAME}");
                echo "  ✅ Dropped foreign key: {$fk->CONSTRAINT_NAME}\n";
            } catch (\Exception $e) {
                echo "  ⚠️  Could not drop {$fk->CONSTRAINT_NAME}: " . $e->getMessage() . "\n";
            }
        }
        
        // Drop index if exists
        try {
            DB::statement('ALTER TABLE simpanan DROP INDEX simpanan_id_anggota_index');
            echo "  ✅ Dropped index simpanan_id_anggota_index\n";
        } catch (\Exception $e) {
            echo "  ⚠️  Index might not exist\n";
        }
        
        // Modify user_id jadi NOT NULL
        DB::statement('ALTER TABLE simpanan MODIFY user_id BIGINT UNSIGNED NOT NULL');
        echo "  ✅ Set user_id NOT NULL\n";
        
        // Drop column id_anggota
        DB::statement('ALTER TABLE simpanan DROP COLUMN id_anggota');
        echo "  ✅ Dropped id_anggota\n";
        
        // Rename id_simpanan → id
        DB::statement('ALTER TABLE simpanan CHANGE COLUMN id_simpanan id BIGINT UNSIGNED AUTO_INCREMENT');
        echo "  ✅ Renamed id_simpanan → id\n";
        
        // Add foreign key
        DB::statement('ALTER TABLE simpanan ADD CONSTRAINT simpanan_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE');
        echo "  ✅ Added foreign key user_id\n";
        
        // ============================================
        // STEP 3: UPDATE PINJAMAN
        // ============================================
        
        echo "\n📝 Updating pinjaman table...\n";
        
        // Add user_id column
        DB::statement('ALTER TABLE pinjaman ADD COLUMN user_id BIGINT UNSIGNED NULL AFTER id_pinjaman');
        echo "  ✅ Added user_id column\n";
        
        // Update user_id dari mapping
        $updated = 0;
        foreach ($mapping as $idAnggota => $userId) {
            $count = DB::table('pinjaman')
                ->where('id_anggota', $idAnggota)
                ->update(['user_id' => $userId]);
            $updated += $count;
        }
        echo "  ✅ Updated {$updated} rows\n";
        
        // Get all foreign keys for pinjaman table
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'pinjaman' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        // Drop all foreign keys related to id_anggota
        foreach ($foreignKeys as $fk) {
            try {
                DB::statement("ALTER TABLE pinjaman DROP FOREIGN KEY {$fk->CONSTRAINT_NAME}");
                echo "  ✅ Dropped foreign key: {$fk->CONSTRAINT_NAME}\n";
            } catch (\Exception $e) {
                echo "  ⚠️  Could not drop {$fk->CONSTRAINT_NAME}\n";
            }
        }
        
        // Drop index if exists
        try {
            DB::statement('ALTER TABLE pinjaman DROP INDEX pinjaman_id_anggota_index');
            echo "  ✅ Dropped index pinjaman_id_anggota_index\n";
        } catch (\Exception $e) {
            echo "  ⚠️  Index might not exist\n";
        }
        
        // Modify user_id jadi NOT NULL
        DB::statement('ALTER TABLE pinjaman MODIFY user_id BIGINT UNSIGNED NOT NULL');
        echo "  ✅ Set user_id NOT NULL\n";
        
        // Drop column id_anggota
        DB::statement('ALTER TABLE pinjaman DROP COLUMN id_anggota');
        echo "  ✅ Dropped id_anggota\n";
        
        // Rename id_pinjaman → id
        DB::statement('ALTER TABLE pinjaman CHANGE COLUMN id_pinjaman id BIGINT UNSIGNED AUTO_INCREMENT');
        echo "  ✅ Renamed id_pinjaman → id\n";
        
        // Add foreign key
        DB::statement('ALTER TABLE pinjaman ADD CONSTRAINT pinjaman_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE');
        echo "  ✅ Added foreign key user_id\n";
        
        // ============================================
        // STEP 4: UPDATE ANGSURAN
        // ============================================
        
        echo "\n📝 Updating angsuran table...\n";
        
        // Get all foreign keys for angsuran table
        $foreignKeys = DB::select("
            SELECT CONSTRAINT_NAME 
            FROM information_schema.KEY_COLUMN_USAGE 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'angsuran' 
            AND REFERENCED_TABLE_NAME IS NOT NULL
        ");
        
        // Drop all foreign keys
        foreach ($foreignKeys as $fk) {
            try {
                DB::statement("ALTER TABLE angsuran DROP FOREIGN KEY {$fk->CONSTRAINT_NAME}");
                echo "  ✅ Dropped foreign key: {$fk->CONSTRAINT_NAME}\n";
            } catch (\Exception $e) {
                echo "  ⚠️  Could not drop {$fk->CONSTRAINT_NAME}\n";
            }
        }
        
        // Rename id_angsuran → id
        DB::statement('ALTER TABLE angsuran CHANGE COLUMN id_angsuran id BIGINT UNSIGNED AUTO_INCREMENT');
        echo "  ✅ Renamed id_angsuran → id\n";
        
        // Rename id_pinjaman → pinjaman_id
        DB::statement('ALTER TABLE angsuran CHANGE COLUMN id_pinjaman pinjaman_id BIGINT UNSIGNED NOT NULL');
        echo "  ✅ Renamed id_pinjaman → pinjaman_id\n";
        
        // Add foreign key
        DB::statement('ALTER TABLE angsuran ADD CONSTRAINT angsuran_pinjaman_id_foreign FOREIGN KEY (pinjaman_id) REFERENCES pinjaman(id) ON DELETE CASCADE');
        echo "  ✅ Added foreign key pinjaman_id\n";
        
        // ============================================
        // STEP 5: UPDATE LAPORAN (jika ada)
        // ============================================
        
        if (Schema::hasTable('laporan')) {
            echo "\n📝 Updating laporan table...\n";
            
            // Get all foreign keys for laporan table
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME 
                FROM information_schema.KEY_COLUMN_USAGE 
                WHERE TABLE_SCHEMA = DATABASE() 
                AND TABLE_NAME = 'laporan' 
                AND REFERENCED_TABLE_NAME IS NOT NULL
            ");
            
            // Drop all foreign keys
            foreach ($foreignKeys as $fk) {
                try {
                    DB::statement("ALTER TABLE laporan DROP FOREIGN KEY {$fk->CONSTRAINT_NAME}");
                    echo "  ✅ Dropped foreign key: {$fk->CONSTRAINT_NAME}\n";
                } catch (\Exception $e) {
                    echo "  ⚠️  Could not drop {$fk->CONSTRAINT_NAME}\n";
                }
            }
            
            // Rename id_laporan → id
            DB::statement('ALTER TABLE laporan CHANGE COLUMN id_laporan id BIGINT UNSIGNED AUTO_INCREMENT');
            echo "  ✅ Renamed id_laporan → id\n";
            
            // Rename id_user → user_id
            DB::statement('ALTER TABLE laporan CHANGE COLUMN id_user user_id BIGINT UNSIGNED NOT NULL');
            echo "  ✅ Renamed id_user → user_id\n";
            
            // Add created_by if not exists
            $laporanColumns = Schema::getColumnListing('laporan');
            if (!in_array('created_by', $laporanColumns)) {
                DB::statement('ALTER TABLE laporan ADD COLUMN created_by BIGINT UNSIGNED NULL AFTER user_id');
                echo "  ✅ Added created_by column\n";
            }
            
            // Add foreign keys
            DB::statement('ALTER TABLE laporan ADD CONSTRAINT laporan_user_id_foreign FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE');
            DB::statement('ALTER TABLE laporan ADD CONSTRAINT laporan_created_by_foreign FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL');
            echo "  ✅ Added foreign keys\n";
        }
        
        // ============================================
        // STEP 6: HAPUS TABEL ANGGOTA
        // ============================================
        
        echo "\n🗑️  Dropping anggota table...\n";
        DB::statement('DROP TABLE IF EXISTS anggota');
        echo "  ✅ Anggota table dropped\n";
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        
        echo "\n=== MIGRATION COMPLETED SUCCESSFULLY ===\n\n";
    }

    public function down(): void
    {
        echo "\n⚠️  Rollback not supported. Please restore from database backup.\n";
    }
};

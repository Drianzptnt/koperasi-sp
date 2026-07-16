<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Untuk MySQL/MariaDB
        DB::statement("ALTER TABLE users MODIFY COLUMN status ENUM('active', 'inactive') NOT NULL DEFAULT 'inactive'");
        
        // Update data yang memiliki status 'suspended' menjadi 'inactive'
        DB::table('users')
            ->where('status', 'suspended')
            ->update(['status' => 'inactive']);
    }

    public function down()
    {
        // Rollback ke enum lama
        DB::statement("ALTER TABLE users MODIFY COLUMN status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active'");
    }
};

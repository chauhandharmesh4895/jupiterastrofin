<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * The roles are inserted here because users.role_id references them by default.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        $now = now();

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Super Admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'Admin', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'User', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};

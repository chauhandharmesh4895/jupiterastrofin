<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('id', true)->change();
            $table->string('first_name', 191)->nullable()->after('id');
            $table->string('last_name', 191)->nullable()->after('first_name');
            $table->string('email', 191)->nullable()->change();
            $table->string('password', 191)->nullable()->after('email')->change();
            $table->string('verification_code')->nullable()->after('password');
            $table->timestamp('verification_code_expires_at')->nullable()->after('verification_code');
            $table->string('phone', 191)->nullable()->after('verification_code_expires_at');
            $table->string('image', 191)->nullable()->after('phone');
            $table->unsignedTinyInteger('role_id')->default(3)->after('image')->comment('1=Super Admin, 2=Admin, 3=User');
            $table->unsignedTinyInteger('status')->default(1)->after('role_id')->comment('1=Active, 0=Inactive');
            $table->string('access_token', 100)->nullable()->after('status');
            $table->timestamp('email_verified_at')->nullable()->after('remember_token')->change();
            $table->timestamp('last_login')->nullable()->after('email_verified_at');

            $table->foreign('role_id')->references('id')->on('roles')->restrictOnDelete();
        });

        DB::table('users')->select(['id', 'name'])->lazyById()->each(function (object $user): void {
            [$firstName, $lastName] = array_pad(explode(' ', trim($user->name), 2), 2, null);

            DB::table('users')->where('id', $user->id)->update([
                'first_name' => $firstName,
                'last_name' => $lastName,
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Data in the added columns is lost, and this fails if any user has a null email or password.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->default('')->after('id');
        });

        DB::table('users')->select(['id', 'first_name', 'last_name'])->lazyById()->each(function (object $user): void {
            DB::table('users')->where('id', $user->id)->update([
                'name' => trim($user->first_name.' '.$user->last_name),
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name',
                'last_name',
                'verification_code',
                'verification_code_expires_at',
                'phone',
                'image',
                'role_id',
                'status',
                'access_token',
                'last_login',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->id()->change();
            $table->string('name')->change();
            $table->string('email')->change();
            $table->timestamp('email_verified_at')->nullable()->after('email')->change();
            $table->string('password')->after('email_verified_at')->change();
        });
    }
};

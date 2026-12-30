<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Both tables were first created by hand, so an existing table is left untouched.
     */
    public function up(): void
    {
        if (! Schema::hasTable('basic_settings')) {
            Schema::create('basic_settings', function (Blueprint $table) {
                $table->id();
                $table->string('favicon', 191)->nullable();
                $table->string('logo', 191)->nullable();
                $table->string('dark_logo', 191)->nullable();
                $table->string('small_logo', 191)->nullable();
                $table->string('website_title', 191)->nullable();
                $table->string('website_short_title', 191)->nullable();
                $table->string('tag', 191)->nullable();
                $table->text('keyword')->nullable();
                $table->text('description')->nullable();
                $table->string('email_address', 191)->nullable();
                $table->string('contact_number', 191)->nullable();
                $table->text('address')->nullable();
                $table->text('footer_content')->nullable();
                $table->string('facebook_url', 191)->nullable();
                $table->string('instagram_url', 191)->nullable();
                $table->string('youtube_url', 191)->nullable();
                $table->string('twitter_url', 191)->nullable();
                $table->string('linkedin_url', 191)->nullable();
                $table->text('reddit_url')->nullable();
                $table->text('pinterest_url')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('mail_credentials')) {
            Schema::create('mail_credentials', function (Blueprint $table) {
                $table->id();
                $table->string('mail_mailer', 191)->default('smtp');
                $table->string('mail_host', 191)->nullable();
                $table->string('mail_port', 191)->nullable()->default('587');
                $table->string('mail_username', 191)->nullable();
                $table->string('mail_password', 191)->nullable();
                $table->string('mail_encryption', 191)->nullable()->default('tls');
                $table->string('mail_from_address', 191)->nullable();
                $table->string('mail_from_name', 191)->nullable();
                $table->tinyInteger('status')->default(1);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_credentials');
        Schema::dropIfExists('basic_settings');
    }
};

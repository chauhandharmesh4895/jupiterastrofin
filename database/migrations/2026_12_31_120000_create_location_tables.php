<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the geographical tables when they are not already present.
     *
     * Existing country, state, and city rows are left untouched. The source dump
     * is InnoDB and utf8mb4, so this migration does not convert engines.
     */
    public function up(): void
    {
        if (! Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $table) {
                $table->mediumIncrements('id');
                $table->string('name', 100);
                $table->char('iso3', 3)->nullable();
                $table->char('numeric_code', 3)->nullable();
                $table->char('iso2', 2)->nullable();
                $table->string('phonecode')->nullable();
                $table->string('capital')->nullable();
                $table->string('currency')->nullable();
                $table->string('currency_name')->nullable();
                $table->string('currency_symbol')->nullable();
                $table->string('tld')->nullable();
                $table->string('native')->nullable();
                $table->string('region')->nullable();
                $table->string('subregion')->nullable();
                $table->text('timezones')->nullable();
                $table->text('translations')->nullable();
                $table->decimal('latitude', 10, 8)->nullable();
                $table->decimal('longitude', 11, 8)->nullable();
                $table->string('emoji', 191)->nullable();
                $table->string('emojiU', 191)->nullable();
                $table->boolean('flag')->default(true);
                $table->string('wikiDataId')->nullable();
                $table->timestamps();

                $table->index('name');
            });
        }

        if (! Schema::hasTable('states')) {
            Schema::create('states', function (Blueprint $table) {
                $table->mediumIncrements('id');
                $table->string('name');
                $table->unsignedMediumInteger('country_id');
                $table->char('country_code', 2);
                $table->string('fips_code')->nullable();
                $table->string('iso2')->nullable();
                $table->string('type', 191)->nullable();
                $table->decimal('latitude', 10, 8)->nullable();
                $table->decimal('longitude', 11, 8)->nullable();
                $table->boolean('flag')->default(true);
                $table->string('wikiDataId')->nullable();
                $table->timestamps();

                $table->index('country_id');
                $table->index('name');
                $table->foreign('country_id')->references('id')->on('countries');
            });
        }

        if (! Schema::hasTable('cities')) {
            Schema::create('cities', function (Blueprint $table) {
                $table->mediumIncrements('id');
                $table->string('name');
                $table->unsignedMediumInteger('state_id');
                $table->string('state_code');
                $table->unsignedMediumInteger('country_id');
                $table->char('country_code', 2);
                $table->decimal('latitude', 10, 8);
                $table->decimal('longitude', 11, 8);
                $table->string('timezone', 64)->nullable();
                $table->boolean('flag')->default(true);
                $table->string('wikiDataId')->nullable();
                $table->timestamps();

                $table->index('state_id');
                $table->index('country_id');
                $table->index('name');
                $table->foreign('state_id')->references('id')->on('states');
                $table->foreign('country_id')->references('id')->on('countries');
            });
        } elseif (! Schema::hasColumn('cities', 'timezone')) {
            Schema::table('cities', function (Blueprint $table) {
                $table->string('timezone', 64)->nullable()->after('longitude');
            });
        }
    }

    /**
     * Drop the geographical tables created by this migration.
     *
     * Rolling back deletes imported country, state, and city rows.
     */
    public function down(): void
    {
        Schema::dropIfExists('cities');
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
    }
};

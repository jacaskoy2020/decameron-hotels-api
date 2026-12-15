<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotels', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('address', 255);
            $table->foreignId('city_id')->constrained('cities')->restrictOnDelete();
            $table->string('nit', 30);
            $table->unsignedInteger('max_rooms');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE hotels ADD CONSTRAINT hotels_max_rooms_positive CHECK (max_rooms > 0)');
        DB::statement('CREATE UNIQUE INDEX hotels_name_normalized_unique ON hotels (LOWER(TRIM(name)))');
        DB::statement('CREATE UNIQUE INDEX hotels_nit_normalized_unique ON hotels (LOWER(TRIM(nit)))');
    }

    public function down(): void
    {
        Schema::dropIfExists('hotels');
    }
};

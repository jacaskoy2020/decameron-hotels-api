<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('hotel_id')->constrained('hotels')->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained('room_types')->restrictOnDelete();
            $table->foreignId('accommodation_id')->constrained('accommodations')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['hotel_id', 'room_type_id', 'accommodation_id'], 'hotel_rooms_unique_combination');
        });

        DB::statement('ALTER TABLE hotel_rooms ADD CONSTRAINT hotel_rooms_quantity_positive CHECK (quantity > 0)');
        DB::statement(
            'ALTER TABLE hotel_rooms ADD CONSTRAINT hotel_rooms_valid_type_accommodation_fk '
            .'FOREIGN KEY (room_type_id, accommodation_id) '
            .'REFERENCES room_type_accommodations (room_type_id, accommodation_id)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_rooms');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRoomsTable extends Migration
{
    public function up()
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('boarding_house_id')->constrained()->onDelete('cascade');
            $table->string('name'); // e.g. "Kamar Tipe A"
            $table->enum('type', ['putra', 'putri', 'campur'])->default('campur');
            $table->decimal('price_per_month', 12, 2);
            $table->unsignedTinyInteger('capacity')->default(1); // maks berapa orang
            $table->string('size')->nullable(); // e.g. "3x4 m²"
            // JSON: ['ac', 'kamar_mandi_dalam', 'kasur', 'lemari', 'meja_belajar']
            $table->json('specific_facilities')->nullable();
            $table->json('images')->nullable();
            $table->enum('status', ['available', 'occupied', 'maintenance'])->default('available');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('rooms');
    }
}

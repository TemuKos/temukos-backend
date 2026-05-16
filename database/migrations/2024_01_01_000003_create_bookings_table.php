<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBookingsTable extends Migration
{
    public function up()
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');       // pencari kos
            $table->foreignId('room_id')->constrained()->onDelete('cascade');
            $table->foreignId('boarding_house_id')->constrained()->onDelete('cascade'); // denormalisasi untuk query mudah
            $table->date('start_date');
            $table->unsignedTinyInteger('duration_months')->default(1);
            $table->date('end_date');
            $table->decimal('total_price', 14, 2);
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'completed'])->default('pending');
            $table->enum('payment_status', ['unpaid', 'paid', 'refunded'])->default('unpaid');
            $table->string('payment_method')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('bookings');
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNearLocationElectricityToBoardingHousesTable extends Migration
{
    public function up()
    {
        Schema::table('boarding_houses', function (Blueprint $table) {
            // JSON: ['stasiun', 'kampus', 'perkantoran']
            $table->json('near_location')->nullable()->after('rules');
            // 'included' | 'excluded' | null
            $table->string('electricity', 20)->nullable()->after('near_location');
        });
    }

    public function down()
    {
        Schema::table('boarding_houses', function (Blueprint $table) {
            $table->dropColumn(['near_location', 'electricity']);
        });
    }
}

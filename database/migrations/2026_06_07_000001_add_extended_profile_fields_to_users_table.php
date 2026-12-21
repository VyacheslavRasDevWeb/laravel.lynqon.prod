<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 100)->nullable()->after('name');
            $table->string('last_name', 100)->nullable()->after('first_name');
            $table->string('middle_name', 100)->nullable()->after('last_name');
            $table->smallInteger('birth_year')->unsigned()->nullable()->after('birth_date');
            $table->string('profession', 100)->nullable()->after('website');
            $table->string('workplace', 200)->nullable()->after('profession');
            $table->string('marital_status', 50)->nullable()->after('workplace');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'first_name', 'last_name', 'middle_name',
                'birth_year', 'profession', 'workplace', 'marital_status',
            ]);
        });
    }
};

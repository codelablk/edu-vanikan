<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('user_course_enrolments', 'conversation_id')) {
            Schema::table('user_course_enrolments', function (Blueprint $table) {
                $table->string('conversation_id')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('user_course_enrolments', 'conversation_id')) {
            Schema::table('user_course_enrolments', function (Blueprint $table) {
                $table->dropColumn('conversation_id');
            });
        }
    }
};

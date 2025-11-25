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
        if(!Schema::hasColumn('users', 'essentials_attendence_uid')){
            Schema::table('users', function (Blueprint $table) {
                $table->integer('essentials_attendence_uid')->nullable()->after('essentials_designation_id');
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
        if(Schema::hasColumn('users', 'essentials_attendence_uid')){
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('essentials_attendence_uid');
            });
        }
    }
};

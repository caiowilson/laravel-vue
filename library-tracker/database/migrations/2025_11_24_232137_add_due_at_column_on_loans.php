<?php

use App\Models\Loan;
use Illuminate\Container\Attributes\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $timeToReturn = Carbon::date(DB::raw('loaned_at'));
        $timeToReturn = Carbon::date_add($timeToReturn, '14 days');
        Schema::table('loans', function($table){
            $table->timestamp(column: 'due_at')->default( $timeToReturn);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};

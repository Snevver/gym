<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('exercise_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained()->onDelete('cascade');
            $table->date('date');
            $table->decimal('weight', 8, 2);

            // The last weight of a day is the one that counts
            $table->unique(['exercise_id', 'date']);
        });

        Schema::table('exercises', function (Blueprint $table) {
            $table->boolean('per_hand')->default(false)->after('current_weight');
        });

        // Starting point of every graph: the current weight, on the day the exercise last changed.
        DB::table('exercise_weights')->insertUsing(
            ['exercise_id', 'date', 'weight'],
            DB::table('exercises')
                ->where('current_weight', '>', 0)
                ->selectRaw('id, DATE(COALESCE(updated_at, created_at, CURRENT_TIMESTAMP)), current_weight')
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercise_weights');
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn('per_hand');
        });
    }
};

<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('match_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title')->nullable();
            $t->string('participant_a');
            $t->string('participant_b');
            $t->string('score_a', 20)->default('0');
            $t->string('score_b', 20)->default('0');
            $t->string('stage')->nullable();
            $t->string('venue')->nullable();
            $t->string('status', 20)->default('jadwal');
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_results');
    }
};

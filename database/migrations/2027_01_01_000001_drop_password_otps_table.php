<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('password_otps');
    }

    public function down(): void
    {
        if (! Schema::hasTable('password_otps')) {
            Schema::create('password_otps', function (Blueprint $table): void {
                $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
                $table->string('code_hash');
                $table->unsignedInteger('expires_at');
                $table->unsignedInteger('sent_at');
                $table->unsignedTinyInteger('attempts')->default(0);
            });
        }
    }
};

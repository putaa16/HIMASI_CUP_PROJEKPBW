<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->timestamp('expires_at')->nullable()->after('paid_at');
            $t->string('snap_token')->nullable()->after('expires_at');
            $t->string('snap_url')->nullable()->after('snap_token');
            $t->string('transaction_id')->nullable()->after('snap_url');
            $t->string('payment_type')->nullable()->after('transaction_id');
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action');
            $t->text('description')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::table('payments', function (Blueprint $t) {
            $t->dropColumn(['expires_at', 'snap_token', 'snap_url', 'transaction_id', 'payment_type']);
        });
    }
};

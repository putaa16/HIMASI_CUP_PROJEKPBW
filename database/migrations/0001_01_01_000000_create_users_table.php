<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint as T;
use Illuminate\Support\Facades\Schema as S;

return new class extends Migration {
    public function up(): void
    {
        S::create('users', function (T $t) {
            $t->id(); $t->string('name'); $t->string('phone', 16)->unique();
            $t->string('username', 30)->unique(); $t->string('password');
            $t->string('role', 20)->default('peserta'); $t->rememberToken(); $t->timestamps();
        });
        S::create('password_otps', function (T $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->string('code_hash'); $t->unsignedInteger('expires_at');
            $t->unsignedInteger('sent_at'); $t->unsignedTinyInteger('attempts')->default(0);
        });
        S::create('sessions', function (T $t) {
            $t->string('id')->primary(); $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable(); $t->text('user_agent')->nullable();
            $t->longText('payload'); $t->integer('last_activity')->index();
        });
        S::create('settings', function (T $t) { $t->string('key')->primary(); $t->text('value')->nullable(); });
        S::create('competitions', function (T $t) {
            $t->id(); $t->string('name'); $t->string('slug')->unique(); $t->text('rules')->nullable();
            $t->unsignedTinyInteger('min_members')->default(1); $t->unsignedTinyInteger('max_members')->default(1);
            $t->unsignedInteger('fee')->default(0); $t->unsignedSmallInteger('quota')->nullable();
            $t->boolean('needs_artwork')->default(false); $t->boolean('active')->default(true); $t->timestamps();
        });
        S::create('registrations', function (T $t) {
            $t->id(); $t->foreignId('user_id')->constrained(); $t->foreignId('competition_id')->constrained();
            $t->string('team_name')->nullable(); $t->string('artwork_path')->nullable();
            $t->string('file_status', 12)->default('menunggu'); $t->text('note')->nullable(); $t->timestamps();
        });
        S::create('members', function (T $t) {
            $t->id(); $t->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $t->string('name'); $t->string('ktm_path');
        });
        S::create('payments', function (T $t) {
            $t->id(); $t->foreignId('registration_id')->constrained(); $t->string('order_id')->unique();
            $t->unsignedInteger('amount'); $t->string('status', 12)->default('menunggu');
            $t->timestamp('paid_at')->nullable(); $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['payments','members','registrations','competitions','settings','sessions','password_otps','users'] as $n) S::dropIfExists($n);
    }
};

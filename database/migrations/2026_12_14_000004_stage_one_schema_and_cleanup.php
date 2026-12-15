<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('institution', 120)->nullable()->after('name');
            $table->boolean('is_active')->default(true)->after('role');
            $table->index('role');
            $table->index('is_active');
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->text('description')->nullable()->after('slug');
            $table->string('whatsapp_group_link')->nullable()->after('quota');
            $table->date('registration_start')->nullable()->after('whatsapp_group_link');
            $table->date('registration_end')->nullable()->after('registration_start');
            $table->index('active');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('registration_code', 24)->nullable()->unique()->after('id');
            $table->foreignId('verified_by')->nullable()->after('note')->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable()->after('verified_by');
            $table->unique(['user_id', 'competition_id']);
            $table->index('file_status');
        });

        // Backfill kode pendaftaran untuk data yang sudah ada
        DB::table('registrations')
            ->whereNull('registration_code')
            ->orderBy('id')
            ->get(['id', 'created_at'])
            ->each(function ($row) {
                $year = $row->created_at ? date('Y', strtotime((string) $row->created_at)) : date('Y');
                DB::table('registrations')
                    ->where('id', $row->id)
                    ->update(['registration_code' => sprintf('HCUP-%s-%05d', $year, $row->id)]);
            });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('status', 16)->default('menunggu')->change();
            $table->json('gateway_payload')->nullable()->after('payment_type');
            $table->index('status');
            $table->index(['registration_id', 'status']);
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('subject_type')->nullable()->after('action');
            $table->unsignedBigInteger('subject_id')->nullable()->after('subject_type');
            $table->string('ip_address', 45)->nullable()->after('description');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->index(['user_id', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });

        // Hapus tabel Live Pertandingan di luar ruang lingkup rancangan.md
        Schema::dropIfExists('match_results');
    }

    public function down(): void
    {
        Schema::create('match_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competition_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title')->nullable();
            $table->string('participant_a');
            $table->string('participant_b');
            $table->string('score_a', 20)->default('0');
            $table->string('score_b', 20)->default('0');
            $table->string('stage')->nullable();
            $table->string('venue')->nullable();
            $table->string('status', 20)->default('jadwal');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['subject_type', 'subject_id']);
            $table->dropColumn(['subject_type', 'subject_id', 'ip_address', 'user_agent']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['registration_id', 'status']);
            $table->dropColumn('gateway_payload');
            $table->string('status', 12)->default('menunggu')->change();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropForeign(['verified_by']);
            $table->dropUnique(['user_id', 'competition_id']);
            $table->dropIndex(['file_status']);
            $table->dropUnique(['registration_code']);
            $table->dropColumn(['registration_code', 'verified_by', 'verified_at']);
        });

        Schema::table('competitions', function (Blueprint $table) {
            $table->dropIndex(['active']);
            $table->dropColumn(['description', 'whatsapp_group_link', 'registration_start', 'registration_end']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropColumn(['institution', 'is_active']);
        });
    }
};

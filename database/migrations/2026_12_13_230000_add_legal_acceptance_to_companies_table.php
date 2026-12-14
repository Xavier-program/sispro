<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('legal_terms_accepted_at')->nullable()->after('monthly_fee');
            $table->string('legal_terms_version', 20)->nullable()->after('legal_terms_accepted_at');
            $table->timestamp('privacy_notice_accepted_at')->nullable()->after('legal_terms_version');
            $table->string('privacy_notice_version', 20)->nullable()->after('privacy_notice_accepted_at');
            $table->string('legal_accepted_by_ip', 45)->nullable()->after('privacy_notice_version');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'legal_terms_accepted_at',
                'legal_terms_version',
                'privacy_notice_accepted_at',
                'privacy_notice_version',
                'legal_accepted_by_ip',
            ]);
        });
    }
};

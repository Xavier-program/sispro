
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('terminal_token', 64)->nullable()->unique();
        });

        DB::table('companies')
            ->whereNull('terminal_token')
            ->orderBy('id')
            ->get()
            ->each(function ($company) {
                DB::table('companies')
                    ->where('id', $company->id)
                    ->update([
                        'terminal_token' => Str::random(64)
                    ]);
            });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropUnique(['terminal_token']);
            $table->dropColumn('terminal_token');
        });
    }
};


<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();

            $table->foreignId('company_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('employee_number', 30);
            $table->string('name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();

            $table->string('pin_hash');

            $table->date('hire_date')->nullable();
            $table->string('position')->nullable();
            $table->string('department')->nullable();

            $table->boolean('active')->default(true);

            $table->timestamps();

            $table->unique(
                ['company_id', 'employee_number']
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};

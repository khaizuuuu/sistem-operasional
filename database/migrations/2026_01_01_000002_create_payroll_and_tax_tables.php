<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type', 20);
            $table->boolean('is_taxable')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_salary_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained('salary_components')->restrictOnDelete();
            $table->decimal('amount', 15, 2);
            $table->timestamps();

            $table->unique(['employee_id', 'salary_component_id'], 'emp_salary_comp_unique');
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('month');
            $table->unsignedSmallInteger('year');
            $table->string('status', 30)->default('draft');
            $table->timestamps();

            $table->unique(['month', 'year']);
        });

        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->decimal('gross', 15, 2);
            $table->decimal('pph21', 15, 2);
            $table->decimal('total_deduction', 15, 2);
            $table->decimal('net_pay', 15, 2);
            $table->string('status', 30)->default('draft');
            $table->timestamps();

            $table->unique(['payroll_period_id', 'employee_id']);
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20);
            $table->decimal('amount', 15, 2);
            $table->timestamps();
        });

        Schema::create('payslip_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->string('email');
            $table->string('status', 30);
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_ter_rates', function (Blueprint $table) {
            $table->id();
            $table->string('category', 5);
            $table->decimal('min_income', 15, 2);
            $table->decimal('max_income', 15, 2)->nullable();
            $table->decimal('rate', 7, 4);
            $table->date('effective_from');
            $table->timestamps();

            $table->index(['category', 'effective_from']);
        });

        Schema::create('tax_brackets', function (Blueprint $table) {
            $table->id();
            $table->decimal('min_income', 15, 2);
            $table->decimal('max_income', 15, 2)->nullable();
            $table->decimal('rate', 7, 4);
            $table->date('effective_from');
            $table->timestamps();

            $table->index('effective_from');
        });

        Schema::create('ptkp_rates', function (Blueprint $table) {
            $table->id();
            $table->string('status', 10);
            $table->decimal('amount', 15, 2);
            $table->date('effective_from');
            $table->timestamps();

            $table->index(['status', 'effective_from']);
        });

        Schema::create('bpjs_rates', function (Blueprint $table) {
            $table->id();
            $table->string('program', 50);
            $table->decimal('company_rate', 7, 4);
            $table->decimal('employee_rate', 7, 4);
            $table->decimal('wage_cap', 15, 2)->nullable();
            $table->date('effective_from');
            $table->timestamps();

            $table->index(['program', 'effective_from']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bpjs_rates');
        Schema::dropIfExists('ptkp_rates');
        Schema::dropIfExists('tax_brackets');
        Schema::dropIfExists('tax_ter_rates');
        Schema::dropIfExists('payslip_deliveries');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payrolls');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('employee_salary_components');
        Schema::dropIfExists('salary_components');
    }
};

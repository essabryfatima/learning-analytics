<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->string('original_name');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('created_rows')->default(0);
            $table->unsignedInteger('updated_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('import_errors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->string('column', 50)->nullable();
            $table->string('value')->nullable();
            $table->string('message');
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained()->restrictOnDelete();
            $table->string('label', 100);
            $table->decimal('score', 4, 2);
            $table->decimal('coefficient', 4, 2)->default(1);
            $table->date('graded_on');
            $table->foreignId('import_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'module_id', 'label']);
            $table->index(['student_id', 'graded_on']);
        });

        Schema::create('absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained()->restrictOnDelete();
            $table->date('absent_on');
            $table->decimal('hours', 4, 2);
            $table->boolean('is_justified')->default(false);
            $table->foreignId('import_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'module_id', 'absent_on']);
            $table->index(['student_id', 'absent_on']);
        });

        Schema::create('platform_logins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->dateTime('logged_in_at');
            $table->unsignedSmallInteger('duration_minutes')->default(0);
            $table->foreignId('import_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'logged_in_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_logins');
        Schema::dropIfExists('absences');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('import_errors');
        Schema::dropIfExists('import_batches');
    }
};

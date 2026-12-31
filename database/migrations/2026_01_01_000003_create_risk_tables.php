<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_rules', function (Blueprint $table) {
            $table->id();
            $table->string('factor', 30)->unique();
            $table->unsignedTinyInteger('weight');
            $table->decimal('start_threshold', 6, 2);
            $table->decimal('critical_threshold', 6, 2);
            $table->boolean('is_active')->default(true);
            $table->text('recommendation');
            $table->text('critical_recommendation');
            $table->timestamps();
        });

        Schema::create('risk_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('medium_threshold')->default(30);
            $table->unsignedTinyInteger('high_threshold')->default(60);
            $table->unsignedSmallInteger('window_days')->default(90);
            $table->unsignedTinyInteger('min_active_days')->default(2);
            $table->unsignedTinyInteger('score_jump')->default(15);
            $table->boolean('count_justified_absences')->default(true);
            $table->boolean('vigilance_rule')->default(true);
            $table->timestamps();
        });

        Schema::create('risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('assessed_on');
            $table->decimal('score', 5, 2)->nullable();
            $table->string('level', 10)->nullable();
            $table->decimal('coverage', 5, 2);
            $table->json('indicators');
            $table->json('factors');
            $table->timestamps();
            $table->unique(['student_id', 'assessed_on']);
            $table->index(['assessed_on', 'level']);
        });

        Schema::create('risk_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('risk_assessment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('previous_level', 10)->nullable();
            $table->string('level', 10);
            $table->decimal('previous_score', 5, 2)->nullable();
            $table->decimal('score', 5, 2);
            $table->string('message', 500);
            $table->date('raised_on')->index();
            $table->string('status', 20)->default('nouvelle')->index();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('handled_at')->nullable();
            $table->text('follow_up_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_alerts');
        Schema::dropIfExists('risk_assessments');
        Schema::dropIfExists('risk_settings');
        Schema::dropIfExists('risk_rules');
    }
};

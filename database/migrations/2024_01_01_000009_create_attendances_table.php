<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('shift_id')->nullable()->constrained()->onDelete('set null');
            $table->timestamp('check_in');
            $table->timestamp('check_out')->nullable();
            $table->string('check_in_location')->nullable();
            $table->string('check_out_location')->nullable();
            $table->string('check_in_photo')->nullable();
            $table->string('check_out_photo')->nullable();
            $table->enum('status', ['present', 'late', 'absent', 'half-day', 'sick', 'on-duty'])->default('present');
            $table->text('notes')->nullable();
            $table->integer('work_duration')->default(0); // in minutes
            $table->integer('overtime_duration')->default(0); // in minutes
            $table->integer('late_duration')->default(0); // in minutes
            $table->timestamps();

            $table->index('user_id');
            $table->index('check_in');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};

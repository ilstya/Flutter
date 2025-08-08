<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('model_type', ['griyajahit', 'custom']);
            $table->string('clothing_type');
            $table->enum('material_source', ['sendiri', 'griyajahit']);
            $table->string('design_file')->nullable();
            $table->dateTime('schedule_date')->nullable();

            // FIXED: Updated enum values to match blade template
            $table->enum('status', [
                'pending',
                'schedule_requested',
                'schedule_confirmed',
                'measured',
                'quoted',
                'waiting_payment',
                'payment_verification',
                'paid',
                'on_progress',      // CHANGED from 'in_progress' to 'on_progress'
                'finished',         // CHANGED from 'completed' to 'finished'
                'cancelled',
                'rejected'
            ])->default('pending');

            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable(); // Added for admin notes
            $table->datetime('finished_at')->nullable(); // Added for completion tracking
            $table->datetime('cancelled_at')->nullable(); // Added for cancellation tracking
            $table->string('cancel_reason')->nullable(); // Added for cancellation reason
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('aid_requests')->cascadeOnDelete();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 20); // App\Enums\ReviewDecision
            $table->text('comments')->nullable();
            $table->timestamp('reviewed_at')->useCurrent();

            $table->index(['request_id', 'reviewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_reviews');
    }
};

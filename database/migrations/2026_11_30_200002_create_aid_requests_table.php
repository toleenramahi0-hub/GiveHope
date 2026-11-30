<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aid_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('beneficiary_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('support_type', 20);                 // App\Enums\SupportType
            $table->decimal('target_amount', 12, 2)->nullable(); // required when financial
            $table->decimal('amount_raised', 12, 2)->default(0);
            $table->unsignedInteger('people_count')->default(1);
            $table->string('general_location')->nullable();     // never an exact address
            $table->string('urgency', 10)->default('medium');   // App\Enums\Urgency
            $table->string('status', 20)->default('pending')->index(); // App\Enums\RequestStatus
            $table->text('rejection_reason')->nullable();       // shown to the beneficiary
            $table->text('admin_note')->nullable();             // latest "more info needed" message
            $table->boolean('possible_duplicate')->default(false)->index();
            $table->timestamps();

            $table->index(['beneficiary_id', 'category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aid_requests');
    }
};

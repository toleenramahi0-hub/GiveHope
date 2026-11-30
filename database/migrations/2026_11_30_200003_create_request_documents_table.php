<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('aid_requests')->cascadeOnDelete();
            $table->string('original_name');
            $table->string('file_path');      // path on the private "local" disk
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size'); // bytes
            $table->timestamp('uploaded_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_documents');
    }
};

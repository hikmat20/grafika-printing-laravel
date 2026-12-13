<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('proof_status', 20)->nullable()->after('customer_confirmed_at');
            $table->text('proof_note')->nullable()->after('proof_status');
            $table->timestamp('proof_requested_at')->nullable()->after('proof_note');
            $table->timestamp('proof_approved_at')->nullable()->after('proof_requested_at');
        });

        Schema::create('order_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('uploaded_by', 20)->default('customer');
            $table->string('type', 20)->default('artwork');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_files');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['proof_status', 'proof_note', 'proof_requested_at', 'proof_approved_at']);
        });
    }
};

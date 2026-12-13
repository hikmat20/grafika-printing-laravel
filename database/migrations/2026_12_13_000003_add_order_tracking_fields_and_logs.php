<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->integer('price_adjustment')->default(0)->after('total');
            $table->string('price_adjustment_reason')->nullable()->after('price_adjustment');
            $table->timestamp('completed_at')->nullable()->after('cancelled_at');
            $table->timestamp('customer_confirmed_at')->nullable()->after('completed_at');
        });

        Schema::create('order_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->nullable();
            $table->string('title');
            $table->text('note')->nullable();
            $table->string('actor', 20)->default('system');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_logs');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['price_adjustment', 'price_adjustment_reason', 'completed_at', 'customer_confirmed_at']);
        });
    }
};

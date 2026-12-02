<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('province');
            $table->string('city');
            $table->string('group', 40);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('services', function (Blueprint $table) {
            $table->unsignedInteger('weight_gram')->nullable()->after('eta');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('subtotal')->default(0)->after('status');
            $table->unsignedBigInteger('shipping_cost')->default(0)->after('subtotal');
            $table->string('delivery', 10)->default('pickup')->after('shipping_cost');
            $table->unsignedBigInteger('region_id')->nullable()->index()->after('delivery');
            $table->text('address')->nullable()->after('region_id');
            $table->string('postal', 10)->nullable()->after('address');
            $table->string('courier')->nullable()->after('postal');
            $table->string('courier_code', 40)->nullable()->after('courier');
            $table->unsignedInteger('weight_gram')->default(0)->after('courier_code');
            $table->string('eta')->nullable()->after('weight_gram');
            $table->string('resi', 80)->nullable()->after('eta');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'shipping_cost', 'delivery', 'region_id', 'address', 'postal', 'courier', 'courier_code', 'weight_gram', 'eta', 'resi']);
        });
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('weight_gram');
        });
        Schema::dropIfExists('regions');
    }
};

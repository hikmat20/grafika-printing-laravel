<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('icon')->default('layers');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('name');
            $table->boolean('featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('image')->nullable();
            $table->string('image_alt')->nullable();
            $table->string('short', 500)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('price_from')->default(0);
            $table->string('unit')->default('pcs');
            $table->string('eta')->nullable();
            $table->json('specs')->nullable();
            $table->json('options')->nullable();
            $table->json('pricing')->nullable();
            $table->json('faqs')->nullable();
            $table->json('related')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category')->nullable();
            $table->string('image')->nullable();
            $table->string('image_alt')->nullable();
            $table->text('description')->nullable();
            $table->string('client')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('role')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('text');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('faq_groups', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('icon')->default('circle-help');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_group_id')->constrained('faq_groups')->cascadeOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category')->nullable();
            $table->date('published_at')->nullable();
            $table->string('author')->nullable();
            $table->unsignedSmallInteger('read_time')->default(3);
            $table->string('image')->nullable();
            $table->string('image_alt')->nullable();
            $table->text('excerpt')->nullable();
            $table->json('body')->nullable();
            $table->json('services')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('banners', function (Blueprint $table) {
            $table->id();
            $table->string('eyebrow')->nullable();
            $table->string('title');
            $table->string('text', 500)->nullable();
            $table->string('image')->nullable();
            $table->string('image_alt')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['banners', 'articles', 'faqs', 'faq_groups', 'testimonials', 'portfolio_items', 'services', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('advertisements', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20);
            $table->string('eyebrow')->nullable();
            $table->string('eyebrow_en')->nullable();
            $table->string('title');
            $table->string('title_en')->nullable();
            $table->text('description')->nullable();
            $table->text('description_en')->nullable();
            $table->json('bullets')->nullable();
            $table->json('bullets_en')->nullable();
            $table->string('cta_label')->nullable();
            $table->string('cta_label_en')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->unsignedBigInteger('book_id')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('book_id')->references('id')->on('books')->nullOnDelete();
            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('advertisements');
    }
};

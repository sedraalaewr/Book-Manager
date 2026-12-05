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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
<<<<<<< HEAD
            $table->string('title');
            $table->string('image')->nullable();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->string('author');
            $table->integer('quantity');
            $table->decimal('price',8,2);
=======
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->string('title')->index();
            $table->string('author')->index();
            $table->integer('quantity')->default(0);
            $table->decimal('price', 8, 2);
>>>>>>> a56bd42fc4ca330c5f5eae6d62cbdd51bfa08118
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};

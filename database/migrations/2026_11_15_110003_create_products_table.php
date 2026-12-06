<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('sku', 64)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('compare_at_price', 10, 2)->nullable();
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('stock')->default(0);
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'status']);
            $table->index(['status', 'created_at']);
            $table->fullText(['name', 'description'], 'products_fulltext_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

// Limites documentées :
// - Le slug est unique sur toutes les lignes, y compris celles en soft delete.
//   La réutilisation du slug d'un produit supprimé (doucement) doit être gérée
//   au niveau applicatif (vérification avec trashed inclus ou suffixe).
// - Le stock reste toujours >= 0 ; le décrément atomique est appliqué en P4.

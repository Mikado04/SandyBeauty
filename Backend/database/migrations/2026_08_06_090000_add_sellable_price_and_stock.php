<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rend le catalogue vendable.
 *
 * `price_min` / `price_max` décrivent une fourchette, utile à l'affichage mais
 * inexploitable pour une ligne de commande : il faut un prix unitaire unique.
 * D'où `price`, exposé en `price.current` dans l'API.
 *
 * `stock_quantity` est nullable et cette nuance est le cœur du choix : `null`
 * signifie « stock non suivi », et seul `in_stock` décide alors de la
 * disponibilité. Les références dont on veut compter les unités reçoivent une
 * valeur. Cela évite d'imposer un inventaire exhaustif sur les 37 produits et
 * 158 variantes pour pouvoir vendre.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('price_max')
                ->comment('Prix unitaire de vente. NULL = non vendable en ligne.');
            $table->unsignedInteger('stock_quantity')->nullable()->after('in_stock')
                ->comment('NULL = stock non suivi, in_stock fait foi.');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('price_max')
                ->comment('Prix unitaire de vente. Prime sur celui du produit.');
            $table->unsignedInteger('stock_quantity')->nullable()->after('in_stock')
                ->comment('NULL = stock non suivi, in_stock fait foi.');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['price', 'stock_quantity']);
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn(['price', 'stock_quantity']);
        });
    }
};

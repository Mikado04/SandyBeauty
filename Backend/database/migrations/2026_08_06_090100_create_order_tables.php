<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Référence lisible communiquée au client (SB-2026-000042). Plus
            // parlante qu'un id au téléphone ou sur WhatsApp.
            //
            // Nullable parce qu'elle se déduit de l'`id`, donc après insertion :
            // la remplir avant exigerait un compteur séparé, et donc de gérer une
            // course entre deux commandes simultanées. Elle est renseignée dans la
            // même transaction que la création, la fenêtre à NULL n'est jamais
            // visible de l'extérieur.
            $table->string('reference', 24)->nullable()->unique();
            $table->string('status', 30)->default('pending');

            // Total recalculé par le serveur à partir des lignes. Jamais issu du
            // client, et figé : il doit rester celui qui a été accepté.
            $table->decimal('total', 12, 2);
            $table->string('currency', 10)->default('FCFA');

            // Coordonnées recopiées à la commande. Le client peut changer son
            // profil ou son adresse plus tard : la commande doit garder celles
            // sur lesquelles la livraison a été convenue.
            $table->string('customer_name');
            $table->string('customer_phone', 50);
            $table->string('customer_email')->nullable();
            $table->text('delivery_address');
            $table->text('notes')->nullable();

            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();

            // nullOnDelete et non cascadeOnDelete : retirer un produit du
            // catalogue ne doit pas amputer une commande déjà passée. Le lien se
            // casse, l'instantané ci-dessous reste.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();

            // Instantané au moment de la commande. C'est ce qui rend une commande
            // opposable : un prix qui augmente, un produit renommé ou supprimé ne
            // réécrivent pas l'historique.
            $table->string('product_name');
            $table->string('product_code', 50);
            $table->string('variant_name')->nullable();

            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 2);

            $table->timestamps();

            $table->index('product_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};

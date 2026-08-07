<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogue bilingue — espagnol principal, français secondaire.
 *
 * Sandy Beauty S.L. vend en Guinée Équatoriale, dont la langue officielle
 * principale est l'espagnol. Le contenu existant ayant été rédigé en français,
 * on ajoute des colonnes `_es` à côté plutôt que de convertir les colonnes en
 * JSON multilingue.
 *
 * Pourquoi l'ajout plutôt que la conversion :
 *   - aucune transformation des 37 produits et 158 déclinaisons déjà en base,
 *     donc aucun risque de perte ;
 *   - la recherche `?q=` reste du SQL ordinaire sur deux colonnes, là où des
 *     colonnes JSON imposeraient des extractions au comportement variable
 *     entre MySQL et SQLite ;
 *   - la forme de l'API ne bouge pas : `name` reste une chaîne, c'est le
 *     serveur qui choisit laquelle.
 *
 * Asymétrie assumée : la colonne sans suffixe porte le **français**, alors que
 * l'espagnol est la langue principale. C'est un héritage du contenu existant,
 * et le renommer aurait touché les modèles, les ressources, l'instantané du
 * catalogue et deux cents tests pour un gain cosmétique.
 *
 * `format` n'est pas traduit : « 50 ml » ne dépend pas de la langue.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('collections', function (Blueprint $table) {
            $table->string('name_es')->nullable()->after('name');
            $table->text('positioning_es')->nullable()->after('positioning');
            $table->string('packaging_es')->nullable()->after('packaging');
            $table->string('price_positioning_es')->nullable()->after('price_positioning');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_es')->nullable()->after('name');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('name_es')->nullable()->after('name');
            $table->text('positioning_es')->nullable()->after('positioning');
            $table->text('description_es')->nullable()->after('description');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('variant_name_es')->nullable()->after('variant_name');
            $table->string('formulation_es')->nullable()->after('formulation');
            $table->json('specs_es')->nullable()->after('specs');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->string('alt_es')->nullable()->after('alt');
        });

        Schema::table('company_info', function (Blueprint $table) {
            $table->text('tagline_es')->nullable()->after('tagline');
            $table->text('copyright_es')->nullable()->after('copyright');
        });
    }

    public function down(): void
    {
        Schema::table('collections', fn (Blueprint $t) => $t->dropColumn(
            ['name_es', 'positioning_es', 'packaging_es', 'price_positioning_es']
        ));
        Schema::table('categories', fn (Blueprint $t) => $t->dropColumn('name_es'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn(
            ['name_es', 'positioning_es', 'description_es']
        ));
        Schema::table('product_variants', fn (Blueprint $t) => $t->dropColumn(
            ['variant_name_es', 'formulation_es', 'specs_es']
        ));
        Schema::table('product_images', fn (Blueprint $t) => $t->dropColumn('alt_es'));
        Schema::table('company_info', fn (Blueprint $t) => $t->dropColumn(['tagline_es', 'copyright_es']));
    }
};

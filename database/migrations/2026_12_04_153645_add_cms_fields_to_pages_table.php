<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fixed pages keep their `key`; pages made from the admin CMS have no key
     * and are addressed by `slug` instead.
     */
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->string('key')->nullable()->change();
            $table->string('slug')->nullable()->unique()->after('key');
            $table->longText('custom_html')->nullable()->after('body');
            $table->boolean('is_published')->default(true)->after('custom_html');
            $table->boolean('show_in_menu')->default(false)->after('is_published');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'custom_html', 'is_published', 'show_in_menu']);
        });
    }
};

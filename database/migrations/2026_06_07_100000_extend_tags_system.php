<?php

use App\Models\Tag;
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
        Schema::table('tags', function (Blueprint $table) {
            $table->string('tag_category')->nullable()->after('slug');
            $table->string('color')->nullable()->after('tag_category');

            $table->index(['vault_id', 'name']);
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(Tag::class)->constrained()->cascadeOnDelete();
            $table->string('taggable_type');
            $table->string('taggable_id');
            $table->timestamps();

            $table->unique(['tag_id', 'taggable_id', 'taggable_type'], 'taggables_unique');
            $table->index(['taggable_id', 'taggable_type'], 'taggables_taggable_index');
            $table->index('tag_id', 'taggables_tag_id_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('taggables');

        Schema::table('tags', function (Blueprint $table) {
            $table->dropIndex(['vault_id', 'name']);
            $table->dropColumn(['tag_category', 'color']);
        });
    }
};

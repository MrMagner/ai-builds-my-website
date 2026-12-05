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
    Schema::create('sites', function (Blueprint $table) {
        $table->id();
        $table->string('slug')->unique();
        $table->string('business_name')->nullable();
        $table->string('city')->nullable();
        $table->string('status')->default('draft');
        $table->string('theme_color')->default('#2563eb');
        $table->json('verified_facts')->nullable();
        $table->json('pending_questions')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sites');
    }
};

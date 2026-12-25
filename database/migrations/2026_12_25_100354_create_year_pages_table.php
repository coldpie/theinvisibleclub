<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('year_pages', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->text('intro')->nullable();
            $table->text('outro')->nullable();
            $table->text('legend_link')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('year_pages');
    }
};

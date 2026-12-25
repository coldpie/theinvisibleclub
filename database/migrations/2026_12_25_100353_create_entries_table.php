<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->boolean('date_is_approximate')->default(false);
            $table->unsignedBigInteger('position')->default(0);
            $table->string('medium', 32);
            $table->text('title')->nullable();
            $table->text('url')->nullable();
            $table->boolean('abandoned')->default(false);
            $table->string('author')->nullable();
            $table->text('note')->nullable();
            $table->date('started_on')->nullable();
            $table->string('emoji', 32)->nullable();
            $table->text('quote')->nullable();
            $table->text('thought')->nullable();
            $table->text('body')->nullable();
            $table->string('source', 16)->default('web');
            $table->timestamps();

            $table->index(['date', 'position']);
            $table->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};

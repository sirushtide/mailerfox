<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mortgage_rate_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->date('source_date')->nullable();
            $table->timestamp('captured_at');
            $table->json('rates');
            $table->timestamps();
            $table->index('captured_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mortgage_rate_snapshots');
    }
};

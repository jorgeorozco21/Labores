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
        Schema::create('historial_bajas_equipos_computo', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('id_computadora');
            $table->string('descripcion');
            $table->timestamps();

            $table->foreign('id_computadora')->references('id')->on('computadoras')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_bajas_equipos_computo');
    }
};

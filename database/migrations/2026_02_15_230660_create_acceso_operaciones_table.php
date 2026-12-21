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
        Schema::create('accesos_operaciones', function (Blueprint $table) {
            $table->id();
            $table->string("nombre");
            $table->string("descripcion");
            $table->unsignedBigInteger("id_grupo_creador")->nullable();
            $table->unsignedBigInteger("id_institucion")->nullable();
            $table->timestamps();

            $table->foreign('id_grupo_creador')->references('id')->on('grupos')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('id_institucion')->references('id')->on('instituciones')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acceso_operaciones');
    }
};

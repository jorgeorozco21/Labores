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
        Schema::create('grupo_usuarios', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger("id_grupo");
            $table->unsignedBigInteger("id_usuario");
            $table->timestamps();

            $table->foreign("id_grupo")->references("id")->on("grupos")->onDelete("cascade")->onUpdate("cascade");
            $table->foreign("id_usuario")->references("id")->on("usuarios")->onDelete("cascade")->onUpdate("cascade");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grupo_usuarios');
    }
};

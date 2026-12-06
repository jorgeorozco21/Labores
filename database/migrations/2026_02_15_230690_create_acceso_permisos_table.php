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
        Schema::create('accesos_permisos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("id_permiso");
            $table->unsignedBigInteger("id_acceso");
            $table->timestamps();

            $table->foreign("id_permiso")->references("id")->on("permisos")->onDelete("cascade")->onUpdate("cascade");
            $table->foreign("id_acceso")->references("id")->on("accesos_operaciones")->onDelete("cascade")->onUpdate("cascade");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acceso_permisos');
    }
};

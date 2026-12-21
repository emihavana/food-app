<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category')->default('Lunch')->index();
            $t->string('description')->nullable();
            $t->unsignedInteger('price');                 // KES
            $t->string('image')->nullable();              // path on the public disk
            $t->boolean('is_available')->default(true);
            $t->timestamps();
            $t->softDeletes();                            // deleting a food keeps old orders intact
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};

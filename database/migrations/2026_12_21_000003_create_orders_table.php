<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('phone', 12);                      // number that receives the M-Pesa prompt and WhatsApp
            $t->unsignedInteger('total');
            $t->string('status', 20)->default('pending')->index(); // pending | paid | collected | failed
            $t->string('pickup_code', 6)->nullable()->unique();
            $t->string('checkout_request_id')->nullable()->index();
            $t->string('mpesa_receipt')->nullable();
            $t->timestamps();
            $t->softDeletes();                            // "clearing" an order hides it but keeps sales history
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sparko_billing_details', function (Blueprint $table): void {
            $table->id();
            $table->string('billable_type');
            $table->string('billable_id');
            $table->string('billing_name');
            $table->string('billing_email');
            $table->string('billing_address')->nullable();
            $table->string('invoice_email')->nullable();
            $table->timestamps();
            $table->unique(['billable_type', 'billable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sparko_billing_details');
    }
};

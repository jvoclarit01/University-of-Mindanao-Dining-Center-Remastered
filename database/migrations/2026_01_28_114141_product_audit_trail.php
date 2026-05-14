<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            // Free-form string so audit phrases (e.g. "Wasted 3 units. Reason: spillage")
            // fit. Originally an ENUM('added','edited','deleted') — that was widened to
            // VARCHAR(255) by migration 2026_02_13_000000_change_action_column_type_...
            // on MySQL. We relax the source column here so SQLite test runs and any
            // future fresh deployments get the correct type from the start.
            $table->string('action', 255);
            $table->decimal('old_price', 10,2)->nullable();
            $table->decimal('new_price', 10,2)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('product_audit_logs');
    }
};
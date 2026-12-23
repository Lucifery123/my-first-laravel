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
        Schema::create('role_changes', function (Blueprint $table) {
            $table->id();
            // No foreign keys: the history must survive when an account is deleted.
            // An empty actor means the change was made from the terminal.
            $table->unsignedBigInteger('actor_id')->nullable()->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('from_role', 20)->nullable();
            $table->string('to_role', 20);
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('role_changes');
    }
};

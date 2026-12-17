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
        Schema::create('membership_roles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('membership_id');
            $table->uuid('functional_role_id');
            $table->timestamp('assigned_at')->nullable();

            $table->foreign('membership_id')
                ->references('id')
                ->on('memberships')
                ->cascadeOnDelete();
            $table->foreign('functional_role_id')
                ->references('id')
                ->on('functional_roles')
                ->cascadeOnDelete();

            $table->unique(['membership_id', 'functional_role_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_roles');
    }
};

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
        Schema::create('attachment_permissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('attachment_id');
            $table->uuid('target_group_id')->nullable();
            $table->uuid('target_role_id')->nullable();
            $table->uuid('target_user_id')->nullable();
            $table->string('access_level'); // enum ?? "view" "edit"

            $table->foreign('attachment_id')
                ->references('id')
                ->on('attachments')
                ->cascadeOnDelete();
            $table->foreign('target_group_id')
                ->references('id')
                ->on('groups')
                ->cascadeOnDelete();
            $table->foreign('target_role_id')
                ->references('id')
                ->on('functional_roles')
                ->cascadeOnDelete();
            $table->foreign('target_user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attachment_permissions');
    }
};

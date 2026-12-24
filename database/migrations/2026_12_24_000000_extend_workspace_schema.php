<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('groups', function (Blueprint $table) {
            $table->string('abbreviation')->nullable();
            $table->text('description')->nullable();
            $table->string('invite_code')->nullable()->unique();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('periods', function (Blueprint $table) {
            $table->boolean('is_active')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('functional_roles', function (Blueprint $table) {
            $table->uuid('period_id')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('functional_roles', function (Blueprint $table) {
            $table->foreign('period_id')->references('id')->on('periods')->cascadeOnDelete();
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->string('category')->nullable();
            $table->uuid('uploaded_by_id')->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->foreign('uploaded_by_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email');
            $table->uuid('group_id');
            $table->uuid('period_id');
            $table->uuid('functional_role_id')->nullable();
            $table->uuid('invited_by');
            $table->string('token');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->foreign('group_id')->references('id')->on('groups')->cascadeOnDelete();
            $table->foreign('period_id')->references('id')->on('periods')->cascadeOnDelete();
            $table->foreign('functional_role_id')->references('id')->on('functional_roles')->cascadeOnDelete();
            $table->foreign('invited_by')->references('id')->on('users')->cascadeOnDelete();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::dropIfExists('invitations');

        Schema::table('attachments', function (Blueprint $table) {
            $table->dropForeign(['uploaded_by_id']);
            $table->dropColumn(['category', 'uploaded_by_id', 'mime_type', 'file_size', 'updated_at']);
        });

        Schema::table('functional_roles', function (Blueprint $table) {
            $table->dropForeign(['period_id']);
            $table->dropColumn(['period_id', 'updated_at']);
        });

        Schema::table('periods', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'created_at', 'updated_at']);
        });

        Schema::table('groups', function (Blueprint $table) {
            $table->dropColumn(['abbreviation', 'description', 'invite_code', 'updated_at']);
        });
    }

    private function backfill(): void
    {
        // Latest period per "period owner group" becomes active.
        // Periods are expected to live on root groups; for legacy rows on
        // child groups, walk ancestors to the root and activate there too
        // if that root has no active period yet.
        $groups = DB::table('groups')->get()->keyBy('id');
        $rootOf = function ($groupId) use ($groups) {
            $current = $groups->get($groupId);
            $seen = [];
            while ($current && $current->parent_id && ! isset($seen[$current->id])) {
                $seen[$current->id] = true;
                $current = $groups->get($current->parent_id);
            }

            return $current?->id ?? $groupId;
        };

        $now = now();
        $periods = DB::table('periods')->orderBy('start_time')->orderBy('created_at')->get();
        $latestByRoot = [];
        foreach ($periods as $period) {
            // created_at may be null on legacy rows; rowid order approximates insertion.
            $latestByRoot[$rootOf($period->group_id)] = $period;
        }
        foreach ($latestByRoot as $period) {
            DB::table('periods')->where('id', $period->id)->update([
                'is_active' => true,
                'created_at' => $period->created_at ?? $now,
                'updated_at' => $now,
            ]);
        }
        DB::table('periods')->whereNull('created_at')->update(['created_at' => $now, 'updated_at' => $now]);

        // Functional roles: point at the active (or latest) period of their org root.
        $activeByRoot = [];
        foreach (DB::table('periods')->where('is_active', true)->get() as $period) {
            $activeByRoot[$rootOf($period->group_id)] = $period->id;
        }
        foreach (DB::table('functional_roles')->get() as $role) {
            $rootId = $rootOf($role->group_id);
            if (isset($activeByRoot[$rootId])) {
                DB::table('functional_roles')->where('id', $role->id)->update([
                    'period_id' => $activeByRoot[$rootId],
                    'updated_at' => $now,
                ]);
            }
        }
    }
};

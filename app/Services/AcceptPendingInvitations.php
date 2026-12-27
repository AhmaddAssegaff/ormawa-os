<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcceptPendingInvitations
{
    public function handle(User $user): void
    {
        $email = mb_strtolower(trim($user->email));

        $invitations = Invitation::query()
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->get();

        if ($invitations->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($user, $invitations) {
            foreach ($invitations as $invitation) {
                $membership = Membership::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'group_id' => $invitation->group_id,
                        'period_id' => $invitation->period_id,
                    ],
                    ['joined_at' => now()],
                );

                if ($invitation->functional_role_id) {
                    $membership->functionalRoles()->syncWithoutDetaching([
                        $invitation->functional_role_id => ['assigned_at' => now()],
                    ]);
                }

                $invitation->forceFill(['accepted_at' => now()])->save();
            }
        });
    }
}

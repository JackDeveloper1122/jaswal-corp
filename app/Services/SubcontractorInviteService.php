<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserComplianceDocument;
use App\Support\Notifier;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SubcontractorInviteService
{
    /**
     * Create a brand-new sub-contractor account with no usable password and
     * send them an invite to set their own. Optional compliance certificate
     * rows (name/type only — no file yet) are attached and their names are
     * surfaced back to the subcontractor in the invite itself.
     *
     * @param  array<int, array{name?: string, type?: string}>  $complianceCerts
     */
    public function createAndInvite(string $name, string $email, array $complianceCerts = [], ?int $createdBy = null): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make(Str::random(40)),
            'type' => 'sub-contractor',
        ]);

        foreach ($complianceCerts as $cert) {
            if (empty($cert['name'])) {
                continue;
            }

            UserComplianceDocument::create([
                'user_id' => $user->id,
                'created_by' => $createdBy,
                'name' => $cert['name'],
                'type' => $cert['type'] ?? 'other',
                'file_path' => null,
                'issue_date' => null,
                'expiry_date' => null,
            ]);
        }

        $this->sendInvite($user);

        return $user;
    }

    /**
     * (Re)issue an invite link for an existing sub-contractor account —
     * used both right after creation and whenever a GC wants to resend it.
     */
    public function sendInvite(User $user): void
    {
        $token = Str::random(64);

        $user->update([
            'invite_token' => $token,
            'invite_token_expires_at' => now()->addDays(7),
        ]);

        $complianceNames = $user->complianceDocuments()->pluck('name')->filter()->values()->all();

        $body = 'An account has been created for you as a Sub-Contractor on Jaswal Corp.';

        if (! empty($complianceNames)) {
            $body .= ' Required compliance documents: '.implode(', ', $complianceNames).'.';
        }

        $body .= ' Click below to set your password and get started.';

        Notifier::send(
            [$user],
            'Welcome to Jaswal Corp — Set Your Password',
            $body,
            fn ($u) => route('invite.accept', $u->invite_token),
            'fa-user-plus',
            'success'
        );
    }
}

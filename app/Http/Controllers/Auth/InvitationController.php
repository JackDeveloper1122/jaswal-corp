<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\RoleRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class InvitationController extends Controller
{
    private function findValidInvite(string $token): ?User
    {
        return User::where('invite_token', $token)
            ->where('invite_token_expires_at', '>', now())
            ->first();
    }

    public function accept(string $token)
    {
        $user = $this->findValidInvite($token);

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'This invitation link is invalid or has expired. Please ask your GC to resend it.');
        }

        $complianceDocs = $user->complianceDocuments()->get();

        return view('auth.invite', [
            'user' => $user,
            'token' => $token,
            'complianceDocs' => $complianceDocs,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $user = $this->findValidInvite($token);

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'This invitation link is invalid or has expired. Please ask your GC to resend it.');
        }

        $validated = $request->validate([
            'password' => 'required|confirmed|min:8',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
            'invite_token' => null,
            'invite_token_expires_at' => null,
            'is_active' => true,
        ]);

        Auth::login($user);

        return redirect(RoleRedirect::dashboardUrl($user))
            ->with('success', 'Password set — welcome to Jaswal Corp!');
    }
}

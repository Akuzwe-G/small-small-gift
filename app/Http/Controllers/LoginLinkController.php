<?php

namespace App\Http\Controllers;

use App\Mail\LoginInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginLinkController extends Controller
{
    public function request(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $email = strtolower(trim($validated['email']));
        if (in_array($email, config('gift.emails'), true) && config('gift.send_mail')) {
            $token = Str::random(64);
            DB::table('login_links')->updateOrInsert(['email' => $email], [
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addMinutes(15),
            ]);
            $url = route('login.confirm', ['token' => $token]);
            Mail::to($email)->send(new LoginInvitation($url));
        }

        return back()->with('status', 'If this address has access and email is enabled, a sign-in link is on its way.');
    }

    public function confirm(string $token): View
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{64}$/', $token), 404);

        return view('confirm', compact('token'));
    }

    public function consume(Request $request, string $token): RedirectResponse
    {
        $email = DB::transaction(function () use ($token): ?string {
            $link = DB::table('login_links')->where('token_hash', hash('sha256', $token))->first();
            if (! $link || now()->greaterThanOrEqualTo($link->expires_at) || ! in_array($link->email, config('gift.emails'), true)) {
                return null;
            }
            $deleted = DB::table('login_links')->where('id', $link->id)->where('token_hash', hash('sha256', $token))->delete();

            return $deleted === 1 ? $link->email : null;
        });
        if (! $email) {
            return redirect()->route('login')->with('status', 'That link has expired or already been used. Please request another.');
        }
        $request->session()->regenerate();
        $request->session()->put('gift_email', $email);

        return redirect()->route('gift');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function index(): View
    {
        $currentSessionId = session()->getId();
        $lifetime = config('session.lifetime', 120);

        $sessions = DB::table('sessions')
            ->where('user_id', Auth::id())
            ->where('last_activity', '>=', now()->subMinutes($lifetime)->timestamp)
            ->orderByDesc('last_activity')
            ->get();

        return view('account.sessions', compact('sessions', 'currentSessionId'));
    }

    public function destroy(Request $request, string $id): RedirectResponse
    {
        if ($id === $request->session()->getId()) {
            return back()->withErrors(['session' => 'Sesi yang sedang digunakan tidak dapat diakhiri.']);
        }

        $session = DB::table('sessions')
            ->where('id', $id)
            ->where('user_id', Auth::id())
            ->first();

        if (! $session) {
            return back()->withErrors(['session' => 'Sesi tidak ditemukan atau sudah berakhir.']);
        }

        DB::table('sessions')->where('id', $id)->where('user_id', Auth::id())->delete();

        return back()->with('status', 'Sesi dari perangkat lain berhasil diakhiri.');
    }
}

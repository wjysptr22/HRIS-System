<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function admin(Request $request): View
    {
        $activities = ActivityLog::with('user')
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->filled('activity'), fn ($q) => $q->where('activity', $request->activity))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->search.'%';
                $q->where(function ($sub) use ($term) {
                    $sub->where('description', 'like', $term)
                        ->orWhere('ip_address', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('username', 'like', $term)->orWhere('email', 'like', $term));
                });
            })
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $users = User::orderBy('username')->get(['id', 'username']);
        $activityTypes = ActivityLog::query()->distinct()->orderBy('activity')->pluck('activity');

        return view('account.activity-log-admin', compact('activities', 'users', 'activityTypes'));
    }
}

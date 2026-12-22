<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MyProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('role');

        $employee = $user->employee?->load([
            'department',
            'position',
            'salaryRates' => fn ($q) => $q->orderByDesc('effective_from'),
            'payrolls' => fn ($q) => $q->with('period')->orderByDesc('id'),
        ]);

        return view('profile.show', [
            'user' => $user,
            'employee' => $employee,
            'currentRate' => $employee?->salaryRates->first(),
            'payrolls' => $employee?->payrolls ?? collect(),
        ]);
    }
}

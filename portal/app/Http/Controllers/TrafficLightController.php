<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Your stoplicht for today: groen (kom maar), oranje (liever niet) or rood (niet storen).
 */
class TrafficLightController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'light' => ['nullable', 'string', Rule::in(User::LIGHTS)],
        ]);

        $request->user()->forceFill([
            'light' => $data['light'] ?? null,
            'light_set_at' => isset($data['light']) ? now() : null,
        ])->save();

        return back();
    }
}

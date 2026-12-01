<?php

namespace App\Http\Controllers;

use App\Models\Villa;
use App\Services\EndPanelSession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PanelSessionController extends Controller
{
    public function home(): RedirectResponse|View
    {
        if (Gate::allows('viewAny', Villa::class)) {
            return redirect()->route('panel.villas.index');
        }

        return view('panel.accounting');
    }

    public function logout(Request $request, EndPanelSession $sessionEnd): RedirectResponse
    {
        $sessionEnd->end($request);

        return redirect()->route('login');
    }
}

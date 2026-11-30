<?php

namespace App\Http\Controllers;

use App\Models\Villa;
use Illuminate\Contracts\View\View;

class PanelVillaIndexController extends Controller
{
    public function __invoke(): View
    {
        return view('panel.villas.index', [
            'villas' => Villa::query()
                ->select(['id', 'stage', 'block', 'number'])
                ->withRegistrationStatus()
                ->orderBy('stage')
                ->orderBy('block')
                ->orderBy('number')
                ->simplePaginate(25),
        ]);
    }
}

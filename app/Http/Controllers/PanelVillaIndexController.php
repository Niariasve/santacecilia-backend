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
                ->orderBy('etapa')
                ->orderBy('manzana')
                ->orderBy('numero')
                ->simplePaginate(25, ['etapa', 'manzana', 'numero']),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Villa;
use Illuminate\Contracts\View\View;

class PanelVillaDetailController extends Controller
{
    public function __invoke(string $villaId): View
    {
        $id = filter_var($villaId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($id === false, 404);

        return view('panel.villas.show', [
            'villa' => Villa::query()->select(['id', 'stage', 'block', 'number'])->withRegistrationStatus()->findOrFail($id),
        ]);
    }
}

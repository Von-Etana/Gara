<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\MapsProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MapsController extends Controller
{
    public function __construct(private readonly MapsProvider $maps) {}

    public function autocomplete(Request $r)
    {
        $d = $r->validate([
            'q' => 'nullable|string|max:120',
            'city' => 'nullable|string|max:60',
        ]);

        return ['predictions' => $this->maps->autocomplete((string) ($d['q'] ?? ''), $d['city'] ?? null)];
    }

    public function reverseGeocode(Request $r)
    {
        $d = $r->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lon' => 'required|numeric|between:-180,180',
        ]);

        return $this->maps->reverseGeocode((float) $d['lat'], (float) $d['lon']);
    }

    public function route(Request $r)
    {
        $d = $r->validate([
            'stops' => 'required|array|min:2|max:4',
            'stops.*.lat' => 'required|numeric|between:-90,90',
            'stops.*.lon' => 'required|numeric|between:-180,180',
        ]);

        return $this->maps->route($d['stops']);
    }
}

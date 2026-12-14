<?php

namespace App\Http\Controllers;

use App\Models\GeoFolder;
use App\Models\GeoLayer;
use Inertia\Inertia;
use Inertia\Response;

class MapController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Map/Index', [
            'folders' => GeoFolder::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
            'layers' => GeoLayer::query()
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\PetaRumahService;
use App\Services\WilayahAkses;

class PetaSebaranController extends Controller
{
    public function index()
    {
        // Data rumah untuk peta (sumber & pembatasan wilayah yang sama dengan peta di dashboard)
        $rumahData = app(PetaRumahService::class)->ambil(WilayahAkses::dariSession());

        $viewName = view()->exists('admin.peta_sebaran') ? 'admin.peta_sebaran' : 'peta_sebaran';
        return view($viewName, compact('rumahData'));
    }
}

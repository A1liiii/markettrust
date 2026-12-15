<?php

namespace App\Http\Controllers;

use App\Services\CatalogCacheService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        protected CatalogCacheService $catalogCache
    ) {}

    /**
     * Show the application landing page.
     */
    public function index(): View
    {
        return view('welcome', $this->catalogCache->homeStats());
    }
}

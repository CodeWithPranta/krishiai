<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;

class SiteSettingController extends Controller
{
    /**
     * Resolve the cached public branding, SEO and AEO payload.
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SiteSetting::publicValues(),
        ]);
    }
}

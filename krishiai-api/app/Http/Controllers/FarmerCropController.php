<?php

namespace App\Http\Controllers;

use App\Http\Resources\FarmerCropResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FarmerCropController extends Controller
{
    /**
     * List the authenticated farmer's tracked crops.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return FarmerCropResource::collection(
            $request->user()->farmerCrops()->latest()->get(),
        );
    }
}

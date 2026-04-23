<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenantResource;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function profile(Request $request): TenantResource
    {
        return new TenantResource($request->user()->tenant);
    }
}

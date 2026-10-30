<?php

namespace App\Http\Controllers\Widget;

use App\Services\Branding\BrandingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WidgetConfigController extends WidgetController
{
    public function show(Request $request, BrandingService $branding): JsonResponse
    {
        return response()->json($this->appearance($this->workspace($request), $branding));
    }
}

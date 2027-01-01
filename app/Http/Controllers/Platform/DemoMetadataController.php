<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\DemoSchoolService;
use Illuminate\Http\JsonResponse;

class DemoMetadataController extends Controller
{
    public function show(DemoSchoolService $demoSchoolService): JsonResponse
    {
        return response()->json([
            'demo' => $demoSchoolService->loginMetadata(),
        ]);
    }
}

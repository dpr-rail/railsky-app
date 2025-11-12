<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ActionPlanTaskController extends Controller
{
    public function updateProgress(Request $request, $id)
    {
        return response()->json([]);
    }
}

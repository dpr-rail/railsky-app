<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MonitoringEventController extends Controller
{
    public function complete(Request $request, $id)
    {
        return response()->json([]);
    }
}

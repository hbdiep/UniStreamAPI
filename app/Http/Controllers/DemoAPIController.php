<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DemoAPIController extends Controller
{
    /**
     * List data demo api
     * 
     * @param \Illuminate\Http\Request $request
     * 
     */
    public function list()
    {
    $data = DB::table('demo')->select('qty')->pluck('qty')->toArray();
            return response()->json(data: [
                'code' => 200,
                'data' => $data,
                'message' => 'success'
            ]);
    }
}
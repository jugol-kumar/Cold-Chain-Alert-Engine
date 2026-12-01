<?php

namespace App\Http\Controllers;

abstract class Controller
{
    public function successResponse($data = [], $message = 'success', $code = 200)
    {
        return response()->json([
            'message' => $message,
            'code' => $code,
            ...(!empty($data) ? ['data' => $data] : []),
        ]);
    }

    public function errorResponse($data = [], $message = 'error', $code = 400){
        return response()->json([
            'message' => $message,
            'code' => $code,
            ...(!empty($data) ? ['data' => $data] : []),
        ]);
    }
}

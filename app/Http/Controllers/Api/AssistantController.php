<?php

namespace App\Http\Controllers\Api;

use App\Ai\Agents\SupportAssistant;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AssistantController extends Controller
{
    public function ask(Request $request){
        $response = (new SupportAssistant)->prompt($request->input('message'));

        return response()->json([
            'reply' => (string) $response,
        ]);
    }
}

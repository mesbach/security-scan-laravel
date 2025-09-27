<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\Process\Process;

class PromptController extends Controller
{
    public function run(Request $request)
    {
        $prompt = $request->input('prompt', '');

        if (empty($prompt)) {
            return response()->json(['error' => 'Prompt is required'], 400);
        }

        // Jalankan app.py dengan prompt
        $process = new Process(['python3', base_path('app.py'), $prompt]);
        $process->run();

        if (!$process->isSuccessful()) {
            return response()->json([
                'error' => 'AI Engine failed',
                'details' => $process->getErrorOutput()
            ], 500);
        }

        $output = $process->getOutput();

        return response()->json([
            'prompt' => $prompt,
            'output' => $output
        ]);
    }
}

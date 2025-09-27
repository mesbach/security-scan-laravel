<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AIController extends Controller
{
    public function index()
    {
        return view('ai.index'); // view profesional
    }

    /**
     * Streaming response dari LLM ke browser
     */
    public function generateStream(Request $request)
    {
        $userPrompt = $request->input('prompt');
        $initialPrompt = config('services.ollama.initial_prompt');
        $prompt = $initialPrompt . "\n\nTugas user:\n" . $userPrompt;

        $host = config('services.ollama.host');
        $model = config('services.ollama.model');

        $response = new StreamedResponse(function () use ($host, $model, $prompt) {
            $ch = curl_init("$host/api/generate");
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, false);

            // Streaming per token
            curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) {
                $lines = explode("\n", trim($chunk));
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line))
                        continue;

                    $data = @json_decode($line, true);
                    if (json_last_error() === JSON_ERROR_NONE && isset($data['response'])) {
                        echo $data['response'];
                        ob_flush();
                        flush();
                    }
                }
                return strlen($chunk);
            });

            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'model' => $model,
                'prompt' => $prompt,
                'stream' => false
            ]));

            curl_exec($ch);
            curl_close($ch);
        });

        $response->headers->set('Content-Type', 'text/plain; charset=utf-8');
        $response->headers->set('Cache-Control', 'no-cache');
        return $response;
    }

    /**
     * Endpoint untuk menyimpan file Laravel dari output LLM
     */
    public function saveFiles(Request $request)
    {
        $llmOutput = $request->input('llm_output');
        if (!$llmOutput) {
            return response()->json(['status' => 'error', 'message' => 'Output LLM kosong']);
        }

        $start = microtime(true);
        $files = $this->createFilesFromLLM($llmOutput);
        $end = microtime(true);

        return response()->json([
            'status' => 'success',
            'files_created' => $files,
            'execution_time' => round($end - $start, 3) . ' detik'
        ]);
    }

    /**
     * Parse output LLM format ---FILE: path--- dan buat file
     */
    private function createFilesFromLLM($llmOutput)
    {
        $files = [];
        $pattern = '/---FILE:\s*(.*?)---\s*(.*?)(?=(---FILE:|$))/s';
        preg_match_all($pattern, $llmOutput, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $path = trim($match[1]);
            $content = trim($match[2]);
            $fullPath = base_path($path);
            $dir = dirname($fullPath);
            if (!is_dir($dir))
                mkdir($dir, 0755, true);
            file_put_contents($fullPath, $content);
            $files[] = $path;
        }

        return $files;
    }
}

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahlo Laravel Streaming</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: #f4f6f8;
            color: #333;
            padding: 20px;
        }

        h1 {
            margin-bottom: 20px;
            color: #1f2937;
        }

        textarea {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            font-family: monospace;
            font-size: 14px;
            resize: vertical;
        }

        button {
            background-color: #2563eb;
            color: #fff;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: 0.3s;
        }

        button:hover {
            background-color: #1d4ed8;
        }

        #output-container {
            max-width: 800px;
            margin: 20px auto;
            background: #1f2937;
            color: #f0fdf4;
            padding: 20px;
            border-radius: 10px;
            overflow-y: auto;
            max-height: 500px;
            white-space: pre-wrap;
            font-family: monospace;
            font-size: 14px;
            line-height: 1.4;
        }

        .controls {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
        }

        #execution-time {
            margin-top: 10px;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <h1>Ahlo Laravel - Streaming Code Generator</h1>

    <textarea id="prompt" rows="6" placeholder="Contoh: Buat sistem login lengkap Laravel"></textarea>

    <div class="controls">
        <button id="generateBtn">Generate Streaming</button>
        <button id="saveBtn" type="button">Save Files</button>
        <button id="clearBtn" type="button">Clear Output</button>
        <button id="copyBtn" type="button">Copy Output</button>
    </div>

    <div id="execution-time"></div>
    <h2>Output:</h2>
    <div id="output-container"></div>

    <script>
        let llmOutput = '';
        const promptInput = document.getElementById('prompt');
        const outputContainer = document.getElementById('output-container');
        const execTime = document.getElementById('execution-time');

        document.getElementById('generateBtn').addEventListener('click', function () {
            const prompt = promptInput.value.trim();
            if (!prompt) return alert('Prompt tidak boleh kosong.');

            outputContainer.textContent = '';
            llmOutput = '';
            execTime.textContent = '';

            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/ai/generate-stream', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);

            xhr.onreadystatechange = function () {
                if (xhr.readyState === XMLHttpRequest.LOADING || xhr.readyState === XMLHttpRequest.DONE) {
                    const newText = xhr.responseText.substring(llmOutput.length);
                    llmOutput += newText;
                    outputContainer.textContent = llmOutput;
                    outputContainer.scrollTop = outputContainer.scrollHeight;
                }
            };

            xhr.send('prompt=' + encodeURIComponent(prompt));
        });

        document.getElementById('saveBtn').addEventListener('click', function () {
            if (!llmOutput) return alert('Belum ada output LLM untuk disimpan.');
            execTime.textContent = 'Menyimpan file...';

            fetch('/ai/save-files', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ llm_output: llmOutput })
            })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        execTime.textContent = `File berhasil dibuat (${data.execution_time}):\n` + data.files_created.join(', ');
                    } else {
                        execTime.textContent = 'Error: ' + data.message;
                    }
                })
                .catch(err => { execTime.textContent = 'Error: ' + err; });
        });

        document.getElementById('clearBtn').addEventListener('click', function () {
            outputContainer.textContent = '';
            llmOutput = '';
            execTime.textContent = '';
        });

        document.getElementById('copyBtn').addEventListener('click', function () {
            navigator.clipboard.writeText(outputContainer.textContent)
                .then(() => alert('Output berhasil dicopy!'))
                .catch(err => alert('Gagal copy: ' + err));
        });
    </script>

</body>

</html>
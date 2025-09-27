<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ahlo Laravel Streaming</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        /* Reset & layout */
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f8;
            color: #333;
            padding: 20px;
        }

        h1 {
            margin-bottom: 20px;
            font-size: 28px;
            color: #1f2937;
        }

        h2 {
            margin-top: 30px;
            margin-bottom: 10px;
            color: #374151;
        }

        /* Form styles */
        form,
        .controls {
            max-width: 800px;
            margin: 0 auto 20px auto;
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
            transition: background 0.3s;
        }

        button:hover {
            background-color: #1d4ed8;
        }

        /* Output box */
        #output-container {
            max-width: 800px;
            margin: 0 auto;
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

        /* Control buttons */
        .controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
        }

        .controls button {
            margin-left: 10px;
        }
    </style>
</head>

<body>

    <h1>Ahlo Laravel - Streaming Code Generator</h1>

    <div class="form-container">
        <textarea id="prompt" rows="6" placeholder="Contoh: Buat sistem login lengkap Laravel"></textarea>
        <div class="controls">
            <button id="generateBtn">Generate Streaming</button>
            <button id="clearBtn" type="button">Clear Output</button>
            <button id="copyBtn" type="button">Copy Output</button>
        </div>
    </div>

    <h2>Output:</h2>
    <div id="output-container"></div>

    <script>
        const promptInput = document.getElementById('prompt');
        const outputContainer = document.getElementById('output-container');
        const generateBtn = document.getElementById('generateBtn');
        const clearBtn = document.getElementById('clearBtn');
        const copyBtn = document.getElementById('copyBtn');

        generateBtn.addEventListener('click', function () {
            const prompt = promptInput.value.trim();
            if (!prompt) return alert('Prompt tidak boleh kosong.');

            outputContainer.textContent = '';

            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/ai/generate-stream', true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);

            xhr.onreadystatechange = function () {
                if (xhr.readyState === XMLHttpRequest.LOADING || xhr.readyState === XMLHttpRequest.DONE) {
                    outputContainer.textContent = xhr.responseText;
                    outputContainer.scrollTop = outputContainer.scrollHeight;
                }
            };

            xhr.send('prompt=' + encodeURIComponent(prompt));
        });

        clearBtn.addEventListener('click', function () {
            outputContainer.textContent = '';
        });

        copyBtn.addEventListener('click', function () {
            navigator.clipboard.writeText(outputContainer.textContent)
                .then(() => alert('Output berhasil dicopy!'))
                .catch(err => alert('Gagal copy: ' + err));
        });
    </script>

</body>

</html>
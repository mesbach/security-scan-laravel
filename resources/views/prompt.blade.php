<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Laravel AI Prompt</title>
</head>

<body>
    <h1>Laravel AI Prompt Runner</h1>

    <form id="promptForm">
        <textarea name="prompt" id="prompt" rows="6" cols="60" placeholder="Tulis prompt disini..."></textarea><br><br>
        <button type="submit">Kirim Prompt</button>
    </form>

    <h2>Hasil:</h2>
    <pre id="result"></pre>

    <script>
        document.getElementById('promptForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            let prompt = document.getElementById('prompt').value;

            let res = await fetch('/run-prompt', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ prompt })
            });

            let data = await res.json();
            document.getElementById('result').textContent = JSON.stringify(data, null, 2);
        });
    </script>
</body>

</html>
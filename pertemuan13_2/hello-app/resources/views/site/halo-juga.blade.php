<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $message }} | Laravel</title>
    <style>
        body {
            margin: 0;
            padding: 2rem 1rem;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            background: #faf7f4;
            color: #241b17;
        }
        main {
            max-width: 40rem;
            margin: 0 auto;
        }
        h1 {
            font-size: clamp(2rem, 6vw, 3.5rem);
            margin: 0 0 1.5rem;
        }
        nav {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
        }
        a {
            color: #9f2419;
        }
    </style>
</head>
<body>
    <main>
        <h1 lang="en">{{ $message }}</h1>
        <nav aria-label="Halaman latihan">
            <a href="{{ route('hello') }}">Versi teks</a>
            <a href="{{ route('welcome') }}">Beranda Laravel</a>
        </nav>
    </main>
</body>
</html>

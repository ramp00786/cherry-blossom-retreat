<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex" />
  <title>{{ $title }} · Cherry Blossom Retreat</title>
  <link rel="stylesheet" href="/css/fonts.css" />
  <link rel="stylesheet" href="/errors/errors.css" />
</head>
<body>
  <main class="box">
    <div class="petal" aria-hidden="true">🌸</div>
    <div class="code">{{ $code }}</div>
    <h1>{{ $title }}</h1>
    <p>{{ $text }}</p>
    <a class="btn" href="{{ $link ?? '/' }}">{{ $linkText ?? 'Go to the homepage' }}</a>
  </main>
</body>
</html>

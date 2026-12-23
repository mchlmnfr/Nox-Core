<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Something went wrong</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/message.css'), 'attr') ?>">
</head>
<body>
    <main class="message">
        <h1>Something went wrong</h1>
        <p>The error is on our side and has been logged. Try again, or give support the reference below.</p>
        <p>Reference: <code><?= esc(service('requestContext')->GetRequestId()) ?></code></p>
    </main>
</body>
</html>

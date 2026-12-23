<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>This page does not exist</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/message.css'), 'attr') ?>">
</head>
<body>
    <main class="message">
        <h1>This page does not exist</h1>
        <p>The link may be old, or the module may be turned off.</p>
        <p>Reference: <code><?= esc(service('requestContext')->GetRequestId()) ?></code></p>
    </main>
</body>
</html>

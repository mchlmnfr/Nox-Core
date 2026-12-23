<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>You do not have access to this page</title>
    <link rel="stylesheet" href="<?= esc(base_url('assets/css/message.css'), 'attr') ?>">
</head>
<body>
    <main class="message">
        <h1>You do not have access to this page</h1>
        <p>Ask an administrator for permission if you need it.</p>
        <p>Reference: <code><?= esc(service('requestContext')->GetRequestId()) ?></code></p>
    </main>
</body>
</html>

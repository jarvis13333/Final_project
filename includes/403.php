<?php
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #F7F7F3; font-family: system-ui, sans-serif; display:flex; align-items:center; justify-content:center; min-height:100vh; }
        .box { text-align:center; max-width:420px; padding:2rem; }
        h1 { color:#2F4F3E; font-size:1.5rem; }
        p { color:#788078; }
        a { color:#2F4F3E; }
    </style>
</head>
<body>
<div class="box">
    <h1>Access Denied</h1>
    <p>You do not have permission to view this page.</p>
    <a href="javascript:history.back()">Go Back</a>
</div>
</body>
</html>

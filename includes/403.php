<?php
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@500;600&display=swap" rel="stylesheet">
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', system-ui, sans-serif;
            font-weight: 500;
            background:
                radial-gradient(ellipse at 20% 30%, rgba(26,51,14,0.06), transparent 50%),
                radial-gradient(ellipse at 80% 70%, rgba(179,142,42,0.10), transparent 45%),
                #F9F6EE;
            color: #1A330E;
        }
        .box {
            text-align: center;
            max-width: 420px;
            padding: 2.5rem;
            background: #F1EAD8;
            border: 2px solid rgba(179,142,42,0.70);
            border-radius: 1.25rem;
            box-shadow: 0 8px 28px rgba(18,36,9,0.12);
        }
        h1 {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-weight: 700;
            letter-spacing: 0.04em;
            color: #1A330E;
            font-size: 1.85rem;
            margin: 0 0 0.75rem;
        }
        p { color: #3E5234; margin: 0 0 1.25rem; }
        a {
            color: #F9F6EE;
            text-decoration: none;
            background: #1A330E;
            border: 2px solid #B38E2A;
            padding: 0.65rem 1.4rem;
            border-radius: 9999px;
            display: inline-block;
            transition: 0.5s ease-in-out;
            font-family: 'Inter', system-ui, sans-serif;
            font-weight: 600;
            min-height: 44px;
            line-height: 1.4;
        }
        a:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(18,36,9,0.16);
        }
        @media (prefers-reduced-motion: reduce) {
            a { transition: none; }
            a:hover { transform: none; }
        }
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

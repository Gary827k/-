<?php

declare(strict_types=1);

$storageFile = __DIR__ . '/messages.json';

if (!file_exists($storageFile)) {
    file_put_contents($storageFile, json_encode([], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '匿名');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') {
        $name = '匿名';
    }

    if ($message === '') {
        $errors[] = '留言內容不可為空白。';
    }

    if (mb_strlen($name) > 30) {
        $errors[] = '暱稱不可超過 30 個字元。';
    }

    if (mb_strlen($message) > 500) {
        $errors[] = '留言內容不可超過 500 個字元。';
    }

    if ($errors === []) {
        $handle = fopen($storageFile, 'c+');
        if ($handle === false) {
            $errors[] = '系統暫時無法寫入留言，請稍後再試。';
        } else {
            flock($handle, LOCK_EX);

            $contents = stream_get_contents($handle);
            $messages = json_decode($contents !== false ? $contents : '[]', true);
            if (!is_array($messages)) {
                $messages = [];
            }

            $messages[] = [
                'name' => $name,
                'message' => $message,
                'created_at' => date('Y-m-d H:i:s'),
            ];

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            fflush($handle);

            flock($handle, LOCK_UN);
            fclose($handle);

            header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
            exit;
        }
    }
}

$messagesData = file_get_contents($storageFile);
$messages = json_decode($messagesData !== false ? $messagesData : '[]', true);
if (!is_array($messages)) {
    $messages = [];
}

$messages = array_reverse($messages);

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="zh-Hant">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>簡易 PHP 留言板</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f6f8fa;
            margin: 0;
            padding: 24px;
            color: #24292f;
        }

        .container {
            max-width: 720px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(140, 149, 159, 0.2);
            padding: 24px;
        }

        h1 {
            margin-top: 0;
            font-size: 28px;
        }

        .error {
            background: #ffebe9;
            border: 1px solid #ff8182;
            color: #cf222e;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 16px;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            font-weight: 600;
        }

        input,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #d0d7de;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        button {
            margin-top: 12px;
            background: #2da44e;
            border: none;
            color: white;
            padding: 10px 16px;
            font-size: 14px;
            border-radius: 8px;
            cursor: pointer;
        }

        button:hover {
            background: #218739;
        }

        .messages {
            margin-top: 24px;
        }

        .message-item {
            border: 1px solid #d8dee4;
            border-radius: 10px;
            padding: 12px;
            margin-bottom: 12px;
            background: #fdfefe;
        }

        .meta {
            font-size: 13px;
            color: #57606a;
            margin-bottom: 8px;
        }

        .empty {
            text-align: center;
            color: #57606a;
            padding: 20px 0;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>PHP 留言板</h1>

    <?php if ($errors !== []): ?>
        <div class="error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= escape($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <label for="name">暱稱（可選）</label>
        <input id="name" type="text" name="name" maxlength="30" placeholder="請輸入暱稱">

        <label for="message">留言內容</label>
        <textarea id="message" name="message" maxlength="500" required placeholder="請輸入想說的話...\n最多 500 字"></textarea>

        <button type="submit">送出留言</button>
    </form>

    <section class="messages">
        <h2>最新留言</h2>

        <?php if ($messages === []): ?>
            <p class="empty">目前還沒有留言，來當第一位留言者吧！</p>
        <?php else: ?>
            <?php foreach ($messages as $item): ?>
                <article class="message-item">
                    <div class="meta">
                        <?= escape((string)($item['name'] ?? '匿名')) ?> ·
                        <?= escape((string)($item['created_at'] ?? '未知時間')) ?>
                    </div>
                    <div><?= nl2br(escape((string)($item['message'] ?? ''))) ?></div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</div>
</body>
</html>

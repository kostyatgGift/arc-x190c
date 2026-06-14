<?php
// /c:/xampp/htdocs/scambase/panel.php
// GitHub Copilot

session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function sanitize_date($date) {
    if (preg_match('/^\d{2}\.\d{2}\.\d{2}\s\d{2}:\d{2}$/', $date)) {
        return $date;
    }
    return '';
}
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Адмін панель ScamBase</title>
    <style>
        :root{
            --bg:#0f1724;
            --card:#0b1220;
            --accent:#667eea;
            --accent-2:#8b5cf6;
            --muted:#9aa4b2;
            --glass: rgba(255,255,255,0.04);
        }
        *{box-sizing:border-box}
        html,body{height:100%;margin:0;font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial;}
        body{
            background: radial-gradient(1200px 600px at 10% 10%, rgba(103,97,255,0.12), transparent),
                        linear-gradient(180deg, #071029 0%, #061021 100%);
            display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px;color:#e6eef8;
        }
        .wrap{width:100%;max-width:1200px;display:grid;grid-template-columns:1fr 380px;gap:28px;align-items:start;}
        .panel{
            background: linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
            border-radius:14px;padding:28px;backdrop-filter: blur(6px);box-shadow: 0 8px 30px rgba(2,6,23,0.6);
            border:1px solid rgba(255,255,255,0.03);
            animation: slideIn .6s cubic-bezier(.2,.9,.2,1);
        }
        .brand{
            display:flex;gap:14px;align-items:center;margin-bottom:24px;
        }
        .logo{
            width:56px;height:56px;border-radius:12px;background:linear-gradient(135deg,var(--accent),var(--accent-2));
            display:flex;align-items:center;justify-content:center;font-weight:700;color:white;font-size:20px;flex-shrink:0;
            box-shadow: 0 6px 20px rgba(103,97,255,0.12);animation:float 4s ease-in-out infinite;
        }
        h1{font-size:18px;margin:0;font-weight:600}
        p.lead{margin:6px 0 0;color:var(--muted);font-size:13px;line-height:1.4}

        /* form */
        form{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        label{display:block;font-size:13px;color:var(--muted);margin-bottom:8px;font-weight:500}
        input[type="text"], textarea, select{
            width:100%;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,0.04);
            background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
            color: #e6eef8;font-size:14px;outline:none;transition:box-shadow .18s, transform .08s, border-color .18s;font-family:inherit;
        }
        input[type="text"]:focus, textarea:focus, select:focus{
            box-shadow:0 6px 22px rgba(103,97,255,0.08);transform:translateY(-2px);border-color:rgba(102,126,234,0.2)
        }
        textarea{grid-column:1 / -1;min-height:110px;resize:vertical}
        .full{grid-column:1 / -1}
        .actions{display:flex;gap:12px;justify-content:flex-end;align-items:center;margin-top:12px}
        button.submit{
            background:linear-gradient(90deg,var(--accent),var(--accent-2));color:white;border:none;padding:10px 18px;border-radius:10px;font-weight:600;
            cursor:pointer;box-shadow: 0 8px 24px rgba(103,97,255,0.16);transition:transform .12s ease, box-shadow .12s;font-size:14px;
        }
        button.submit:hover{transform:translateY(-4px);box-shadow: 0 18px 40px rgba(103,97,255,0.18)}
        button.submit:active{transform:translateY(-2px)}
        .muted-btn{background:transparent;border:1px solid rgba(255,255,255,0.04);color:var(--muted);padding:10px 14px;border-radius:10px;cursor:pointer;font-size:14px;transition:all .2s;font-weight:600}
        .muted-btn:hover{background:rgba(255,255,255,0.02);border-color:rgba(255,255,255,0.08)}

        /* messages */
        .msg{margin-bottom:16px;padding:12px 14px;border-radius:10px;font-size:14px;animation:fadeIn .3s ease;}
        .success{background:#0f2f14;border:1px solid rgba(34,197,94,0.2);color:#a7f3d0}
        .error{background:#2a0b0d;border:1px solid rgba(239,68,68,0.2);color:#fecaca}

        /* right column demo / info */
        .info{
            padding:20px;border-radius:12px;background:linear-gradient(180deg, rgba(255,255,255,0.015), rgba(255,255,255,0.01));
            border:1px solid rgba(255,255,255,0.03);animation:fadeIn .7s ease;height:fit-content;
        }
        .info h3{margin:0 0 14px 0;font-size:15px;font-weight:600}
        .hint{font-size:13px;color:var(--muted);line-height:1.6}
        .info hr{border:none;height:1px;background:rgba(255,255,255,0.05);margin:14px 0}

        @keyframes float{0%{transform:translateY(0)}50%{transform:translateY(-6px)}100%{transform:translateY(0)}}
        @keyframes slideIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
        @keyframes fadeIn{from{opacity:0}to{opacity:1}}

        /* responsive */
        @media (max-width:1024px){
            .wrap{grid-template-columns:1fr;max-width:600px}
            .info{display:none}
        }
        @media (max-width:640px){
            body{padding:12px}
            .panel{padding:20px}
            .brand{flex-direction:column;text-align:center;align-items:flex-start;margin-bottom:20px}
            .logo{width:48px;height:48px;font-size:18px}
            h1{font-size:16px}
            p.lead{font-size:12px}
            form{grid-template-columns:1fr;gap:14px}
            .full{grid-column:1}
            .actions{flex-direction:column-reverse;gap:10px;margin-top:8px}
            button.submit, .muted-btn{width:100%;padding:12px}
            label{font-size:12px}
            input[type="text"], textarea, select{padding:9px 10px;font-size:13px}
        }
    </style>
</head>
<body>
<div class="wrap">
    <div class="panel">
        <div class="brand">
            <div class="logo">SB</div>
            <div>
                <h1>Адмін панель ScamBase</h1>
                <p class="lead">Додавайте записи до бази — дані зберігаються в MySQL</p>
            </div>
        </div>

        <?php
        $message = '';
        $message_class = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!hash_equals($_SESSION['csrf_token'], $token)) {
                $message = 'Невірний CSRF токен.';
                $message_class = 'error';
            } else {
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
                try {
                    $db = new mysqli("sql304.infinityfree.com", "if0_40537717", "WpFGhC5cIx", "if0_40537717_scam");
                    $db->set_charset("utf8mb4");

                    $username = isset($_POST['username']) ? trim(strip_tags($_POST['username'])) : '';
                    $username = ltrim($username, '@');
                    $id_user = isset($_POST['id_user']) ? trim(strip_tags($_POST['id_user'])) : '';
                    $status = isset($_POST['status']) ? trim(strip_tags($_POST['status'])) : '';
                    $prlink = isset($_POST['prlink']) ? trim(strip_tags($_POST['prlink'])) : '';
                    $type = isset($_POST['type']) ? trim(strip_tags($_POST['type'])) : '';
                    $opis = isset($_POST['opis']) ? trim(strip_tags($_POST['opis'])) : '';
                    $date = isset($_POST['date']) ? trim(strip_tags($_POST['date'])) : '';

                    if ($username === '' || $id_user === '' || $status === '' || $type === '' || $opis === '') {
                        throw new Exception('Будь ласка, заповніть всі обов\'язкові поля.');
                    }

                    if ($date === '') {
                        date_default_timezone_set('Europe/Warsaw'); 
                        $date = date('d.m.Y H:i');
                    }

                    if (mb_strlen($username) > 64 || mb_strlen($opis) > 2000) {
                        throw new Exception('Перевищено допустиму довжину полів.');
                    }

                    $check_stmt = $db->prepare("SELECT id FROM scam WHERE id_user = ? OR username = ?");
                    $check_stmt->bind_param("ss", $id_user, $username);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    
                    if ($check_result->num_rows > 0) {
                        throw new Exception('Користувач з таким ID або юзернеймом вже існує в базі.');
                    }
                    $check_stmt->close();

                    $current_date = date('d.m.y H:i');

                    $stmt = $db->prepare("INSERT INTO scam (username, id_user, status, prlink, type, opis, date) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("sssssss", $username, $id_user, $status, $prlink, $type, $opis, $current_date);
                    $stmt->execute();
                    $insert_id = $db->insert_id;
                    $stmt->close();

                    $message = "✅ Запис успішно додано з ID: " . htmlspecialchars((string)$insert_id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $message_class = 'success';

                } catch (mysqli_sql_exception $ex) {
                    $message = '❌ Помилка бази даних: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $message_class = 'error';
                } catch (Exception $ex) {
                    $message = '❌ Помилка: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                    $message_class = 'error';
                } finally {
                    if (!empty($db) && $db instanceof mysqli) {
                        $db->close();
                    }
                }
            }
        }
        if ($message !== '') {
            echo '<div class="msg ' . ($message_class === 'success' ? 'success' : 'error') . '">' . $message . '</div>';
        }
        ?>

        <form method="post" autocomplete="off" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">

            <div>
                <label for="username">Юзернейм (з @ або без):</label>
                <input id="username" type="text" name="username" required maxlength="64" placeholder="example_user">
            </div>

            <div>
                <label for="id_user">ID користувача:</label>
                <input id="id_user" type="text" name="id_user" required maxlength="64" placeholder="123456789">
            </div>

            <div>
                <label for="status">Статус:</label>
                <select id="status" name="status" required>
                    <option value="Скам">Скам</option>
                    <option value="Подозрительний">Подозрительний</option>
                    <option value="Проверен">Проверен</option>
                </select>
            </div>

            <div>
                <label for="type">Тип:</label>
                <select id="type" name="type" required>
                    <option value="Бот">Бот</option>
                    <option value="Человек">Человек</option>
                </select>
            </div>

            <div class="full">
                <label for="prlink">Силка на доказ:</label>
                <input id="prlink" type="text" name="prlink" maxlength="512" placeholder="https://...">
            </div>

            <div>
                <label for="date">Дата:</label>
                <input id="date" type="text" name="date" required maxlength="16" placeholder="дд.мм.рр гг:хх">
            </div>

            <div class="full">
                <label for="opis">Опис:</label>
                <textarea id="opis" name="opis" required maxlength="2000" placeholder="Короткий опис інциденту..."></textarea>
            </div>

            <div class="actions full">
                <button type="button" class="muted-btn">Відмінити</button>
                <button type="submit" class="submit">Додати в базу</button>
            </div>
        </form>
    </div>

    <aside class="info panel">
        <h3>Поради та анімації</h3>
        <p class="hint">
            Форма має CSRF-захист, перевірку довжини полів і спробу використати автоінкремент в базі.
            Елементи мають плавні hover/фокус анімації. На мобільних пристроях макет адаптується.
        </p>
        <hr>
        <p class="hint"><strong>Примітка:</strong> Переконайтеся, що стовпець id таблиці scam налаштований як AUTO_INCREMENT.</p>
    </aside>
</div>
</body>
</html>
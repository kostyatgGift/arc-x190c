<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$dbHost = "sql304.infinityfree.com";
$dbUser = "if0_40537717";
$dbPass = "WpFGhC5cIx";
$dbName = "if0_40537717_scam";

$result_data = null;
$result_theme = null;
$result_error = null;
$show_stats = false;
$show_search = true;
$status_icon = "img/bg1.jpg"; 

try {
    $db = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $db->set_charset("utf8mb4");

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['chek'])) {
        $inputRaw = trim((string)$_POST['chek']);
        $inputClean = ltrim($inputRaw, "@");

        $stmt = (ctype_digit($inputClean) && $inputClean !== '0') 
            ? $db->prepare("SELECT * FROM scam WHERE id_user = ? OR username = ? LIMIT 1")
            : $db->prepare("SELECT * FROM scam WHERE username = ? LIMIT 1");
        
        if (ctype_digit($inputClean) && $inputClean !== '0') {
            $stmt->bind_param("is", $inputClean, $inputClean);
        } else {
            $stmt->bind_param("s", $inputClean);
        }

        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {
            $db_id_user = (int)($row['id_user'] ?? 0);
            $db->query("UPDATE scam SET chek = chek + 1 WHERE id_user = $db_id_user");
            header("Location: ?id_user=" . $db_id_user);
            exit();
        } else {
            header("Location: ?notfound=1&query=" . urlencode($inputClean));
            exit();
        }
    }

    if (isset($_GET['id_user']) || isset($_GET['username'])) {
        $stmt = isset($_GET['id_user']) ? $db->prepare("SELECT * FROM scam WHERE id_user = ? LIMIT 1") : $db->prepare("SELECT * FROM scam WHERE username = ? LIMIT 1");
        $val = $_GET['id_user'] ?? $_GET['username'];
        $stmt->bind_param(isset($_GET['id_user']) ? "i" : "s", $val);
        $stmt->execute();
        $result_data = $stmt->get_result()->fetch_assoc();

        if ($result_data) {
            $status_val = mb_strtolower(trim($result_data['status']), 'UTF-8');
            if (strpos($status_val, 'скам') !== false || strpos($status_val, 'scam') !== false) {
                $result_theme = 'status-red'; $status_icon = "img/ban.png";
            } elseif (strpos($status_val, 'пров') !== false || strpos($status_val, 'verif') !== false) {
                $result_theme = 'status-green'; $status_icon = "img/check.png";
            } else {
                $result_theme = 'status-blue-bg'; $status_icon = "img/suspect.png";
            }
        }
    } elseif (isset($_GET['notfound'])) {
        $result_error = '👤 Пользователь не найден: ' . htmlspecialchars($_GET['query'] ?? '');
    }

    if (isset($_GET['stats'])) { $show_stats = true; $show_search = false; }
} catch (Exception $e) { $result_error = 'Ошибка системы'; }
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Frostbase</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root { 
            --bg-card: #ffffff; --text: #333; --border: #eee; 
            --accent: #667eea; --blue: #3498db; --red: #e53935; --green: #2e7d32;
        }
        html.dark-mode { --bg-card: #1a1a1a; --text: #f0f0f0; --border: #333; }

        body {
            font-family: 'Segoe UI', sans-serif;
            background: url('img/bg1.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px;
            transition: background 0.5s ease;
        }

        body.status-red { --accent: var(--red); }
        body.status-green { --accent: var(--green); }
        body.status-blue-bg { --accent: var(--blue); }

        body.status-red { background-image: linear-gradient(rgba(229, 57, 53, 0.15), rgba(229, 57, 53, 0.15)), url('img/bg1.jpg'); }
        body.status-green { background-image: linear-gradient(rgba(46, 125, 50, 0.15), rgba(46, 125, 50, 0.15)), url('img/bg1.jpg'); }
        body.status-blue-bg { background-image: linear-gradient(rgba(52, 152, 219, 0.15), rgba(52, 152, 219, 0.15)), url('img/bg1.jpg'); }

        html.dark-mode body { background-blend-mode: multiply; background-color: rgba(0,0,0,0.75); }

        .container {
            background: var(--bg-card); color: var(--text);
            border-radius: 24px; padding: 35px; max-width: 650px; width: 100%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3); opacity: 0.98;
            animation: slideUp 0.5s cubic-bezier(0.2, 0.8, 0.2, 1);
        }

        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 0.98; transform: translateY(0); } }

        .nav-buttons { display: flex; gap: 8px; margin-bottom: 30px; flex-wrap: wrap; }
        .nav-btn { 
            flex: 1; min-width: 100px; padding: 12px 8px; border: 2px solid var(--accent); cursor: pointer; 
            border-radius: 14px; font-weight: 800; background: transparent; color: var(--accent); 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); font-size: 13px;
        }
        .nav-btn:hover { transform: scale(1.06); box-shadow: 0 5px 15px rgba(0,0,0,0.1); background: rgba(0,0,0,0.03); }
        .nav-btn:active { transform: scale(0.95); }
        .nav-btn.active { background: var(--accent); color: white; }

        input[type="text"] { 
            width: 100%; padding: 16px; border-radius: 14px; border: 2px solid var(--border); 
            background: transparent; color: var(--text); margin-bottom: 15px; outline: none; transition: 0.3s;
        }
        input[type="text"]:focus { border-color: var(--accent); }

        input[type="submit"] { 
            width: 100%; padding: 16px; background: var(--accent); color: white; border: none; 
            border-radius: 14px; cursor: pointer; font-weight: 800; font-size: 16px; 
            transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        input[type="submit"]:hover { filter: brightness(1.1); transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.2); }

        .info-row { padding: 12px 0; border-bottom: 1px solid var(--border); display: flex; flex-direction: column; text-align: left; }
        .info-row:last-child { border-bottom: none; }
        
        .status-row { margin-top: 15px; padding-top: 20px; border-top: 2px dashed var(--border); }

        .label { font-weight: 700; color: var(--accent); font-size: 13px; text-transform: uppercase; margin-bottom: 4px; }
        .val { font-size: 15px; }
        
        .proof-link { align-self: flex-end; color: var(--accent); text-decoration: none; font-weight: bold; transition: 0.3s; }
        .proof-link:hover { letter-spacing: 1px; color: var(--blue); }

        .stats-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        
        .stats-table thead th { 
            background-color: var(--accent); 
            color: #ffffff; 
            text-align: left; 
            padding: 12px; 
            font-size: 13px; 
            text-transform: uppercase; 
            font-weight: 800;
            border: none;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
            transition: background-color 0.3s;
        }
        
        .stats-table thead th:first-child { border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
        .stats-table thead th:last-child { border-top-right-radius: 12px; border-bottom-right-radius: 12px; }

        .stats-table thead th:hover { background-color: var(--blue); cursor: pointer; }

        .stats-table td { padding: 12px; border-bottom: 1px solid var(--border); transition: 0.3s; }
        .stats-table tr:hover td { border-bottom: 2px solid var(--accent); background: rgba(0,0,0,0.02); color: var(--accent); }
        
        .badge { padding: 5px 14px; border-radius: 8px; font-size: 12px; font-weight: 800; display: inline-block; text-transform: uppercase; }
        .badge.red { background: #fee2e2; color: #b91c1c; }
        .badge.green { background: #dcfce7; color: #15803d; }
        .badge.blue { background: #e0f2fe; color: #0369a1; }

        html.dark-mode .badge.red { background: #450a0a; color: #f87171; border: 1px solid #7f1d1d; }
        html.dark-mode .badge.green { background: #052e16; color: #4ade80; border: 1px solid #064e3b; }
        html.dark-mode .badge.blue { background: #082f49; color: #38bdf8; border: 1px solid #0c4a6e; }

        .theme-toggle { position: fixed; top: 25px; right: 25px; cursor: pointer; font-size: 24px; background: var(--bg-card); border: 1px solid var(--border); padding: 10px; border-radius: 50%; z-index: 100; transition: 0.3s; }
        .theme-toggle:hover { transform: scale(1.1) rotate(15deg); }

        /* Мобільні стилі (320px+) */
        @media (max-width: 480px) {
            body { padding: 10px; padding-top: 80px; }
            .container { padding: 20px 15px; }
            
            /* ФІКС ТАБЛИЦІ ДЛЯ ТЕЛЕФОНІВ */
            .stats-table { table-layout: fixed; }
            .stats-table thead th { padding: 10px 6px; font-size: 11px; }
            .stats-table td { padding: 8px 4px; font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            
            /* Налаштування ширини колонок */
            .stats-table th:nth-child(1) { width: 40%; } /* Пользователь */
            .stats-table th:nth-child(2) { width: 25%; } /* Поиски */
            .stats-table th:nth-child(3) { width: 35%; } /* Статус */
            
            .badge { padding: 4px 6px; font-size: 10px; }
        }
    </style>
</head>
<body class="<?php echo $result_theme; ?>">

    <div class="theme-toggle" id="themeToggle">🌙</div>

    <div class="container">
        <div class="nav-buttons">
            <button class="nav-btn <?php echo $show_search ? 'active' : ''; ?>" onclick="location.href='?'">Поиск</button>
            <button class="nav-btn <?php echo $show_stats ? 'active' : ''; ?>" onclick="location.href='?stats=1'">Топ 10</button>
            <button class="nav-btn" onclick="window.open('https://t.me/frostbase/410', '_blank')">Пожаловаться</button>
        </div>

        <?php if ($show_search): ?>
            <form method="POST">
                <h1 style="text-align:center; margin-bottom:25px; color: var(--accent); transition: 0.5s;">Frostbase</h1>
                <input type="text" name="chek" placeholder="Никнейм или ID..." required>
                <input type="submit" value="ПРОВЕРИТЬ">
            </form>

            <?php if ($result_data): ?>
                <div style="text-align: center !important; margin: 45px 0 !important; display: block !important;">
                    <img src="<?php echo $status_icon; ?>" alt="Status" style="
                        max-width: 260px !important; 
                        width: 100% !important; 
                        height: auto !important; 
                        border-radius: 35px !important; 
                        border: 4px solid var(--accent) !important;
                        box-shadow: 0 15px 40px rgba(0,0,0,0.3), 0 0 20px var(--accent) !important;
                        transition: all 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) !important;
                        cursor: crosshair !important;
                    " onmouseover="this.style.transform='scale(1.05) translateY(-5px) rotate(-1deg)'; this.style.boxShadow='0 20px 50px rgba(0,0,0,0.4), 0 0 30px var(--accent)'; " onmouseout="this.style.transform='scale(1) translateY(0) rotate(0)'; this.style.boxShadow='0 15px 40px rgba(0,0,0,0.3), 0 0 20px var(--accent)';">
                </div>

                <div class="result-info">
                    <div class="info-row"><span class="label">Юзер:</span> <span class="val">@<?php echo htmlspecialchars($result_data['username']); ?></span></div>
                    <div class="info-row"><span class="label">Айди:</span> <span class="val"><?php echo htmlspecialchars($result_data['id_user'] ?: '—'); ?></span></div>
                    
                    <div class="info-row status-row">
                        <span class="label">Статус пользователя:</span> 
                        <span class="val">
                            <?php 
                                $s_val = $result_data['status'];
                                $s_class = 'blue'; 
                                if (strpos(mb_strtolower($s_val), 'скам') !== false) $s_class = 'red';
                                if (strpos(mb_strtolower($s_val), 'пров') !== false) $s_class = 'green';
                                echo "<span class='badge $s_class'>$s_val</span>";
                            ?>
                        </span>
                    </div>

                    <div class="info-row">
                        <span class="label">Доказательства:</span> 
                        <?php if(!empty($result_data['prlink'])): ?>
                            <a href="<?php echo htmlspecialchars($result_data['prlink']); ?>" target="_blank" class="proof-link">Посмотреть пруфы →</a>
                        <?php else: ?>
                            <span class="val">—</span>
                        <?php endif; ?>
                    </div>

                    <div class="info-row"><span class="label">Описание:</span> <span class="val"><?php echo htmlspecialchars($result_data['opis'] ?: 'Нет описания'); ?></span></div>
                    <div class="info-row"><span class="label">Дата реєстрації:</span> <span class="val"><?php echo htmlspecialchars($result_data['date'] ?: '—'); ?></span></div>
                    <div class="info-row" style="border-bottom:none; text-align:center; margin-top:10px;">
                        <span class="label">Всего поисков:</span>
                        <span class="val" style="font-size: 22px; color: var(--accent); font-weight: 900;"><?php echo $result_data['chek']; ?> раз</span>
                    </div>
                </div>
            <?php elseif ($result_error): ?>
                <div style="color:var(--red); text-align:center; margin-top:25px; font-weight:bold;"><?php echo $result_error; ?></div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($show_stats): ?>
            <h2 style="text-align:center; margin-bottom:25px; color: var(--accent);">Топ 10 поисков</h2>
            <table class="stats-table">
                <thead>
                    <tr>
                        <th>Пользователь</th>
                        <th>Поисков</th>
                        <th style="text-align:right;">Статус</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $res_top = $db->query("SELECT username, status, chek FROM scam ORDER BY chek DESC LIMIT 10");
                while ($row = $res_top->fetch_assoc()) {
                    $s = mb_strtolower($row['status'], 'UTF-8');
                    $cls = 'blue';
                    if (strpos($s, 'скам') !== false) $cls = 'red';
                    if (strpos($s, 'пров') !== false) $cls = 'green';
                    echo "<tr>
                        <td title='@".htmlspecialchars($row['username'])."'>@".htmlspecialchars($row['username'])."</td>
                        <td><b>".$row['chek']."</b> раз</td>
                        <td style='text-align:right;'><span class='badge $cls'>".htmlspecialchars($row['status'])."</span></td>
                    </tr>";
                }
                ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <script>
        const btn = document.getElementById('themeToggle');
        if(localStorage.getItem('dark') === 'true') {
            document.documentElement.classList.add('dark-mode');
            btn.textContent = '☀️';
        }
        btn.addEventListener('click', () => {
            document.documentElement.classList.toggle('dark-mode');
            const isDark = document.documentElement.classList.contains('dark-mode');
            localStorage.setItem('dark', isDark);
            btn.textContent = isDark ? '☀️' : '🌙';
        });
    </script>
</body>
</html>
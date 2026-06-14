<?php
// GitHub Copilot
// Обробка запитів — повинна виконуватись до виводу HTML (щоб можна було робити header redirects)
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
$searched_id_user = 0;
$searched_username = null;

try {
    // Обробка POST: знайти запис і інкрементувати chek тільки один раз, потім редірект (PRG)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['chek'])) {
        $db = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
        $db->set_charset("utf8mb4");

        $inputRaw = trim((string)$_POST['chek']);
        $inputClean = ltrim($inputRaw, "@ \t\n\r\0\x0B");

        // Пошук: якщо числове — використовуємо id_user, інакше username
        if (ctype_digit($inputClean) && $inputClean !== '0') {
            $searchUserId = (int)$inputClean;
            $stmt = $db->prepare("SELECT * FROM scam WHERE id_user = ? OR username = ? LIMIT 1");
            $stmt->bind_param("is", $searchUserId, $inputClean);
        } else {
            $stmt = $db->prepare("SELECT * FROM scam WHERE username = ? LIMIT 1");
            $stmt->bind_param("s", $inputClean);
        }

        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $row = $res->fetch_assoc()) {
            // Витягуємо id_user з бази (він береться з бази за вимогою)
            $db_id_user = isset($row['id_user']) ? (int)$row['id_user'] : 0;

            // Оновлюємо лічильник пошуків саме по id_user
            if ($db_id_user > 0) {
                $update = $db->prepare("UPDATE scam SET chek = chek + 1 WHERE id_user = ?");
                $update->bind_param("i", $db_id_user);
                $update->execute();
                $update->close();
            } else {
                // Якщо в базі немає id_user, але є username — оновити за username
                if (!empty($row['username'])) {
                    $update = $db->prepare("UPDATE scam SET chek = chek + 1 WHERE username = ?");
                    $update->bind_param("s", $row['username']);
                    $update->execute();
                    $update->close();
                }
            }

            // Перенаправляємо на GET з параметром id_user (щоб уникнути повторного POST при оновленні сторінки)
            if ($db_id_user > 0) {
                $stmt->close();
                $db->close();
                header("Location: " . strtok($_SERVER["REQUEST_URI"], '?') . "?id_user=" . $db_id_user);
                exit();
            } else {
                // Якщо id_user в БД немає, передаємо username у GET
                $usernameForRedirect = urlencode($row['username']);
                $stmt->close();
                $db->close();
                header("Location: " . strtok($_SERVER["REQUEST_URI"], '?') . "?username=" . $usernameForRedirect);
                exit();
            }
        } else {
            // Нічого не знайдено — редірект з маркером notfound та збереженим запитом
            $stmt->close();
            $db->close();
            header("Location: " . strtok($_SERVER["REQUEST_URI"], '?') . "?notfound=1&query=" . urlencode($inputClean));
            exit();
        }
    }

    // Обробка GET: показ результату або статистики
    $db = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
    $db->set_charset("utf8mb4");

    if (isset($_GET['stats'])) {
        $show_stats = true;
        $show_search = false;
    }

    if (isset($_GET['id_user']) || isset($_GET['username'])) {
        // Показуємо результат без додаткового інкременту (POST вже інкрементував)
        if (isset($_GET['id_user']) && ctype_digit((string)$_GET['id_user'])) {
            $searched_id_user = (int)$_GET['id_user'];
            $stmt = $db->prepare("SELECT * FROM scam WHERE id_user = ? LIMIT 1");
            $stmt->bind_param("i", $searched_id_user);
        } else {
            $searched_username = trim((string)($_GET['username'] ?? ''));
            $stmt = $db->prepare("SELECT * FROM scam WHERE username = ? LIMIT 1");
            $stmt->bind_param("s", $searched_username);
        }

        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            // Підготовка теми за статусом
            $status_val = mb_strtolower(trim((string)($row['status'] ?? '')), 'UTF-8');
            if ($status_val === 'скам' || $status_val === 'scam') {
                $result_theme = 'status-red';
            } elseif ($status_val === 'проверен' || $status_val === 'verified') {
                $result_theme = 'status-green';
            } else {
                $result_theme = 'status-yellow';
            }
            $result_data = $row;
            $show_search = true;
            $show_stats = false;
        } else {
            // Не знайдено навіть після редіректу (рідкісне)
            $result_error = '👤 Пользователь не найден в базе. Пожалуйста, проверьте введенные данные.';
            $result_theme = 'status-blue';
        }
        $stmt->close();
    } elseif (isset($_GET['notfound']) && $_GET['notfound'] == '1') {
        $q = isset($_GET['query']) ? htmlspecialchars((string)$_GET['query']) : '';
        $result_error = '👤 Пользователь не найден в базе: ' . $q;
        $result_theme = 'status-blue';
        $show_search = true;
        $show_stats = false;
    }

    // Статистика (Top 10) — вибирається коли показана вкладка статистики або за замовчуванням на GET ?stats
    // Ми не виконуємо додаткових дій тут; таблиця згенерується в HTML частині
} catch (Exception $e) {
    $result_error = 'Ошибка: ' . $e->getMessage();
    $result_theme = 'status-blue';
}

// Закриваємо підключення, якщо відкрите
if (isset($db) && $db instanceof mysqli) {
    $db->close();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ScamBaza X — проверка скамеров</title>
    <link rel="stylesheet" href="style.css">
</head>
<body<?php if ($result_theme) echo ' class="' . htmlspecialchars($result_theme) . '"'; ?>>
    <div class="deco-sun"></div>
    <div class="theme-toggle" id="themeToggle" title="Переключить тему">☀️</div>

    <div class="container">
        <div class="site-header">
            <div class="site-logo">
                ScamBaza X
                <small>⚡ база скамеров</small>
            </div>
            <div class="subtitle">
                🔗 <a href="https://t.me/ScamBaza_X" target="_blank">@ScamBaza_X</a>
                · 🛡 гарант <a href="https://t.me/ScamBazaX_Garant" target="_blank">@ScamBazaX_Garant</a>
            </div>
        </div>

        <div class="nav-buttons">
            <button class="nav-btn <?php echo $show_search ? 'active' : ''; ?>" onclick="showSearch()">🔍 Поиск</button>
            <button class="nav-btn <?php echo $show_stats ? 'active' : ''; ?>" onclick="showStats()">🏆 Топ 10</button>
        </div>

        <div id="searchContainer" style="<?php echo $show_search ? '' : 'display:none;'; ?>">
            <form method="POST" action="">
                <h1>🔎 Проверить пользователя</h1>
                <div class="input-group">
                    <input type="text" placeholder="Введите ник или ID..." name="chek" required>
                    <input type="submit" value="Проверить">
                </div>
            </form>
>>>>>>> Replaced style

            <?php
            // Вивід результату або повідомлення про помилку
            if ($result_data) {
                echo "<div class='result'>";
                echo "<div class='result-item'><span class='result-label'>Ник:</span> <span class='result-value'>" . htmlspecialchars($result_data['username'] ?? '') . "</span></div>";

                // Показуємо id_user лише якщо не нуль
                $display_id_user = isset($result_data['id_user']) ? (int)$result_data['id_user'] : 0;
                if ($display_id_user !== 0) {
                    echo "<div class='result-item'><span class='result-label'>id_user:</span> <span class='result-value'>" . htmlspecialchars((string)$display_id_user) . "</span></div>";
                }

                if (!empty($result_data['opis'])) {
                    echo "<div class='result-item'><span class='result-label'>Описание:</span> <span class='result-value'>" . htmlspecialchars($result_data['opis']) . "</span></div>";
                }

                if (!empty($result_data['prlink']) && filter_var($result_data['prlink'], FILTER_VALIDATE_URL)) {
                    echo "<div class='result-item'><span class='result-label'>Доказательства:</span> <span class='result-value'><a href='" . htmlspecialchars($result_data['prlink']) . "' target='_blank' rel='noopener noreferrer'>Ссылка</a></span></div>";
                }

                if (isset($result_data['chek'])) {
                    echo "<div class='result-item'><span class='result-label'>Поисков:</span> <span class='result-value'>" . htmlspecialchars((string)$result_data['chek']) . "</span></div>";
                }

                if (!empty($result_data['status'])) {
                    echo "<div class='result-item'><span class='result-label'>Статус:</span> <span class='result-value'>" . htmlspecialchars($result_data['status']) . "</span></div>";
                }

                if (!empty($result_data['date'])) {
                    echo "<div class='result-item'><span class='result-label'>Добавлено:</span> <span class='result-value'>" . htmlspecialchars($result_data['date']) . "</span></div>";
                }
                echo "</div>";
            } elseif ($result_error) {
                echo "<div class='warning'>" . htmlspecialchars($result_error) . "</div>";
            }
            ?>
        </div>

        <div id="statsContainer" class="stats-container <?php echo $show_stats ? 'active' : ''; ?>" style="<?php echo $show_stats ? '' : 'display:none;'; ?>">
            <h1>⭐ Топ 10 поиска</h1>
            <?php
            try {
                // Отримуємо топ 10
                $db2 = new mysqli($dbHost, $dbUser, $dbPass, $dbName);
                $db2->set_charset("utf8mb4");

                $stmt2 = $db2->prepare("SELECT username, status, chek FROM scam ORDER BY chek DESC LIMIT 10");
                $stmt2->execute();
                $res2 = $stmt2->get_result();

                if ($res2 && $res2->num_rows > 0) {
                    echo "<table class='stats-table'>";
                    echo "<thead><tr><th>👤 Ник</th><th>📊 Искали</th><th>🚨 Статус</th></tr></thead>";
                    echo "<tbody>";

                    while ($row = $res2->fetch_assoc()) {
                        $status_raw = (string)($row['status'] ?? '');
                        $s = mb_strtolower($status_raw, 'UTF-8');
                        $status_class = 'yellow';
                        if ($s === 'скам' || $s === 'scam') {
                            $status_class = 'red';
                        } elseif ($s === 'проверен' || $s === 'verified') {
                            $status_class = 'green';
                        }
                        echo "<tr>";
                        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
                        echo "<td><strong>" . htmlspecialchars((string)$row['chek']) . "</strong></td>";
                        echo "<td><span class='status-badge " . $status_class . "'>" . htmlspecialchars($status_raw) . "</span></td>";
                        echo "</tr>";
                    }

                    echo "</tbody></table>";
                } else {
                    echo "<div class='warning'>Пока нет статистики</div>";
                }

                $stmt2->close();
                $db2->close();
            } catch (Exception $e) {
                echo "<div class='warning'>Ошибка подключения: " . htmlspecialchars($e->getMessage()) . "</div>";
            }
            ?>
        </div>
    </div>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const storedDark = localStorage.getItem('darkMode') === 'true';
        if (storedDark) {
            document.documentElement.classList.add('dark-mode');
            themeToggle.textContent = '☀️';
        }

        themeToggle.addEventListener('click', () => {
            document.documentElement.classList.toggle('dark-mode');
            const isDark = document.documentElement.classList.contains('dark-mode');
            localStorage.setItem('darkMode', isDark ? 'true' : 'false');
            themeToggle.textContent = isDark ? '☀️' : '🌙';
        });

        function showSearch() {
            document.getElementById('searchContainer').style.display = 'block';
            document.getElementById('statsContainer').style.display = 'none';
            document.querySelectorAll('.nav-btn')[0].classList.add('active');
            document.querySelectorAll('.nav-btn')[1].classList.remove('active');
        }

        function showStats() {
            document.getElementById('searchContainer').style.display = 'none';
            document.getElementById('statsContainer').style.display = 'block';
            document.querySelectorAll('.nav-btn')[0].classList.remove('active');
            document.querySelectorAll('.nav-btn')[1].classList.add('active');
        }

        // При завантаженні: якщо сервер віддав theme клас на body вже, нічого не міняємо.
        (function(){
            // Нічого спеціального тут не треба — сервер встановлює показ результату через style атрибути
        })();
    </script>
</body>
</html>

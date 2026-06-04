<?php
session_start();

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: ' . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

$host = 'localhost';
$dbname = 'u82293';
$user = 'u82293';
$pass = '7537172';
$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Анкета — поддержка сайтов (проект)</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #1a1a1a;
            line-height: 1.4;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        /* шапка с авторизацией */
        .auth-bar {
            text-align: right;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .auth-bar a {
            color: #1e6f9f;
            text-decoration: none;
            margin-left: 15px;
        }
        .auth-bar a:hover { text-decoration: underline; }
        /* форма */
        .form-block {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            padding: 40px;
            margin-bottom: 40px;
        }
        h1 {
            font-size: 32px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #1a1a1a;
        }
        .subtitle {
            color: #666;
            margin-bottom: 30px;
            border-left: 3px solid #1e6f9f;
            padding-left: 15px;
        }
        .form-row {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            flex: 1 1 calc(33.333% - 20px);
            min-width: 200px;
        }
        .form-group.full-width {
            flex: 1 1 100%;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 6px;
            font-size: 14px;
        }
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 14px;
            transition: 0.2s;
            font-family: inherit;
        }
        input:focus, select:focus, textarea:focus {
            border-color: #1e6f9f;
            outline: none;
            box-shadow: 0 0 0 2px rgba(30,111,159,0.2);
        }
        select[multiple] {
            height: 120px;
        }
        .radio-group {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
            margin-top: 6px;
        }
        .radio-group label {
            font-weight: normal;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .checkbox-group {
            margin: 15px 0;
        }
        .checkbox-group label {
            font-weight: normal;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .error {
            color: #d32f2f;
            font-size: 12px;
            margin-top: 4px;
        }
        .success {
            background: #e8f5e9;
            color: #2e7d32;
            padding: 12px 18px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #2e7d32;
        }
        button {
            background: #1e6f9f;
            color: white;
            border: none;
            padding: 14px 28px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 40px;
            cursor: pointer;
            transition: 0.2s;
            margin-top: 10px;
            width: 100%;
            max-width: 250px;
        }
        button:hover {
            background: #0d4f73;
        }
        .error-input {
            border-color: #d32f2f !important;
            background-color: #fff5f5;
        }
        footer {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #ddd;
            font-size: 13px;
            color: #777;
        }
        @media (max-width: 768px) {
            .form-group { flex: 1 1 100%; }
            .form-block { padding: 20px; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="auth-bar">
        <?php if (isset($_SESSION['user_id'])): 
            $stmt = $pdo->prepare("SELECT login FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $login = $stmt->fetchColumn();
        ?>
            <span>Вы вошли как <strong><?= htmlspecialchars($login) ?></strong></span>
            <a href="?logout=1">Выйти</a>
        <?php else: ?>
            <form id="login-form" style="display: inline-block;">
                <input type="text" name="login" placeholder="Логин" required style="width: 120px;">
                <input type="password" name="password" placeholder="Пароль" required style="width: 120px;">
                <button type="submit" style="width: auto; padding: 6px 15px;">Войти</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="form-block">
        <h1>Анкета</h1>
        <div class="subtitle">Заполните форму — после сохранения вы получите логин и пароль</div>
        
        <div id="message-container"></div>

        <form id="main-form">
            <div class="form-row">
                <div class="form-group">
                    <label>Ваше имя *</label>
                    <input type="text" name="full_name" id="full_name">
                    <div class="error" id="error-full_name"></div>
                </div>
                <div class="form-group">
                    <label>Телефон *</label>
                    <input type="tel" name="phone" id="phone">
                    <div class="error" id="error-phone"></div>
                </div>
                <div class="form-group">
                    <label>E-mail *</label>
                    <input type="email" name="email" id="email">
                    <div class="error" id="error-email"></div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Дата рождения *</label>
                    <input type="date" name="birth_date" id="birth_date">
                    <div class="error" id="error-birth_date"></div>
                </div>
                <div class="form-group">
                    <label>Пол *</label>
                    <div class="radio-group">
                        <label><input type="radio" name="gender" value="male"> Мужской</label>
                        <label><input type="radio" name="gender" value="female"> Женский</label>
                        <label><input type="radio" name="gender" value="other"> Другой</label>
                    </div>
                    <div class="error" id="error-gender"></div>
                </div>
                <div class="form-group">
                    <label>Любимые языки программирования *</label>
                    <select name="languages[]" id="languages" multiple>
                        <?php
                        $langs = $pdo->query("SELECT name FROM programming_languages ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
                        foreach ($langs as $lang) echo "<option value=\"" . htmlspecialchars($lang) . "\">" . htmlspecialchars($lang) . "</option>";
                        ?>
                    </select>
                    <div class="error" id="error-languages"></div>
                </div>
            </div>

            <div class="form-group full-width">
                <label>Биография / комментарий</label>
                <textarea name="biography" id="biography" rows="4"></textarea>
                <div class="error" id="error-biography"></div>
            </div>

            <div class="checkbox-group">
                <label><input type="checkbox" name="contract" id="contract" value="1"> Отправляя заявку, я даю согласие на обработку персональных данных *</label>
                <div class="error" id="error-contract"></div>
            </div>

            <button type="submit">СОХРАНИТЬ</button>
        </form>
    </div>

    <footer>
        Проект студента ПИ-22/2 | ООО «Инжинил», Краснодар, Россия<br>
        © 2025 Учебный проект. Все права защищены.
    </footer>
</div>

<script>
    let currentUserId = <?= isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 'null' ?>;

    const form = document.getElementById('main-form');
    const messageDiv = document.getElementById('message-container');

    function showMessage(text, isError = false) {
        messageDiv.innerHTML = `<div class="${isError ? 'error' : 'success'}">${text}</div>`;
        setTimeout(() => messageDiv.innerHTML = '', 5000);
    }

    function clearErrors() {
        document.querySelectorAll('.error').forEach(e => e.innerHTML = '');
        document.querySelectorAll('input, select, textarea').forEach(e => e.classList.remove('error-input'));
    }

    function displayErrors(errors) {
        clearErrors();
        for (const [field, msg] of Object.entries(errors)) {
            const errDiv = document.getElementById(`error-${field}`);
            if (errDiv) errDiv.innerHTML = msg;
            const inp = document.getElementById(field);
            if (inp) inp.classList.add('error-input');
            if (field === 'languages') document.getElementById('languages')?.classList.add('error-input');
            if (field === 'contract') document.getElementById('contract')?.parentElement?.classList.add('error-input');
        }
    }

    function getFormData() {
        return {
            full_name: document.getElementById('full_name').value,
            phone: document.getElementById('phone').value,
            email: document.getElementById('email').value,
            birth_date: document.getElementById('birth_date').value,
            gender: document.querySelector('input[name="gender"]:checked')?.value || '',
            languages: Array.from(document.getElementById('languages').selectedOptions).map(o => o.value),
            biography: document.getElementById('biography').value,
            contract: document.getElementById('contract').checked ? 1 : 0
        };
    }

    async function submitForm() {
        clearErrors();
        messageDiv.innerHTML = '';
        let data = getFormData();
        let url = '/web-project/api.php';
        let method = 'POST';
        if (currentUserId) {
            method = 'PUT';
            url = `/web-project/api.php?id=${currentUserId}`;
        }
        try {
            const res = await fetch(url, {
                method,
                headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(data)
            });
            const result = await res.json();
            if (res.ok && result.success) {
                if (result.login && result.password) {
                    showMessage(`✅ Успешно! Ваш логин: ${result.login}, пароль: ${result.password}. Сохраните их.`);
                    setTimeout(() => location.reload(), 3000);
                } else {
                    showMessage(result.message || 'Данные сохранены');
                    if (currentUserId) fetchUserData(currentUserId);
                }
            } else {
                if (result.errors) displayErrors(result.errors);
                else showMessage(result.error || 'Ошибка сервера', true);
            }
        } catch (err) {
            showMessage('Ошибка соединения', true);
        }
    }

    async function fetchUserData(userId) {
        try {
            const res = await fetch(`/web-project/api.php?id=${userId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (res.ok) {
                const user = await res.json();
                document.getElementById('full_name').value = user.full_name || '';
                document.getElementById('phone').value = user.phone || '';
                document.getElementById('email').value = user.email || '';
                document.getElementById('birth_date').value = user.birth_date || '';
                if (user.gender) document.querySelector(`input[name="gender"][value="${user.gender}"]`).checked = true;
                const select = document.getElementById('languages');
                Array.from(select.options).forEach(opt => opt.selected = user.languages?.includes(opt.value) || false);
                document.getElementById('biography').value = user.biography || '';
                document.getElementById('contract').checked = user.contract_accepted == 1;
            }
        } catch(e) {}
    }

    form.addEventListener('submit', e => { e.preventDefault(); submitForm(); });

    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const fd = new FormData(loginForm);
            try {
                const res = await fetch('/web-project/api.php?login', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body: fd
                });
                const result = await res.json();
                if (res.ok && result.success) location.reload();
                else showMessage(result.error || 'Ошибка входа', true);
            } catch(e) { showMessage('Ошибка входа', true); }
        });
    }

    if (currentUserId) fetchUserData(currentUserId);
</script>
</body>
</html>

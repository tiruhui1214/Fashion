<?php
// Run the real auth action in isolated child processes with an in-memory database.
if (($argv[1] ?? '') === 'child') {
    session_save_path(sys_get_temp_dir());
    session_start();
    $_SESSION['csrf'] = 'fixture';
    require dirname(__DIR__) . '/app/validation.php';
    require dirname(__DIR__) . '/app/navigation.php';
    function url($page = 'home', $params = [])
    {
        return 'index.php?' . http_build_query(['page' => $page] + $params);
    }
    function go($page = 'home', $params = [])
    {
        echo json_encode(['unexpected_native_redirect' => url($page, $params)]);
        exit;
    }
    function flash($message, $type = 'success')
    {
        $_SESSION['flash'] = [$message, $type];
    }
    function check_csrf()
    {
        if (($_POST['csrf'] ?? '') !== $_SESSION['csrf'])
            throw new RuntimeException('Session expired.');
    }
    function db()
    {
        static $db;
        if (!$db) {
            $db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
            $db->exec('CREATE TABLE users(id INTEGER PRIMARY KEY AUTOINCREMENT,name TEXT,email TEXT UNIQUE,password_hash TEXT,role TEXT,active INTEGER DEFAULT 1)');
            $s = $db->prepare('INSERT INTO users(id,name,email,password_hash,role) VALUES(?,?,?,?,?)');
            $hash = password_hash('FixturePass123!', PASSWORD_DEFAULT);
            $s->execute([1, 'Admin', 'admin@example.test', $hash, 'admin']);
            $s->execute([2, 'Customer', 'customer@example.test', $hash, 'customer']);
        }
        return $db;
    }
    function query($sql, $params = [])
    {
        $s = db()->prepare($sql);
        $s->execute($params);
        return $s;
    }
    function one($sql, $params = [])
    {
        return query($sql, $params)->fetch() ?: null;
    }
    function text_input($name, $max = 255)
    {
        $value = trim((string) ($_POST[$name] ?? ''));
        if ($value === '' || mb_strlen($value) > $max)
            throw new FormValidationException('Invalid ' . $name, [$name => 'Invalid value.']);
        return $value;
    }
    $case = $argv[2];
    $_SERVER = ['REQUEST_METHOD' => 'POST', 'HTTP_ACCEPT' => 'application/json', 'SCRIPT_NAME' => '/index.php'];
    $_GET = ['page' => $case === 'admin' ? 'adminlogin' : 'login'];
    $_POST = ['csrf' => 'fixture', 'action' => 'login', 'email' => $case === 'admin' ? 'admin@example.test' : 'customer@example.test', 'password' => 'FixturePass123!'];
    if (in_array($case, ['return', 'register-return'], true))
        $_POST['return_to'] = 'index.php?page=product&id=8';
    if ($case === 'unsafe')
        $_POST['return_to'] = 'https://evil.test/';
    if ($case === 'wrong')
        $_POST['password'] = 'wrong';
    if ($case === 'csrf')
        $_POST['csrf'] = 'bad';
    if ($case === 'admin')
        $_POST['return_to'] = 'index.php?page=admin&section=orders';
    if (str_starts_with($case, 'register')) {
        $_GET['page'] = 'register';
        $_POST += ['name' => 'New customer', 'confirm_password' => 'FixtureNewTwill!'];
        $_POST['password'] = 'FixtureNewTwill!';
        $_POST['action'] = 'register';
        $_POST['email'] = 'new@example.test';
    }
    require dirname(__DIR__) . '/app/actions.php';
    exit;
}
$checks = 0;
foreach (['direct' => 'index.php?page=home', 'return' => 'index.php?page=product&id=8', 'unsafe' => 'index.php?page=home', 'admin' => 'index.php?page=admin&section=orders', 'register' => 'index.php?page=account', 'register-return' => 'index.php?page=product&id=8', 'wrong' => null, 'csrf' => null] as $case => $expected) {
    $process = proc_open([PHP_BINARY, __FILE__, 'child', $case], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    $data = json_decode($output, true);
    if ($status !== 0 || !is_array($data))
        throw new RuntimeException($case . ': ' . $output . $error);
    if ($expected === null) {
        if ($data['ok'] !== false || isset($data['redirect_url']))
            throw new RuntimeException('Invalid credentials/CSRF accepted');
    } elseif ($data['ok'] !== true || $data['redirect_url'] !== $expected)
        throw new RuntimeException('Wrong auth destination: ' . $case);
    $checks++;
}
echo "$checks auth action navigation checks passed.\n";

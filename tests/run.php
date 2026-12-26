<?php
// php tests/run.php
// Starts the site with an empty database and uses it as a visitor would. Set AWARE_DB to test with MySQL.
declare(strict_types=1);

$root = dirname(__DIR__);
$place = sys_get_temp_dir() . '/aware-' . bin2hex(random_bytes(4));
mkdir($place);
if (!getenv('AWARE_DB')) {
    putenv("AWARE_DB=sqlite:$place/test.sqlite");
}
require "$root/app/boot.php";
ini_set('display_errors', '1');
set_exception_handler(null);
require "$root/app/exam.php";
foreach (['inbox', 'answers', 'attempts', 'failures', 'people'] as $table) {
    if (!is_sqlite(db()) && !str_contains((string) getenv('AWARE_DB'), 'test')) {
        exit("The MySQL database for tests must have \"test\" in its name, because it is emptied.\n");
    }
    run("DELETE FROM $table");
}
$port = 8198;
$server = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', "$root/public"], [1 => ['file', "$place/out", 'w'], 2 => ['file', "$place/err", 'w']], $pipes);
register_shutdown_function(function () use ($server, $place) {
    proc_terminate($server);
    proc_close($server);
    gc_collect_cycles();
    foreach (glob("$place/*") as $file) {
        @unlink($file);
    }
    @rmdir($place);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100_000);
}

final class Browser
{
    public int $status = 0;
    public string $body = '';
    public string $headers = '';
    public string $at = '';
    private array $cookies = [];

    public function open(string $page, ?array $post = null, bool $withToken = true): self
    {
        global $port;
        if ($post !== null && $withToken) {
            $post['token'] ??= $this->token();
        }
        $head = $this->cookies ? 'Cookie: ' . http_build_query($this->cookies, '', '; ') . "\r\n" : '';
        $options = ['method' => $post === null ? 'GET' : 'POST', 'follow_location' => 0, 'ignore_errors' => true, 'header' => $head . "Content-Type: application/x-www-form-urlencoded\r\n"];
        if ($post !== null) {
            $options['content'] = http_build_query($post);
        }
        $this->body = (string) file_get_contents("http://127.0.0.1:$port/$page", false, stream_context_create(['http' => $options]));
        $this->headers = implode("\n", $http_response_header);
        $this->status = (int) substr($http_response_header[0], 9, 3);
        $this->at = $page;
        foreach ($http_response_header as $line) {
            if (preg_match('/^Set-Cookie: (\w+)=([^;]*)/i', $line, $m)) {
                $this->cookies[$m[1]] = $m[2];
            }
        }
        return preg_match('/^Location: (.+)$/mi', $this->headers, $m) ? $this->open(trim($m[1])) : $this;
    }

    public function token(): string
    {
        return preg_match('/name="token" value="(\w+)"/', $this->body, $m) ? $m[1] : '';
    }

    public function cookie(): string
    {
        return $this->cookies['aware'] ?? '';
    }
}

function join_site(string $email, string $name = 'Lina Test'): Browser
{
    $b = (new Browser())->open('register.php');
    return $b->open('register.php', ['name' => $name, 'email' => $email, 'password' => 'a quiet river stone', 'again' => 'a quiet river stone']);
}

function attempt_of(string $email): array
{
    return row('SELECT a.* FROM attempts a JOIN people p ON p.id = a.person WHERE p.email = ? ORDER BY a.id DESC LIMIT 1', [$email]);
}

function take_exam(Browser $b, string $email, int $right): Browser
{
    $b->open('exam.php')->open('exam.php', ['do' => 'begin']);
    $post = ['do' => 'finish'];
    foreach (json_decode(attempt_of($email)['questions']) as $n => $id) {
        $post[$id] = (string) ((bank()[$id]['right'] + ($n < $right ? 0 : 1)) % 4);
    }
    return $b->open('exam.php', $post);
}

$tests = [
    'every page needs an account, except the public ones' => function () {
        foreach (['dashboard.php', 'exam.php', 'result.php?id=1', 'reports.php', 'inbox.php', 'certificate.php?id=1', 'manage.php', 'delete.php'] as $page) {
            same('login.php', (new Browser())->open($page)->at, $page);
        }
    },
    'the question bank is complete' => function () {
        same(30, count(bank()));
        foreach (bank() as $id => $q) {
            same(4, count(array_unique($q['choices'])), $id);
            same(true, $q['right'] >= 0 && $q['right'] < 4 && $q['why'] !== '', $id);
        }
        same([5], array_values(array_unique(array_count_values(array_column(bank(), 'topic')))));
    },
    'registration checks what is entered' => function () {
        $b = (new Browser())->open('register.php');
        $good = ['name' => 'N', 'email' => 'new@test.example', 'password' => 'a quiet river stone', 'again' => 'a quiet river stone'];
        foreach ([['email' => 'no'], ['password' => 'short', 'again' => 'short'], ['password' => 'password123', 'again' => 'password123'], ['again' => 'other'], ['name' => ''], ['name' => ['x']], ['password' => str_repeat('a', 73), 'again' => str_repeat('a', 73)]] as $bad) {
            contains('class="problem"', $b->open('register.php', $bad + $good)->body, json_encode($bad));
        }
        same(0, (int) row("SELECT COUNT(*) AS n FROM people WHERE email = 'new@test.example'")['n']);
        join_site('twice@test.example');
        contains('already exists', $b->open('register.php', ['email' => 'TWICE@test.example'] + $good)->body);
    },
    'names are shown as text, never as markup' => function () {
        $b = join_site('markup@test.example', '<script>alert(1)</script>"\'');
        same(false, str_contains($b->body, '<script>alert'));
        contains('&lt;script&gt;alert(1)&lt;/script&gt;', $b->body);
    },
    'passwords are stored as hashes' => function () {
        join_site('hash@test.example');
        $stored = row("SELECT password FROM people WHERE email = 'hash@test.example'")['password'];
        same(true, password_verify('a quiet river stone', $stored) && !str_contains($stored, 'river'));
    },
    'signing in changes the session number' => function () {
        join_site('session@test.example');
        $b = (new Browser())->open('login.php');
        $before = $b->cookie();
        $b->open('login.php', ['email' => 'session@test.example', 'password' => 'a quiet river stone']);
        same('dashboard.php', $b->at);
        same(true, $before !== '' && $before !== $b->cookie());
    },
    'a wrong address and a wrong password give the same answer' => function () {
        join_site('known@test.example');
        $b = (new Browser())->open('login.php');
        $clean = fn ($html) => preg_replace('/(value|content)="[^"]*"/', '', $html);
        $a = $clean($b->open('login.php', ['email' => 'known@test.example', 'password' => 'wrong'])->body);
        same($a, $clean($b->open('login.php', ['email' => 'unknown@test.example', 'password' => 'wrong'])->body));
    },
    'password guessing is stopped after five tries' => function () {
        join_site('guess@test.example');
        $b = (new Browser())->open('login.php');
        for ($i = 0; $i < 5; $i++) {
            same(200, $b->open('login.php', ['email' => 'guess@test.example', 'password' => "wrong $i"])->status);
        }
        same(429, $b->open('login.php', ['email' => 'guess@test.example', 'password' => 'a quiet river stone'])->status);
        same('login.php', $b->at);
        run('UPDATE failures SET at = at - ?', [LOCK_SECONDS + 1]);
        same('dashboard.php', $b->open('login.php', ['email' => 'guess@test.example', 'password' => 'a quiet river stone'])->at);
    },
    'forms from other sites are refused' => function () {
        $b = join_site('csrf@test.example');
        foreach (['logout.php' => [], 'exam.php' => ['do' => 'begin'], 'delete.php' => ['password' => 'a quiet river stone'], 'inbox.php' => ['email' => 'bank', 'verdict' => 'genuine']] as $page => $post) {
            same(403, $b->open($page, $post, false)->status, $page);
            same(403, $b->open($page, $post + ['token' => 'guess'])->status, $page);
        }
        same('dashboard.php', $b->open('dashboard.php')->at);
    },
    'the browser never receives the right answers before the end' => function () {
        $b = join_site('leak@test.example')->open('exam.php');
        $b->open('exam.php', ['do' => 'begin']);
        contains('<fieldset>', $b->body);
        foreach (json_decode(attempt_of('leak@test.example')['questions']) as $id) {
            same(false, str_contains($b->body, e(bank()[$id]['why'])), $id);
        }
        same(0, preg_match('/right|correct/i', preg_replace('/<fieldset>.*<\/fieldset>/s', '', $b->body)));
    },
    'a score sent by the browser is ignored' => function () {
        $b = join_site('cheat@test.example')->open('exam.php');
        $b->open('exam.php', ['do' => 'begin'])->open('exam.php', ['do' => 'finish', 'score' => '18', 'percentage' => '100', 'total' => '18']);
        same('0', (string) attempt_of('cheat@test.example')['score']);
        contains('not passed yet', $b->body);
    },
    'three questions come from each topic' => function () {
        join_site('mix@test.example')->open('exam.php')->open('exam.php', ['do' => 'begin']);
        $topics = array_count_values(array_map(fn ($id) => bank()[$id]['topic'], json_decode(attempt_of('mix@test.example')['questions'])));
        same([6, [3]], [count($topics), array_values(array_unique($topics))]);
    },
    'the pass mark decides who gets a certificate' => function () {
        // 70% of 18 is 12.6, so 13 passes and 12 does not.
        $b = take_exam(join_site('pass@test.example'), 'pass@test.example', 13);
        contains('72%, passed', $b->body);
        $id = attempt_of('pass@test.example')['id'];
        contains('Lina Test', $b->open("certificate.php?id=$id")->body);
        $b = take_exam(join_site('fail@test.example'), 'fail@test.example', 12);
        contains('67%, not passed yet', $b->body);
        same(404, $b->open('certificate.php?id=' . attempt_of('fail@test.example')['id'])->status);
    },
    'nobody can open the result of another person' => function () {
        take_exam(join_site('mine@test.example'), 'mine@test.example', 18);
        $id = attempt_of('mine@test.example')['id'];
        $other = join_site('other@test.example');
        foreach (['result.php', 'certificate.php'] as $page) {
            same(404, $other->open("$page?id=$id")->status, $page);
        }
        foreach (['abc', '-1', '1%20OR%201=1', ''] as $strange) {
            same(404, $other->open("result.php?id=$strange")->status, $strange);
        }
    },
    'a certificate number can be checked by anyone' => function () {
        $code = attempt_of('mine@test.example')['code'];
        $b = (new Browser())->open('verify.php');
        contains('genuine', $b->open('verify.php', ['code' => strtolower(implode(' ', str_split($code, 4)))])->body);
        same(false, str_contains($b->body, 'Lina Test'));
        contains('No certificate', $b->open('verify.php', ['code' => strrev($code) . 'X'])->body);
    },
    'answers after the time limit do not count' => function () {
        $b = join_site('late@test.example')->open('exam.php');
        $b->open('exam.php', ['do' => 'begin']);
        $ids = json_decode(attempt_of('late@test.example')['questions']);
        same(200, $b->open('exam.php', ['do' => 'save', 'question' => $ids[0], 'choice' => (string) bank()[$ids[0]]['right']] + ['token' => $b->token()])->status);
        run('UPDATE attempts SET started = started - ? WHERE id = ?', [EXAM_SECONDS + GRACE_SECONDS + 1, attempt_of('late@test.example')['id']]);
        $b->open('dashboard.php')->open('exam.php', ['do' => 'save', 'question' => $ids[1], 'choice' => (string) bank()[$ids[1]]['right']]);
        same(409, $b->status);
        same('1', (string) attempt_of('late@test.example')['score']);
    },
    'only questions and choices of this attempt are saved' => function () {
        $b = join_site('odd@test.example')->open('exam.php');
        $b->open('exam.php', ['do' => 'begin']);
        $token = $b->token();
        $ids = json_decode(attempt_of('odd@test.example')['questions']);
        $absent = array_values(array_diff(array_keys(bank()), $ids))[0];
        foreach ([[$absent, '1'], [$ids[0], '4'], [$ids[0], '-1'], [$ids[0], "1' OR 1"], ['nothing', '0']] as [$q, $c]) {
            same(409, $b->open('exam.php', ['do' => 'save', 'question' => $q, 'choice' => $c, 'token' => $token])->status, "$q $c");
        }
        same([], answers(attempt_of('odd@test.example')));
    },
    'an open exam continues with its answers' => function () {
        $b = join_site('resume@test.example')->open('exam.php');
        $b->open('exam.php', ['do' => 'begin']);
        $before = attempt_of('resume@test.example');
        $id = json_decode($before['questions'])[0];
        $b->open('exam.php', ['do' => 'save', 'question' => $id, 'choice' => '2']);
        $b->open('exam.php');
        same(1, substr_count($b->body, ' checked>'));
        same($before['id'], attempt_of('resume@test.example')['id']);
    },
    'the first decision about an email counts' => function () {
        $b = join_site('mail@test.example')->open('inbox.php');
        $b->open('inbox.php', ['email' => 'bank', 'verdict' => 'genuine']);
        contains('Wrong. This message is phishing', $b->body);
        $b->open('inbox.php?open=parcel')->open('inbox.php', ['email' => 'bank', 'verdict' => 'phishing']);
        same('0', (string) row("SELECT correct FROM inbox i JOIN people p ON p.id = i.person WHERE p.email = 'mail@test.example' AND i.email = 'bank'")['correct']);
        same(false, str_contains((new Browser())->open('inbox.php?open=bank')->body, 'It threatens you'));
    },
    'the managers page is closed to others and hides small groups' => function () {
        $b = join_site('boss@test.example');
        same(403, $b->open('manage.php')->status);
        run("UPDATE people SET role = 'manager' WHERE email = 'boss@test.example'");
        contains('Where training helps most', $b->open('manage.php')->body);
        run("DELETE FROM attempts WHERE person NOT IN (SELECT id FROM people WHERE email IN ('mine@test.example', 'pass@test.example'))");
        contains('once five people', $b->open('manage.php')->body);
    },
    'deleting an account removes everything about the person' => function () {
        $b = take_exam(join_site('leave@test.example'), 'leave@test.example', 18);
        $attempt = attempt_of('leave@test.example');
        contains('not right', $b->open('delete.php')->open('delete.php', ['password' => 'wrong'])->body);
        same('index.php', $b->open('delete.php', ['password' => 'a quiet river stone'])->at);
        same(null, row('SELECT 1 FROM attempts WHERE id = ?', [$attempt['id']]));
        same(null, row('SELECT 1 FROM answers WHERE attempt = ?', [$attempt['id']]));
        same('login.php', $b->open('dashboard.php')->at);
    },
    'pages send protective headers' => function () {
        $b = (new Browser())->open('login.php');
        foreach (["default-src 'none'", 'nosniff', 'HttpOnly', 'SameSite=Lax', "frame-ancestors 'none'"] as $part) {
            contains($part, $b->headers);
        }
        same(false, stripos($b->headers, 'X-Powered-By'));
        same(false, (bool) preg_match('/<script>|\son\w+=|style="/', $b->body));
    },
    'only the public folder is served' => function () {
        foreach (['../app/questions.php', 'app/questions.php', '../data/awareness.sqlite', '%2e%2e/app/boot.php'] as $path) {
            $b = (new Browser())->open($path);
            same(false, str_contains($b->body, 'SQLite format') || str_contains($b->body, 'declare(strict'), $path);
        }
    },
];

function same(mixed $want, mixed $got, string $about = ''): void
{
    if ($want !== $got) {
        throw new Exception("$about expected " . json_encode($want) . ', got ' . json_encode($got));
    }
}

function contains(string $part, string $text, string $about = ''): void
{
    if (!str_contains($text, $part)) {
        throw new Exception("$about does not contain \"$part\". Page: " . mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($text))), 0, 300));
    }
}

$failed = 0;
foreach ($tests as $name => $test) {
    try {
        $test();
        echo "ok    $name\n";
    } catch (Exception $problem) {
        $failed++;
        echo "FAIL  $name\n      {$problem->getMessage()}\n";
    }
}
$errors = preg_match_all('/(Warning|Notice|Deprecated|Fatal error|Exception)/', (string) file_get_contents("$place/err"));
echo count($tests) - $failed, ' of ', count($tests), " tests passed. $errors warnings in the server log.\n";
exit($failed || $errors ? 1 : 0);

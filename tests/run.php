<?php

/**
 * php tests/run.php
 * Starts the library on a port of its own with a database of its own, and uses it like a browser would.
 */

if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__);
$database = tempnam(sys_get_temp_dir(), 'library');
$port = 8000 + random_int(500, 1500);
putenv("LIBRARY_DSN=sqlite:$database");
exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("$root/Database/setup.php"), $output, $failed);
$failed && exit("The setup failed:\n" . implode("\n", $output) . "\n");
$server = proc_open([PHP_BINARY, '-d', 'display_errors=1', '-S', "127.0.0.1:$port", '-t', $root, "$root/router.php"], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
register_shutdown_function(function () use ($server, $database) {
    proc_terminate($server);
    @unlink($database);
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}
$db = new PDO("sqlite:$database");
$one = fn (string $sql) => $db->query($sql)->fetchColumn();

/** A visitor with a browser of their own. */
class Visitor
{
    public int $status = 0;

    public string $body = '';

    public string $location = '';

    private array $cookies = [];

    private string $token = '';

    public function __construct(private int $port)
    {
    }

    public function get(string $path): self
    {
        return $this->send('GET', $path);
    }

    /** Sends a form the way a page does, with its token. */
    public function post(string $path, array $data = []): self
    {
        if ($this->token === '') {
            $this->get('login.php');
            $this->get('index.php');
        }

        return $this->send('POST', $path, $data + ['token' => $this->token]);
    }

    public function follow(): self
    {
        return $this->get(ltrim($this->location, '/'));
    }

    public function logIn(string $name, string $password = 'Library1!'): self
    {
        $this->get('login.php');
        $this->post('Process-login-signup/process-login.php', ['username' => $name, 'password' => $password]);

        return $this->get('index.php');
    }

    private function send(string $method, string $path, array $data = []): self
    {
        $headers = ['Content-Type: application/x-www-form-urlencoded', 'Cookie: ' . http_build_query($this->cookies, '', '; ')];
        $context = stream_context_create(['http' => ['method' => $method, 'header' => $headers, 'content' => http_build_query($data), 'ignore_errors' => true, 'follow_location' => 0]]);
        $this->body = (string) file_get_contents("http://127.0.0.1:{$this->port}/" . strtok($path, '#'), false, $context);
        $this->location = '';
        foreach ($http_response_header as $header) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $header, $match)) {
                $this->status = (int) $match[1];
            } elseif (preg_match('/^Set-Cookie: ([^=]+)=([^;]*)/i', $header, $match)) {
                $this->cookies[$match[1]] = $match[2];
            } elseif (preg_match('/^Location: (.+)/i', $header, $match)) {
                $this->location = trim($match[1]);
            }
        }
        if (preg_match('/name="token" value="([0-9a-f]+)"/', $this->body, $match)) {
            $this->token = $match[1];
        }
        if (preg_match('/<b>(Warning|Notice|Deprecated|Fatal error)|Uncaught/', $this->body)) {
            check("no PHP message on $path", false);
        }

        return $this;
    }

    public function sees(string $text): bool
    {
        return str_contains($this->body, $text);
    }
}

$wrong = 0;
$done = 0;
function check(string $what, bool $right): void
{
    global $wrong, $done;
    $done++;
    if (!$right) {
        $wrong++;
        echo "WRONG  $what\n";
    }
}

$guest = new Visitor($port);
$jana = (new Visitor($port))->logIn('jana.reads');
$stefan = (new Visitor($port))->logIn('stefan.k');
$admin = (new Visitor($port))->logIn('LIBRARIAN');

// ---------- Pages ----------
foreach (['index.php', '', 'book-display.php?id=1', 'login.php', 'register.php', 'index.php?category[]=Horror&category[]=Humor', 'index.php?category=x', 'style.css', 'favicon.svg'] as $page) {
    check("a guest opens /$page", $guest->get($page)->status === 200);
}
check('categories filter the list', $guest->get('index.php?category[]=Horror')->sees('4 books') && !$guest->sees('Boundaries'));
check('a guest sees no notes', !$guest->get('book-display.php?id=1')->sees('green light'));
check('a missing book is 404', $guest->get('book-display.php?id=999')->status === 404 && $guest->get('book-display.php?id=abc')->status === 404);
foreach (['Database/library.sqlite', 'Database/project_2_db.sql', 'Database/setup.php', 'Classes/User.php', 'config.example.php', 'README.md', '.git/config', 'Components/../Database/setup.php', 'tests/run.php', 'database/setup.php'] as $file) {
    check("nobody can open $file", $guest->get($file)->status === 404);
}

// ---------- Who may do what ----------
$admins = ['Book-CRUD/add-book.php', 'Book-CRUD/edit-book.php?id=1', 'Book-CRUD/delete-book.php', 'Author-CRUD/add-author.php', 'Author-CRUD/edit-author.php?id=1', 'Author-CRUD/delete-author.php',
    'Category-CRUD/add-category.php', 'Category-CRUD/edit-category.php', 'Category-CRUD/delete-category.php', 'Comment-CRUD/aprove-comment.php', 'Comment-CRUD/decline-comment.php'];
$before = [$one('SELECT COUNT(*) FROM book'), $one('SELECT COUNT(*) FROM author WHERE deleted = 0'), $one('SELECT COUNT(*) FROM category WHERE deleted = 0'), $one('SELECT COUNT(*) FROM comment WHERE status = 0')];
foreach ($admins as $path) {
    $data = ['id' => 1, 'title' => 'Hacked', 'firstname' => 'Hacked'];
    check("a guest cannot use $path", $guest->post($path, $data)->status === 303 && str_ends_with($guest->location, '/login.php'));
    check("a reader cannot use $path", $jana->post($path, $data)->status === 403);
    check("$path needs the token", $admin->post($path, ['token' => 'x'] + $data)->status === 403);
}
foreach (['Book-CRUD/delete-book.php?id=1', 'Comment-CRUD/aprove-comment.php?id=4', 'Comment-CRUD/delete-comment.php?id=1', 'Note-CRUD/delete-note.php?id=1', 'logout.php'] as $path) {
    check("a link cannot use $path", $admin->get($path)->status === 405);
}
foreach (['adminDashboard.php', 'Admin-views/view-books.php', 'Admin-views/view-authors.php', 'Admin-views/view-categories.php'] as $path) {
    check("only admins open $path", $guest->get($path)->status === 303 && $jana->get($path)->status === 403 && $admin->get($path)->status === 200);
}
check('nothing changed', $before === [$one('SELECT COUNT(*) FROM book'), $one('SELECT COUNT(*) FROM author WHERE deleted = 0'), $one('SELECT COUNT(*) FROM category WHERE deleted = 0'), $one('SELECT COUNT(*) FROM comment WHERE status = 0')]);

// ---------- Log in and sign up ----------
$new = new Visitor($port);
$new->get('login.php');
$new->post('Process-login-signup/process-login.php', ['username' => 'librarian', 'password' => 'wrong'])->follow();
check('a wrong password says so, and the name stays', $new->sees('do not belong together') && $new->sees('value="librarian"') && !$new->sees('value="wrong"'));
$new->get('register.php');
foreach ([['abc', 'Library1!'], ['with space', 'Library1!'], ['<b>bold</b>', 'Library1!'], ['JANA.reads', 'Library1!'], ['newreader', 'library1!'], ['newreader', 'Library11'], ['newreader', 'Li1!']] as [$name, $password]) {
    $new->post('Process-login-signup/process-signup.php', ['username' => $name, 'password' => $password]);
    check("no account for $name with $password", str_contains($new->location, 'register.php'));
}
$new->post('Process-login-signup/process-signup.php', ['username' => 'Ѓорѓи.чита', 'password' => 'Library1!', 'role' => 1, 'book' => 3]);
check('a new reader comes back to the book', str_ends_with($new->location, 'book-display.php?id=3'));
check('a new reader is no admin', (int) $one("SELECT role FROM users WHERE username = 'Ѓорѓи.чита'") === 0 && $new->get('adminDashboard.php')->status === 403);
$new->get('index.php')->post('logout.php');
check('logging out works', $new->get('index.php')->sees('Log in'));

// ---------- Notes ----------
$jana->get('book-display.php?id=2');
$jana->post('Note-CRUD/save-note.php', ['bookId' => 2, 'note' => '<script>alert("note")</script>', 'userId' => 1]);
check('a note is saved for the reader who wrote it', (int) $one('SELECT user_id FROM notes ORDER BY id DESC') === (int) $one("SELECT id FROM users WHERE username = 'jana.reads'"));
check('a note is shown as text', $jana->get('book-display.php?id=2')->sees('&lt;script&gt;alert') && !$jana->sees('<script>alert'));
check('the list shows the note', $jana->get('index.php')->sees('Open The Da Vinci Code') && $jana->sees('1 note'));
check('nobody else sees it', !$stefan->get('book-display.php?id=2')->sees('alert') && !$admin->get('book-display.php?id=2')->sees('alert'));
$note = (int) $one('SELECT MAX(id) FROM notes');
check('nobody else changes it', $stefan->post('Note-CRUD/edit-note.php', ['id' => $note, 'note' => 'Mine now'])->status === 404 && $admin->post('Note-CRUD/delete-note.php', ['id' => $note])->status === 404);
$jana->post('Note-CRUD/edit-note.php', ['id' => $note, 'note' => str_repeat('ж', 256)])->follow();
check('a note that is too long comes back', $jana->sees('These are 256.') && $jana->sees(str_repeat('ж', 256)));
$jana->post('Note-CRUD/edit-note.php', ['id' => $note, 'note' => 'Changed']);
check('a note can be changed', $one("SELECT note FROM notes WHERE id = $note") === 'Changed');
$jana->post('Note-CRUD/delete-note.php', ['id' => $note]);
check('a note can be deleted', !$one("SELECT COUNT(*) FROM notes WHERE id = $note"));
check('an empty note is not saved', $jana->post('Note-CRUD/save-note.php', ['bookId' => 2, 'note' => '  '])->follow()->sees('Write something first.'));
check('no note without a book', $jana->post('Note-CRUD/save-note.php', ['bookId' => 999, 'note' => 'x'])->status === 404);

// ---------- Comments ----------
$stefan->post('Comment-CRUD/post-comment.php', ['bookId' => 4, 'comment' => '<img src=x onerror=alert(1)>', 'userId' => 1, 'status' => 1]);
$comment = (int) $one('SELECT MAX(id) FROM comment');
check('a comment belongs to the reader who wrote it and waits', $one("SELECT username FROM users JOIN comment ON users.id = user_id WHERE comment.id = $comment AND status = 0") === 'stefan.k');
check('others do not see it yet', !$jana->get('book-display.php?id=4')->sees('onerror') && $stefan->get('book-display.php?id=4')->sees('once an admin has approved it'));
$stefan->post('Comment-CRUD/post-comment.php', ['bookId' => 4, 'comment' => 'A second one']);
check('one comment for each book', $stefan->follow()->sees('already') && (int) $one('SELECT COUNT(*) FROM comment WHERE book_id = 4 AND user_id = 3') === 1);
check('the admin reads it as text', $admin->get('adminDashboard.php')->sees('&lt;img src=x') && !$admin->sees('<img src=x') && $admin->sees('4 comments to read'));
$admin->post('Comment-CRUD/aprove-comment.php', ['id' => $comment]);
check('an approved comment is public, as text', $guest->get('book-display.php?id=4')->sees('&lt;img src=x onerror') && !$guest->sees('<img src=x'));
check('nobody else deletes it', $jana->post('Comment-CRUD/delete-comment.php', ['id' => $comment, 'bookId' => 4])->status === 404);
$admin->post('Comment-CRUD/decline-comment.php', ['id' => $comment, 'show' => 'approved']);
check('a declined comment is gone for others', !$guest->get('book-display.php?id=4')->sees('onerror') && $stefan->get('index.php')->sees('Your comment was declined'));
$stefan->post('Comment-CRUD/delete-comment.php', ['id' => $comment, 'bookId' => 4]);
check('the writer deletes it', !$one("SELECT COUNT(*) FROM comment WHERE id = $comment"));

// ---------- Admin ----------
$book = ['title' => 'Ѓавол & "Ко"', 'publication_year' => '2020-02-29', 'number_of_pages' => '320', 'photo' => '', 'cover' => 'green', 'summary' => 'A test.', 'author_id' => '1', 'category_id' => '1'];
$admin->post('Book-CRUD/add-book.php', $book);
check('a book is added, with a cover of ours', $one('SELECT photo FROM book ORDER BY id DESC') === 'cover:green' && $guest->get('index.php')->sees('Ѓавол &amp; &quot;Ко&quot;'));
$id = (int) $one('SELECT MAX(id) FROM book');
foreach (['title' => '', 'publication_year' => '2999-01-01', 'number_of_pages' => '-3', 'photo' => 'javascript:alert(1)', 'summary' => str_repeat('a', 501), 'author_id' => '999', 'category_id' => ''] as $name => $value) {
    $admin->post('Book-CRUD/add-book.php', [$name => $value] + $book)->follow();
    check("a book with a wrong $name is not added", $admin->sees('class="error"') && (int) $one('SELECT MAX(id) FROM book') === $id);
}
$admin->post("Book-CRUD/edit-book.php?id=$id", ['title' => 'New title', 'photo' => 'https://example.com/a.jpg'] + $book);
check('a book can be changed', $one("SELECT title || photo FROM book WHERE id = $id") === 'New titlehttps://example.com/a.jpg' && $guest->get("book-display.php?id=$id")->sees('src="https://example.com/a.jpg"'));
check('a drawn cover stays when the book is changed', $admin->get('Book-CRUD/edit-book.php?id=1')->sees('value="gatsby" checked'));
$jana->post('Note-CRUD/save-note.php', ['bookId' => $id, 'note' => 'Goes with the book']);
$admin->post('Book-CRUD/delete-book.php', ['id' => $id]);
check('a deleted book takes its notes along', !$one("SELECT COUNT(*) FROM notes WHERE book_id = $id") && $guest->get("book-display.php?id=$id")->status === 404);

$admin->post('Author-CRUD/add-author.php', ['firstname' => 'A', 'lastname' => 'Bo', 'biography' => 'Too short'])->follow();
check('an author needs a name and a text', substr_count($admin->body, 'class="error"') === 2);
$admin->post('Author-CRUD/edit-author.php?id=1', ['firstname' => 'Francis', 'lastname' => 'Fitzgerald', 'biography' => str_repeat('a', 255)]);
check('an author can be changed', $one('SELECT firstname FROM author WHERE id = 1') === 'Francis');
$admin->post('Author-CRUD/delete-author.php', ['id' => 1]);
check('the books of a deleted author are hidden from readers', !$jana->get('index.php')->sees('The Great Gatsby</span>') && $jana->get('book-display.php?id=1')->status === 404 && $admin->get('Admin-views/view-books.php')->sees('Hidden'));

$admin->post('Category-CRUD/add-category.php', ['title' => 'horror'])->follow();
check('a category exists once', $admin->sees('there already'));
$horror = (int) $one("SELECT id FROM category WHERE title = 'Horror'");
$admin->post('Category-CRUD/delete-category.php', ['id' => $horror]);
check('a deleted category hides its books', !$guest->get('index.php')->sees('Time Chamber'));
$admin->post('Category-CRUD/add-category.php', ['title' => 'Horror']);
check('adding it again brings them back', $guest->get('index.php')->sees('Time Chamber') && (int) $one("SELECT COUNT(*) FROM category WHERE title = 'Horror'") === 1);
$admin->post('Category-CRUD/edit-category.php', ['id' => $horror, 'title' => 'Scary']);
check('a category can be renamed', $guest->get('index.php')->sees('Scary'));

echo $wrong ? "\n$wrong of $done checks failed.\n" : "All $done checks passed.\n";
exit($wrong ? 1 : 0);

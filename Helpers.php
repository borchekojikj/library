<?php

/**
 * What every page uses: safe output, addresses, forms, and who may do what.
 */

/** Text for a page. Everything people typed goes through here. */
function e($text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** The address of a page, also when the library lives in a folder such as localhost/library. */
function url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        // This page is /library/login.php in the browser and login.php in this folder. What is left over is the folder.
        $page = str_replace('\\', '/', substr(realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '', strlen(__DIR__)));
        $address = $_SERVER['SCRIPT_NAME'] ?? '';
        $base = $page !== '' && str_ends_with($address, $page) ? implode('/', array_map('rawurlencode', explode('/', substr($address, 0, -strlen($page))))) : '';
    }

    return $base . '/' . $path;
}

function redirect(string $path, ?string $message = null): never
{
    if ($message !== null) {
        $_SESSION['message'] = $message;
    }
    header('Location: ' . url($path), true, 303);
    exit;
}

/** Ends with a short page instead of the one that was asked for. */
function stop(int $code, string $title, string $text): never
{
    http_response_code($code);
    page_start($title);
    echo '<main class="inner page narrow"><h1>' . e($title) . '</h1><p class="lead">' . e($text) . '</p><p><a class="btn" href="' . e(url('index.php')) . '">See all books</a></p></main>';
    page_end();
    exit;
}

// ---------- Who is here ----------

function user_id(): ?int
{
    return isset($_SESSION['userId']) ? (int) $_SESSION['userId'] : null;
}

function is_admin(): bool
{
    return user_id() !== null && ($_SESSION['status'] ?? '') === 'admin';
}

function require_login(): int
{
    return user_id() ?? redirect('login.php', 'Log in first.');
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        stop(403, 'This page is for admins', 'Your account can read books, write notes and comment.');
    }
}

// ---------- Forms ----------

function csrf_token(): string
{
    return $_SESSION['token'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="token" value="' . csrf_token() . '">';
}

/** For everything that changes something: a form from this site, never a link or another website. */
function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        stop(405, 'That is not a page', 'Use the button on the page you came from.');
    }
    if (!is_string($_POST['token'] ?? null) || !hash_equals(csrf_token(), $_POST['token'])) {
        stop(403, 'This form is too old', 'Go back, load the page again and send it once more.');
    }
}

/** A text field of the form, without spaces around it. */
function input(string $name): string
{
    $value = $_POST[$name] ?? '';

    return is_string($value) ? trim($value) : '';
}

/** Back to the form with what was typed and what is wrong with it. */
function form_failed(string $form, string $path, array $errors, array $data = []): never
{
    $_SESSION['form'] = compact('form', 'errors', 'data');
    redirect($path);
}

/** What form_failed() left behind, once. */
function form_state(string $form): array
{
    if (($_SESSION['form']['form'] ?? null) !== $form) {
        return ['errors' => [], 'data' => []];
    }
    $state = $_SESSION['form'];
    unset($_SESSION['form']);

    return $state;
}

/** A labelled input with its error. $options: type, hint, attributes as a string. */
function field(string $name, string $label, $value = '', array $errors = [], array $options = []): string
{
    $type = $options['type'] ?? 'text';
    $id = ($options['id'] ?? '') . $name;
    $error = $errors[$name] ?? null;
    $attributes = "id=\"" . e($id) . "\" name=\"" . e($name) . "\" " . ($options['attributes'] ?? '') . ($error ? " aria-invalid=\"true\" aria-describedby=\"" . e($id) . "-error\"" : '');
    $html = '<div class="field"><label for="' . e($id) . '">' . e($label) . '</label>';

    if ($type === 'textarea') {
        $html .= "<textarea $attributes>" . e($value) . '</textarea>';
    } elseif ($type === 'select') {
        $html .= "<select $attributes>";
        foreach ($options['choices'] as $key => $text) {
            $html .= '<option value="' . e($key) . '"' . ((string) $key === (string) $value ? ' selected' : '') . '>' . e($text) . '</option>';
        }
        $html .= '</select>';
    } else {
        $html .= '<input type="' . e($type) . "\" $attributes value=\"" . e($value) . '">';
    }

    return $html . ($error ? '<span class="error" id="' . e($id) . '-error">' . e($error) . '</span>' : (isset($options['hint']) ? '<small>' . e($options['hint']) . '</small>' : '')) . '</div>';
}

/** A button that is a form of its own. With $sure it asks first. */
function action_button(string $path, string $label, array $values = [], string $class = 'btn btn--soft', ?string $sure = null, ?string $name = null): string
{
    $html = '<form method="post" action="' . e(url($path)) . '"' . ($sure ? ' data-sure="' . e($sure) . '"' : '') . '>' . csrf_field();
    foreach ($values as $key => $value) {
        $html .= '<input type="hidden" name="' . e($key) . '" value="' . e($value) . '">';
    }

    return $html . '<button type="submit" class="' . e($class) . '"' . ($name ? ' aria-label="' . e($name) . '"' : '') . '>' . e($label) . '</button></form>';
}

// ---------- Words ----------

function plural(int $count, string $one, string $many): string
{
    return number_format($count) . ' ' . ($count === 1 ? $one : $many);
}

function shorten(string $text, int $length): string
{
    return mb_strlen($text) <= $length ? $text : rtrim(mb_substr($text, 0, $length), " \t\n\r,.;:") . '…';
}

function nice_date(string $date): string
{
    $day = date_create($date);

    return $day ? $day->format($day->format('Y') === date('Y') ? 'j F' : 'j F Y') : '';
}

<?php
/**
 * PostToolUse hook: scans the text Claude just wrote into a .php/.phtml file for
 * risky Magento patterns and returns reminders as additional context.
 *
 * It never blocks: the edit has already happened, and a pattern match is a hint,
 * not a verdict. Only the newly written text is scanned, so existing code in the
 * file does not trigger reminders on every edit.
 */

declare(strict_types=1);

const PHP_RULES = [
    'object_manager' => [
        'regex' => '/ObjectManager::getInstance\s*\(/',
        'reminder' => 'ObjectManager::getInstance() in module code: inject the dependency (or its Factory/Proxy) through the constructor instead.',
    ],
    'unserialize' => [
        'regex' => '/(?<![\w>:$\\\\])unserialize\s*\(/',
        'reminder' => 'unserialize(): object injection risk on any data that can come from outside. Use Magento\Framework\Serialize\Serializer\Json.',
    ],
    'superglobals' => [
        'regex' => '/\$_(GET|POST|REQUEST|COOKIE|SERVER|FILES|SESSION)\b/',
        'reminder' => 'Superglobal access: use RequestInterface / CookieManagerInterface / session models, so input goes through Magento and stays testable.',
    ],
    'sql_concat' => [
        'regex' => '/->(query|where|orWhere|having|exec|fetchAll|fetchRow|fetchOne|fetchCol|fetchPairs|fetchAssoc)\s*\(\s*("[^"]*\$|[\'"][^\'"]*[\'"]\s*\.\s*\$)|[\'"][^\'"]*\b(SELECT|UPDATE|DELETE|INSERT|WHERE)\b[^\'"]*[\'"]\s*\.\s*\$/i',
        'reminder' => 'SQL built from a variable: use bind parameters (? placeholders) or quoteInto(). Concatenate only values cast with (int).',
    ],
    'debug_output' => [
        'regex' => '/(?<![\w>:$\\\\])(var_dump|debug_zval_dump)\s*\(|(?<![\w>:$\\\\])(die|exit)\s*[(;]/',
        'reminder' => 'var_dump()/die()/exit: leaks internal state and skips Magento\'s response handling. Use a logger and return a result object.',
    ],
    'code_execution' => [
        'regex' => '/(?<![\w>:$\\\\])(eval|assert|create_function|shell_exec|exec|system|passthru|popen|proc_open)\s*\(/',
        'reminder' => 'Code/shell execution: never with external input. Prefer an explicit API; if a process is unavoidable, pass every argument through escapeshellarg().',
    ],
    'raw_curl' => [
        'regex' => '/(?<![\w>:$\\\\])curl_init\s*\(/',
        'reminder' => 'curl_init(): use Magento\Framework\HTTP\ClientInterface (or a factory-created HTTP client) so timeouts are explicit and the call can be mocked in tests.',
    ],
    'weak_random' => [
        'regex' => '/(?<![\w>:$\\\\])(rand|mt_rand|uniqid|lcg_value)\s*\(/',
        'reminder' => 'rand()/mt_rand()/uniqid() are predictable. For tokens, nonces or passwords use random_bytes() or Magento\Framework\Math\Random.',
    ],
    'raw_headers' => [
        'regex' => '/(?<![\w>:$\\\\])(header|setcookie|session_start)\s*\(/',
        'reminder' => 'header()/setcookie()/session_start(): use the Response object, CookieManagerInterface and Magento sessions; raw calls bypass FPC and cookie settings.',
    ],
];

const PHTML_RULES = [
    'unescaped_output' => [
        // Output that does not start with an escaper call, a child-block render, an explicit
        // @noEscape marker or a numeric cast.
        'regex' => '/(<\?=|\becho\b)\s*(?!\$escaper->|\$block->escape|\$this->escape|\$block->get(Child|ChildChild|Block)Html\b|\/\*\s*@noEscape\s*\*\/|\((int|float|bool)\)|\?>)\S/',
        'reminder' => 'Unescaped output in a template: wrap it in $escaper->escapeHtml()/escapeHtmlAttr()/escapeUrl()/escapeJs(); mark safe HTML explicitly with /* @noEscape */.',
    ],
    'inline_script' => [
        'regex' => '/<script(?![^>]*\bsrc=)(?![^>]*type=["\'](text\/x-magento-(init|template)|application\/(ld\+)?json)["\'])[^>]*>/i',
        'reminder' => 'Inline executable <script>: under Content Security Policy it may be blocked. Use text/x-magento-init with a JS component, or $secureRenderer->renderTag().',
    ],
];

/**
 * Read the hook payload from stdin.
 *
 * @return array<string, mixed>
 */
function readPayload(): array
{
    $raw = stream_get_contents(STDIN);
    $data = is_string($raw) ? json_decode($raw, true) : null;

    return is_array($data) ? $data : [];
}

/**
 * Collect the text that this tool call added to the file.
 *
 * @param array<string, mixed> $input
 * @return string
 */
function writtenText(array $input): string
{
    if (isset($input['content']) && is_string($input['content'])) {
        return $input['content'];
    }
    if (isset($input['new_string']) && is_string($input['new_string'])) {
        return $input['new_string'];
    }
    $parts = [];
    foreach ((array)($input['edits'] ?? []) as $edit) {
        if (is_array($edit) && isset($edit['new_string']) && is_string($edit['new_string'])) {
            $parts[] = $edit['new_string'];
        }
    }

    return implode("\n", $parts);
}

/**
 * Whether the file is test, vendor or generated code that the rules do not apply to.
 *
 * @param string $path
 * @return bool
 */
function isExcluded(string $path): bool
{
    return (bool)preg_match('#/(Test|Tests|tests|vendor|generated|dev)/|Test\.php$#', $path);
}

/**
 * Find the first line of the text that matches the rule.
 *
 * @param string $text
 * @param string $regex
 * @return string|null
 */
function firstMatchingLine(string $text, string $regex): ?string
{
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        // Comment lines describe code, they do not run it.
        if (preg_match('#^\s*(\*|//|\#|/\*)#', $line)) {
            continue;
        }
        if (preg_match($regex, $line)) {
            $line = trim($line);

            return strlen($line) > 120 ? substr($line, 0, 117) . '...' : $line;
        }
    }

    return null;
}

$payload = readPayload();
$input = is_array($payload['tool_input'] ?? null) ? $payload['tool_input'] : [];
$path = is_string($input['file_path'] ?? null) ? $input['file_path'] : '';

if ($path === '' || isExcluded($path)) {
    exit(0);
}

if (str_ends_with($path, '.phtml')) {
    // Templates mix PHP and HTML, so both rule sets apply.
    $rules = PHTML_RULES + PHP_RULES;
} elseif (str_ends_with($path, '.php')) {
    $rules = PHP_RULES;
} else {
    exit(0);
}

$text = writtenText($input);
if (trim($text) === '') {
    exit(0);
}

$found = [];
foreach ($rules as $rule) {
    $line = firstMatchingLine($text, $rule['regex']);
    if ($line !== null) {
        $found[] = '- ' . $rule['reminder'] . "\n  Matched: " . $line;
    }
}

if ($found === []) {
    exit(0);
}

$message = 'magento-skills pattern check for ' . $path . ":\n"
    . implode("\n", $found) . "\n"
    . 'These are pattern matches, not verdicts: fix the real ones, ignore the justified ones.';

echo json_encode([
    'hookSpecificOutput' => [
        'hookEventName' => 'PostToolUse',
        'additionalContext' => $message,
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

exit(0);

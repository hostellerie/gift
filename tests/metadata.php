<?php
/**
 * Gift 0.5.10 | tests/metadata.php
 * Check source headers, function PHPDoc and the parity of Gift locales.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
$root = dirname(__DIR__);
$manifest = json_decode(file_get_contents($root . '/plugin.json'), true);
$sources = new RecursiveCallbackFilterIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    function ($file) {
        return !$file->isDir() || (substr($file->getFilename(), 0, 1) !== '.' && $file->getFilename() !== 'dist');
    }
);
$iterator = new RecursiveIteratorIterator($sources);
$checked = 0;
$functions = 0;
$errors = array();
require_once $root . '/autoinstall.php';
$install = plugin_autoinstall_gift('gift')['info'];
if ($manifest['schema'] !== 1 || $manifest['id'] !== $install['pi_name']
    || $manifest['name'] !== $install['pi_display_name']
    || $manifest['version'] !== $install['pi_version']
    || $manifest['requires']['geeklog'] !== $install['pi_gl_version']
    || !version_compare(PHP_VERSION, $manifest['requires']['php'], '>=')) {
    $errors[] = 'Gift manifest and native installer metadata disagree.';
}
if (isset($manifest['icon']) && (!preg_match('~\Aadmin/[a-z0-9/_.-]+\z~iD', $manifest['icon'])
    || strpos($manifest['icon'], '..') !== false || !is_file($root . '/' . $manifest['icon']))) {
    $errors[] = 'Gift manifest icon is not a packaged local asset.';
}
foreach ($iterator as $file) {
    $relative = substr($file->getPathname(), strlen($root) + 1);
    if (preg_match('~\.(?:css|js|thtml|svg)\z~D', $relative)) {
        $asset = file_get_contents($file->getPathname());
        $pattern = preg_match('~\.(?:css|js)\z~D', $relative) ? '~\A\s*/\*(.*?)\*/~s' : '~\A\s*<!--(.*?)-->~s';
        if (!preg_match($pattern, $asset, $header) || strpos($header[1], 'Gift') === false
            || strpos($header[1], $manifest['version']) === false || strpos($header[1], $relative) === false) {
            $errors[] = $relative . ': missing versioned asset header';
        }
        continue;
    }
    if (!preg_match('~\.(?:php|inc)\z~D', $relative)) {
        continue;
    }
    $contents = file_get_contents($file->getPathname());
    if (!preg_match('~\A<\?php\s*/\*\*(.*?)\*/~s', $contents, $header)
        || strpos($header[1], 'Gift') === false || strpos($header[1], $manifest['version']) === false
        || strpos($header[1], $relative) === false) {
        $errors[] = $relative . ': missing versioned file header';
    }
    ++$checked;
    $tokens = token_get_all($contents);
    $length = count($tokens);
    for ($i = 0; $i < $length; ++$i) {
        if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
            continue;
        }
        $next = $i + 1;
        while ($next < $length && is_array($tokens[$next]) && $tokens[$next][0] === T_WHITESPACE) {
            ++$next;
        }
        if (!is_array($tokens[$next]) || $tokens[$next][0] !== T_STRING) {
            continue; // Anonymous closures have no named API contract.
        }
        ++$functions;
        $name = $tokens[$next][1];
        $previous = $i - 1;
        while ($previous >= 0 && is_array($tokens[$previous]) && in_array($tokens[$previous][0],
            array(T_WHITESPACE, T_PUBLIC, T_PROTECTED, T_PRIVATE, T_STATIC, T_ABSTRACT, T_FINAL), true)) {
            --$previous;
        }
        $doc = $previous >= 0 && is_array($tokens[$previous]) && $tokens[$previous][0] === T_DOC_COMMENT
            ? $tokens[$previous][1] : '';
        if (!preg_match('/@return\s+\S+/', $doc)) {
            $errors[] = $relative . ':' . $name . ': missing @return';
        }
        $depth = 0;
        for ($j = $next + 1; $j < $length; ++$j) {
            $token = $tokens[$j];
            if ($token === '(') {
                ++$depth;
            } elseif ($token === ')' && --$depth === 0) {
                break;
            } elseif (is_array($token) && $token[0] === T_VARIABLE && $depth === 1
                && !preg_match('/@param\s+\S+\s+&?' . preg_quote($token[1], '/') . '\b/', $doc)) {
                $errors[] = $relative . ':' . $name . ': missing @param ' . $token[1];
            }
        }
    }
}
$en = require $root . '/language/en.php';
$fr = require $root . '/language/fr.php';
$enKeys = array_keys($en);
$frKeys = array_keys($fr);
sort($enKeys);
sort($frKeys);
if ($enKeys !== $frKeys || array_filter($en, 'strlen') !== $en || array_filter($fr, 'strlen') !== $fr) {
    $errors[] = 'Gift locale keys differ or translations are empty.';
}
foreach (array('public-') as $catalogue) {
    $extraEn = require $root . '/language/' . $catalogue . 'en.php';
    $extraFr = require $root . '/language/' . $catalogue . 'fr.php';
    $left = array_keys($extraEn);
    $right = array_keys($extraFr);
    sort($left);
    sort($right);
    if ($left !== $right || array_filter($extraEn, 'strlen') !== $extraEn || array_filter($extraFr, 'strlen') !== $extraFr) {
        $errors[] = 'Gift ' . $catalogue . ' locale keys differ or translations are empty.';
    }
}
if ($errors) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}
echo "Gift source audit passed: $checked files, $functions named functions, " . count($enKeys) . " locale keys.\n";

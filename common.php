<?php

function h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$classes = ['1' => "Masculine ending in d'u", '2' => 'Neuter ending in amu, aamu or emu', '3' => 'Regular — puli → puliki', '3.1' => "Regular singular, irregular plural — chiit'i → chiit'lu", '3.2' => "Irregular plural — kood'u → kool'l'u", '3.3' => "Singular n't'i — mullu → mun't'i", '3.4' => "Irregular singular and plural — niiru → niil'l'u", '3.5' => 'Singular ti, plural tulu — cheyyi → cheitulu', '3.6' => 'Singular u to i — cheinu → cheini', '3.8' => 'Singular li — kaalu → kaali'];
function generate($mode, $word, $class)
{
    global $classes;
    if (! is_string($mode) || ! in_array($mode, ['noun', 'verb'], true)) {
        throw new InvalidArgumentException('Invalid mode.');
    }
    if (! is_string($word) || ! preg_match("/\\A[a-z][a-z'\\-]{0,79}\\z/", $word)) {
        throw new InvalidArgumentException('Enter one Roman-transliterated word (1–80 characters).');
    }
    if ($mode === 'noun' && (! is_string($class) || ! isset($classes[$class]))) {
        throw new InvalidArgumentException('Select a supported noun class.');
    }
    if ($mode === 'verb' && ! str_ends_with($word, "t'a")) {
        throw new InvalidArgumentException("Enter an infinitive ending in t'a.");
    }
    $p = proc_open(['/usr/bin/timeout', '5s', '/usr/bin/perl', __DIR__.'/engine/generate.pl', $mode, $word, $mode === 'noun' ? $class : ''], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', '/dev/null', 'a']], $pipes);
    if (! is_resource($p)) {
        throw new RuntimeException('Engine unavailable');
    }
    fclose($pipes[0]);
    $raw = stream_get_contents($pipes[1], 1048577);
    fclose($pipes[1]);
    $status = proc_close($p);
    if ($status !== 0 || strlen($raw) > 1048576) {
        throw new RuntimeException('Engine failed');
    }
    $result = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (empty($result['rows'])) {
        throw new RuntimeException('Empty result');
    }

    return ['mode' => $mode, 'word' => $word, 'transliteration' => 'original Roman', 'class' => $result['class'], 'rows' => $result['rows']];
}

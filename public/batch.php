<?php
require dirname(__DIR__).'/common.php';
require dirname(__DIR__).'/extensions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $raw = file_get_contents('php://input', false, null, 0, 16385);
        if (strlen($raw) > 16384) {
            throw new InvalidArgumentException('Request too large');
        }
        $json = str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json');
        if ($json) {
            $p = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
            $items = $p['items'] ?? null;
            $format = $p['format'] ?? 'json';
        } else {
            $format = $_POST['format'] ?? 'csv';
            $items = [];
            foreach (preg_split('/\R/', trim($_POST['words'] ?? '')) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $a = explode(',', trim($line));
                $items[] = ['mode' => trim($a[0] ?? ''), 'word' => trim($a[1] ?? ''), 'class' => trim($a[2] ?? '')];
            }
        }
        if (! is_array($items) || ! array_is_list($items) || count($items) < 1 || count($items) > 10 || ! in_array($format, ['json', 'csv', 'tsv'], true)) {
            throw new InvalidArgumentException('Provide 1–10 items and json, csv or tsv format');
        }
        $results = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                throw new InvalidArgumentException('Invalid item');
            }
            $results[] = extended_generate($item['mode'] ?? null, $item['word'] ?? null, $item['class'] ?? null);
        }
        if ($format === 'json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['results' => $results], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } else {
            header('Content-Type: '.($format === 'csv' ? 'text/csv' : 'text/tab-separated-values').'; charset=utf-8');
            header('Content-Disposition: attachment; filename="telmore.'.$format.'"');
            $f = fopen('php://output', 'w');
            $sep = $format === 'csv' ? ',' : "\t";
            fputcsv($f, ['mode', 'lemma', 'class', 'key', 'label', 'form', 'form_telugu_experimental', 'unimorph_partial_unvalidated'], $sep, '"', '');
            foreach ($results as $r) {
                foreach ($r['rows'] as $row) {
                    foreach ($row['forms'] as $i => $form) {
                        fputcsv($f, [$r['mode'], $r['word'], $r['class'], $row['key'], $row['label'], $form, $row['forms_telugu'][$i], $row['unimorph_provisional']], $sep, '"', '');
                    }
                }
            }
        }
    } catch (InvalidArgumentException|JsonException $e) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['error' => $e->getMessage()]);
    } catch (Throwable $e) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo '{"error":"Generation failed"}';
    }
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    exit;
}
?><!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><link rel="stylesheet" href="style.css"><title>TelMore batch</title><main class="wrap"><h1>Batch generation and research export</h1><p><a href="index.php">Generator</a> · <a href="api.html">API</a></p><p>Enter up to ten words, one per line: mode,word,class (class optional for verbs). Roman forms are authoritative; Telugu and UniMorph fields are experimental and unvalidated.</p><form method="post"><label for="words">Words</label><textarea id="words" name="words" rows="8" required maxlength="4000">noun,puli,3
verb,vinut'a</textarea><label for="format">Export format</label><select id="format" name="format"><option>csv</option><option>tsv</option><option>json</option></select><button>Generate and export</button></form><p><a href="examples.tsv">Download example dataset</a></p></main></html>

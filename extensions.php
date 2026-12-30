<?php

// Experimental Om subset. Longest token first; never silently drop unknown symbols.
function om_maps()
{
    return [
        ['aa' => 'ఆ', 'ii' => 'ఈ', 'uu' => 'ఊ', 'ee' => 'ఏ', 'oo' => 'ఓ', 'ai' => 'ఐ', 'au' => 'ఔ', 'a' => 'అ', 'i' => 'ఇ', 'u' => 'ఉ', 'e' => 'ఎ', 'o' => 'ఒ'],
        ['aa' => 'ా', 'ii' => 'ీ', 'uu' => 'ూ', 'ee' => 'ే', 'oo' => 'ో', 'ai' => 'ై', 'au' => 'ౌ', 'a' => '', 'i' => 'ి', 'u' => 'ు', 'e' => 'ె', 'o' => 'ొ'],
        ["t'h" => 'ఠ', "d'h" => 'ఢ', "t'" => 'ట', "d'" => 'డ', "n'" => 'ణ', "l'" => 'ళ', 'kh' => 'ఖ', 'gh' => 'ఘ', 'ch' => 'చ', 'jh' => 'ఝ', 'th' => 'థ', 'dh' => 'ధ', 'ph' => 'ఫ', 'bh' => 'భ', 'sh' => 'శ', "s'" => 'ష', 'k' => 'క', 'g' => 'గ', 'j' => 'జ', 't' => 'త', 'd' => 'ద', 'n' => 'న', 'p' => 'ప', 'b' => 'బ', 'm' => 'మ', 'y' => 'య', 'r' => 'ర', 'l' => 'ల', 'v' => 'వ', 's' => 'స', 'h' => 'హ']];
}
function om_token($s, $i, $map)
{
    foreach ($map as $k => $v) {
        if (substr($s, $i, strlen($k)) === $k) {
            return $k;
        }
    }

    return null;
}
function to_telugu($s)
{
    [$v,$m,$c] = om_maps();
    $out = '';
    for ($i = 0; $i < strlen($s);) {
        $k = om_token($s, $i, $c);
        if ($k !== null) {
            $i += strlen($k);
            $out .= $c[$k];
            $a = om_token($s, $i, $v);
            if ($a !== null) {
                $out .= $m[$a];
                $i += strlen($a);
            } else {
                $out .= '్';
            }

            continue;
        }
        $a = om_token($s, $i, $v);
        if ($a !== null) {
            $out .= $v[$a];
            $i += strlen($a);

            continue;
        }
        if ($s[$i] === ' ' || $s[$i] === '-') {
            $out .= $s[$i++];

            continue;
        }

        return null;
    }

    return $out;
}
function from_telugu($s)
{
    [$v,$m,$c] = om_maps();
    $v = array_flip($v);
    $m = array_flip($m);
    $c = array_flip($c);
    $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
    $out = '';
    for ($i = 0; $i < count($chars); $i++) {
        $x = $chars[$i];
        if (isset($c[$x])) {
            $out .= $c[$x];
            $next = $chars[$i + 1] ?? '';
            if ($next === '్') {
                $i++;
            } elseif ($next !== '' && isset($m[$next])) {
                $out .= $m[$next];
                $i++;
            } else {
                $out .= 'a';
            }
        } elseif (isset($v[$x])) {
            $out .= $v[$x];
        } else {
            throw new InvalidArgumentException('Unsupported Telugu character; use original Roman spelling.');
        }
    }

    return $out;
}
function enrich($r)
{
    $r['word_telugu'] = to_telugu($r['word']);
    $r['annotation_status'] = 'experimental_partial_unvalidated';
    foreach ($r['rows'] as &$row) {
        $row['forms_telugu'] = array_map('to_telugu', $row['forms']);
        $tags = [$r['mode'] === 'noun' ? 'N' : 'V'];
        $map = ['Nominative' => 'NOM', 'Genitive' => 'GEN', 'Dative' => 'DAT', 'Accusative' => 'ACC', 'Vocative' => 'VOC', 'Instrumental' => 'INS', 'Locative' => 'LOC', 'Singular' => 'SG', 'Plural' => 'PL', 'Masculine' => 'MASC', 'Feminine' => 'FEM', 'Neutral' => 'NEUT', '1st person' => '1', '2nd person' => '2', '3rd person' => '3', 'Present' => 'PRS', 'Past' => 'PST', 'Future' => 'FUT', 'Imperative' => 'IMP'];
        foreach (explode(',', $row['label']) as $label) {
            $label = trim($label);
            if (isset($map[$label])) {
                $tags[] = $map[$label];
            }
        }
        $row['unimorph_provisional'] = implode(';', $tags);
    }
    unset($row);

    return $r;
}
function extended_generate($mode, $word, $class)
{
    if (is_string($word) && preg_match('/[\x{0C00}-\x{0C7F}]/u', $word)) {
        $word = from_telugu($word);
    }

    return enrich(generate($mode, $word, $class));
}

<?php

$_localeCompare = function ($lt, $eq, $gt, $s1, $s2) {
    $result = strcmp($s1, $s2);
    return $result < 0 ? $lt : ($result > 0 ? $gt : $eq);
};

$replace = function ($s1, $s2, $s3) {
    $pos = strpos($s3, $s1);
    if ($pos !== false) {
        return substr_replace($s3, $s2, $pos, strlen($s1));
    }
    return $s3;
};

$replaceAll = function ($s1, $s2, $s3) {
    return str_replace($s1, $s2, $s3);
};

$split = function ($sep, $s) {
    if ($sep === '') {
        $bytes = \strlen($s);
        if ($bytes === 0) {
            return [];
        }
        static $ascii = null;
        if ($ascii === null) {
            $ascii = '';
            for ($k = 0; $k < 128; $k++) {
                $ascii .= \chr($k);
            }
        }
        if (\strspn($s, $ascii) === $bytes) {
            return \str_split($s);
        }
        if (
            \mb_check_encoding($s, 'UTF-8') &&
            \strcspn($s, "\xF0\xF1\xF2\xF3\xF4\xF5\xF6\xF7") === $bytes
        ) {
            return \mb_str_split($s, 1, 'UTF-8');
        }
        $i = 0;
        $out = [];
        while ($i < $bytes) {
            $b0 = \ord($s[$i]);
            if ($b0 < 0x80) {
                $out[] = $s[$i];
                $i += 1;
            } elseif ($b0 < 0xe0) {
                $out[] = \substr($s, $i, 2);
                $i += 2;
            } elseif ($b0 < 0xf0) {
                $out[] = \substr($s, $i, 3);
                $i += 3;
            } else {
                $cp =
                    (($b0 & 0x07) << 18) |
                    ((\ord($s[$i + 1]) & 0x3f) << 12) |
                    ((\ord($s[$i + 2]) & 0x3f) << 6) |
                    (\ord($s[$i + 3]) & 0x3f);
                $cp -= 0x10000;
                $hi = 0xd800 + ($cp >> 10);
                $lo = 0xdc00 + ($cp & 0x3ff);
                $out[] =
                    \chr(0xe0 | ($hi >> 12)) .
                    \chr(0x80 | (($hi >> 6) & 0x3f)) .
                    \chr(0x80 | ($hi & 0x3f));
                $out[] =
                    \chr(0xe0 | ($lo >> 12)) .
                    \chr(0x80 | (($lo >> 6) & 0x3f)) .
                    \chr(0x80 | ($lo & 0x3f));
                $i += 4;
            }
        }
        return $out;
    }
    return explode($sep, $s);
};

$toLower = function ($s) {
    static $ascii = null;
    if ($ascii === null) {
        $ascii = '';
        for ($k = 0; $k < 128; $k++) {
            $ascii .= \chr($k);
        }
    }
    if (\strspn($s, $ascii) === \strlen($s)) {
        return \strtolower($s);
    }
    return \mb_strtolower($s, 'UTF-8');
};

$toUpper = function ($s) {
    static $ascii = null;
    if ($ascii === null) {
        $ascii = '';
        for ($k = 0; $k < 128; $k++) {
            $ascii .= \chr($k);
        }
    }
    if (\strspn($s, $ascii) === \strlen($s)) {
        return \strtoupper($s);
    }
    return \mb_strtoupper($s, 'UTF-8');
};

$trim = function ($s) {
    return trim($s);
};

$joinWith = function ($s, $xs) {
    return implode($s, $xs);
};

$exports['_localeCompare'] = $_localeCompare;
$exports['replace'] = $replace;
$exports['replaceAll'] = $replaceAll;
$exports['split'] = $split;
$exports['toLower'] = $toLower;
$exports['toUpper'] = $toUpper;
$exports['trim'] = $trim;
$exports['joinWith'] = $joinWith;
return $exports;

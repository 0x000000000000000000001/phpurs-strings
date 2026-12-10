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
        return str_split($s);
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

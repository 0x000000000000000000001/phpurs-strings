<?php

if (!\function_exists((__NAMESPACE__ !== '' ? __NAMESPACE__ . '\\' : '') . 'isAsciiPrefix')) {
    function isAsciiPrefix(string $s, int $len): bool
    {
        static $ascii = null;
        if ($ascii === null) {
            $ascii = '';
            for ($k = 0; $k < 128; $k++) {
                $ascii .= \chr($k);
            }
        }
        return \strspn($s, $ascii, 0, $len) === $len;
    }
}

$charAt = function ($i, $s) {
    $bytes = \strlen($s);
    if ($i < 0 || $i >= $bytes) {
        throw new \Exception('Data.String.Unsafe.charAt: Invalid index.');
    }
    if ($i === 0) {
        $b0 = \ord($s[0]);
        if ($b0 < 0x80) {
            return $s[0];
        }
        if ($b0 < 0xe0) {
            return \substr($s, 0, 2);
        }
        if ($b0 < 0xf0) {
            return \substr($s, 0, 3);
        }
        $cp =
            (($b0 & 0x07) << 18) |
            ((\ord($s[1]) & 0x3f) << 12) |
            ((\ord($s[2]) & 0x3f) << 6) |
            (\ord($s[3]) & 0x3f);
        $unit = 0xd800 + (($cp - 0x10000) >> 10);
        return \chr(0xe0 | ($unit >> 12)) .
            \chr(0x80 | (($unit >> 6) & 0x3f)) .
            \chr(0x80 | ($unit & 0x3f));
    }
    if (isAsciiPrefix($s, $i + 1)) {
        return $s[$i];
    }
    $pos = 0;
    $u = 0;
    while ($pos < $bytes) {
        $b0 = \ord($s[$pos]);
        if ($b0 < 0x80) {
            if ($u === $i) {
                return $s[$pos];
            }
            $pos += 1;
            $u += 1;
        } elseif ($b0 < 0xe0) {
            if ($u === $i) {
                return \substr($s, $pos, 2);
            }
            $pos += 2;
            $u += 1;
        } elseif ($b0 < 0xf0) {
            if ($u === $i) {
                return \substr($s, $pos, 3);
            }
            $pos += 3;
            $u += 1;
        } else {
            if ($u === $i || $u + 1 === $i) {
                $cp =
                    (($b0 & 0x07) << 18) |
                    ((\ord($s[$pos + 1]) & 0x3f) << 12) |
                    ((\ord($s[$pos + 2]) & 0x3f) << 6) |
                    (\ord($s[$pos + 3]) & 0x3f);
                $cp -= 0x10000;
                $unit = $u === $i ? 0xd800 + ($cp >> 10) : 0xdc00 + ($cp & 0x3ff);
                return \chr(0xe0 | ($unit >> 12)) .
                    \chr(0x80 | (($unit >> 6) & 0x3f)) .
                    \chr(0x80 | ($unit & 0x3f));
            }
            $pos += 4;
            $u += 2;
        }
    }
    throw new \Exception('Data.String.Unsafe.charAt: Invalid index.');
};

$char = function ($s) {
    $len = \strlen($s);
    if ($len === 1 && \ord($s[0]) < 0x80) {
        return $s[0];
    }
    if ($len === 2 && (\ord($s[0]) & 0xe0) === 0xc0) {
        return $s;
    }
    if ($len === 3 && (\ord($s[0]) & 0xf0) === 0xe0) {
        return $s;
    }
    throw new \Exception('Data.String.Unsafe.char: Expected string of length 1.');
};

$exports['charAt'] = $charAt;
$exports['char'] = $char;
return $exports;

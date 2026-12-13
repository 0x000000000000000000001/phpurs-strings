<?php

if (!\function_exists('Data_String_CodePoints_utf8_ord')) {
    function Data_String_CodePoints_utf8_ord($char)
    {
        if ($char === '') {
            return 0;
        }
        $c0 = \ord($char[0]);
        if ($c0 < 0x80) {
            return $c0;
        } elseif ($c0 < 0xe0) {
            return (($c0 & 0x1f) << 6) | (\ord($char[1]) & 0x3f);
        } elseif ($c0 < 0xf0) {
            return (($c0 & 0x0f) << 12) | ((\ord($char[1]) & 0x3f) << 6) | (\ord($char[2]) & 0x3f);
        } else {
            return (($c0 & 0x07) << 18) |
                ((\ord($char[1]) & 0x3f) << 12) |
                ((\ord($char[2]) & 0x3f) << 6) |
                (\ord($char[3]) & 0x3f);
        }
    }
}

if (!\function_exists('Data_String_CodePoints_utf8_chr')) {
    function Data_String_CodePoints_utf8_chr($code)
    {
        if ($code < 0x80) {
            return \chr($code);
        } elseif ($code < 0x800) {
            return \chr(0xc0 | ($code >> 6)) . \chr(0x80 | ($code & 0x3f));
        } elseif ($code < 0x10000) {
            return \chr(0xe0 | ($code >> 12)) .
                \chr(0x80 | (($code >> 6) & 0x3f)) .
                \chr(0x80 | ($code & 0x3f));
        } else {
            return \chr(0xf0 | ($code >> 18)) .
                \chr(0x80 | (($code >> 12) & 0x3f)) .
                \chr(0x80 | (($code >> 6) & 0x3f)) .
                \chr(0x80 | ($code & 0x3f));
        }
    }
}

if (!\function_exists('Data_String_CodePoints_next_char_len')) {
    function Data_String_CodePoints_next_char_len($str, $offset)
    {
        if ($offset >= \strlen($str)) {
            return 0;
        }
        $c0 = \ord($str[$offset]);
        if ($c0 < 0x80) {
            return 1;
        }
        if ($c0 < 0xe0) {
            return 2;
        }
        if ($c0 < 0xf0) {
            return 3;
        }
        return 4;
    }
}

$exports['_unsafeCodePointAt0'] = function ($fallback) {
    return static function ($str) {
        return Data_String_CodePoints_utf8_ord($str);
    };
};

$exports['_codePointAt'] = function ($fallback, $just, $nothing, $unsafeCodePointAt0) {
    $stdJust =
        isset($GLOBALS['Data_Maybe_Just']) &&
        $just === $GLOBALS['Data_Maybe_Just'] &&
        \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    $run = static function ($index, $str) use ($just, $nothing, $stdJust) {
        if ($index < 0) {
            return $nothing;
        }
        $len = \strlen($str);
        if ($index >= $len) {
            return $nothing;
        }
        if (\strpos($str, "\xed") === false) {
            $ch = \mb_substr($str, $index, 1, 'UTF-8');
            if ($ch === '') {
                return $nothing;
            }
            $cp = Data_String_CodePoints_utf8_ord($ch);
            return $stdJust ? new \Data\Maybe\Data_Maybe_Just($cp) : $just($cp);
        }
        $offset = 0;
        $cpIndex = 0;
        while ($offset < $len && $cpIndex < $index) {
            $offset += Data_String_CodePoints_next_char_len($str, $offset);
            $cpIndex++;
        }
        if ($offset >= $len) {
            return $nothing;
        }
        $charLen = Data_String_CodePoints_next_char_len($str, $offset);
        $cp = Data_String_CodePoints_utf8_ord(\substr($str, $offset, $charLen));
        return $stdJust ? new \Data\Maybe\Data_Maybe_Just($cp) : $just($cp);
    };
    return static function ($index, $str = null) use ($run) {
        if (\func_num_args() < 2) {
            return static function ($str) use ($index, $run) {
                return $run($index, $str);
            };
        }
        return $run($index, $str);
    };
};

$exports['_countPrefix'] = function ($fallback, $unsafeCodePointAt0) {
    $run = static function ($pred, $str) {
        $len = \strlen($str);
        $offset = 0;
        $cpIndex = 0;
        while ($offset < $len) {
            $c0 = \ord($str[$offset]);
            if ($c0 < 0x80) {
                $cp = $c0;
                $charLen = 1;
            } elseif ($c0 < 0xe0) {
                $cp = (($c0 & 0x1f) << 6) | (\ord($str[$offset + 1]) & 0x3f);
                $charLen = 2;
            } elseif ($c0 < 0xf0) {
                $cp =
                    (($c0 & 0x0f) << 12) |
                    ((\ord($str[$offset + 1]) & 0x3f) << 6) |
                    (\ord($str[$offset + 2]) & 0x3f);
                $charLen = 3;
            } else {
                $cp =
                    (($c0 & 0x07) << 18) |
                    ((\ord($str[$offset + 1]) & 0x3f) << 12) |
                    ((\ord($str[$offset + 2]) & 0x3f) << 6) |
                    (\ord($str[$offset + 3]) & 0x3f);
                $charLen = 4;
            }
            if (!$pred($cp)) {
                return $cpIndex;
            }
            $offset += $charLen;
            $cpIndex++;
        }
        return $cpIndex;
    };
    return static function ($pred, $str = null) use ($run) {
        if (\func_num_args() < 2) {
            return static function ($str) use ($pred, $run) {
                return $run($pred, $str);
            };
        }
        return $run($pred, $str);
    };
};

$exports['_fromCodePointArray'] = function ($singleton) {
    return static function ($cps) {
        $result = '';
        foreach ($cps as $cp) {
            $result .= Data_String_CodePoints_utf8_chr($cp);
        }
        return $result;
    };
};

$exports['_singleton'] = function ($fallback) {
    return static function ($cp) {
        return Data_String_CodePoints_utf8_chr($cp);
    };
};

$exports['_take'] = function ($fallback) {
    $run = static function ($n, $str) {
        if ($n <= 0 || $str === '') {
            return '';
        }
        $len = \strlen($str);
        if ($n >= $len) {
            return $str;
        }
        if (\strpos($str, "\xed") === false) {
            return \mb_substr($str, 0, $n, 'UTF-8');
        }
        $offset = 0;
        $cpIndex = 0;
        while ($offset < $len && $cpIndex < $n) {
            $offset += Data_String_CodePoints_next_char_len($str, $offset);
            $cpIndex++;
        }
        return \substr($str, 0, $offset);
    };
    return static function ($n, $str = null) use ($run) {
        if (\func_num_args() < 2) {
            return static function ($str) use ($n, $run) {
                return $run($n, $str);
            };
        }
        return $run($n, $str);
    };
};

$exports['_toCodePointArray'] = function ($fallback, $unsafeCodePointAt0) {
    static $ascii = null;
    if ($ascii === null) {
        $ascii = '';
        for ($k = 0; $k < 128; $k++) {
            $ascii .= \chr($k);
        }
    }
    return static function ($str) use ($ascii) {
        $len = \strlen($str);
        if ($len === 0) {
            return [];
        }
        if (\strspn($str, $ascii) === $len) {
            return \array_values(\unpack('C*', $str));
        }
        if (\strpos($str, "\xed") === false && \mb_check_encoding($str, 'UTF-8')) {
            return \array_values(\unpack('N*', \mb_convert_encoding($str, 'UTF-32BE', 'UTF-8')));
        }
        $offset = 0;
        $arr = [];
        while ($offset < $len) {
            $c0 = \ord($str[$offset]);
            if ($c0 < 0x80) {
                $arr[] = $c0;
                $offset += 1;
            } elseif ($c0 < 0xe0) {
                $arr[] = (($c0 & 0x1f) << 6) | (\ord($str[$offset + 1]) & 0x3f);
                $offset += 2;
            } elseif ($c0 < 0xf0) {
                $arr[] =
                    (($c0 & 0x0f) << 12) |
                    ((\ord($str[$offset + 1]) & 0x3f) << 6) |
                    (\ord($str[$offset + 2]) & 0x3f);
                $offset += 3;
            } else {
                $arr[] =
                    (($c0 & 0x07) << 18) |
                    ((\ord($str[$offset + 1]) & 0x3f) << 12) |
                    ((\ord($str[$offset + 2]) & 0x3f) << 6) |
                    (\ord($str[$offset + 3]) & 0x3f);
                $offset += 4;
            }
        }
        return $arr;
    };
};

return $exports;

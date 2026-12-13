<?php

if (!\function_exists(__NAMESPACE__ . '\\phpurs_cu_unit_to_wtf8')) {
    function phpurs_cu_is_ascii_prefix(string $s, int $len): bool
    {
        static $ascii = null;
        static $lastS = '';
        static $lastAsciiLen = 0;
        static $lastAllAscii = false;
        if ($s === $lastS) {
            if ($lastAllAscii && ($GLOBALS['__phpurs_ascii_s'] ?? null) !== $s) {
                $GLOBALS['__phpurs_ascii_s'] = $s;
            }
            return $lastAsciiLen >= $len;
        }
        if ($ascii === null) {
            $ascii = '';
            for ($k = 0; $k < 128; $k++) {
                $ascii .= \chr($k);
            }
        }
        $bytes = \strlen($s);
        if ($bytes <= 65536) {
            $p = \strspn($s, $ascii);
            $lastS = $s;
            $lastAsciiLen = $p;
            $lastAllAscii = $p === $bytes;
            if ($lastAllAscii) {
                $GLOBALS['__phpurs_ascii_s'] = $s;
            }
            return $p >= $len;
        }
        return \strspn($s, $ascii, 0, $len) === $len;
    }

    function phpurs_cu_unit_to_wtf8(int $u): string
    {
        if ($u < 0x80) {
            return \chr($u);
        }
        if ($u < 0x800) {
            return \chr(0xc0 | ($u >> 6)) . \chr(0x80 | ($u & 0x3f));
        }
        return \chr(0xe0 | ($u >> 12)) . \chr(0x80 | (($u >> 6) & 0x3f)) . \chr(0x80 | ($u & 0x3f));
    }

    function phpurs_cu_length(string $s): int
    {
        static $lastS = '';
        static $lastLen = 0;
        if ($s === $lastS) {
            return $lastLen;
        }
        $len = \strlen($s);
        if ($len === 0) {
            return 0;
        }
        if ($len <= 65536 && phpurs_cu_is_ascii_prefix($s, $len)) {
            $lastS = $s;
            $lastLen = $len;
            return $len;
        }
        $cc = \count_chars($s, 1);
        $adj = 0;
        foreach ($cc as $b => $n) {
            if ($b >= 0x80) {
                if ($b < 0xc0) {
                    $adj -= $n;
                } elseif ($b >= 0xf0) {
                    $adj += $n;
                }
            }
        }
        $res = $len + $adj;
        if ($len <= 65536) {
            $lastS = $s;
            $lastLen = $res;
        }
        return $res;
    }

    function phpurs_cu_to_char_array(string $s): array
    {
        $bytes = \strlen($s);
        if ($bytes === 0) {
            return [];
        }
        if (phpurs_cu_is_ascii_prefix($s, $bytes)) {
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
                $out[] = phpurs_cu_unit_to_wtf8(0xd800 + ($cp >> 10));
                $out[] = phpurs_cu_unit_to_wtf8(0xdc00 + ($cp & 0x3ff));
                $i += 4;
            }
        }
        return $out;
    }

    function phpurs_cu_from_char_array(array $a): string
    {
        $joined = \implode('', $a);
        if (\strpos($joined, "\xed") === false) {
            return $joined;
        }
        $bytes = \strlen($joined);
        $i = 0;
        $out = '';
        while ($i < $bytes) {
            $b0 = \ord($joined[$i]);
            if ($b0 === 0xed && $i + 5 < $bytes) {
                $b1 = \ord($joined[$i + 1]);
                $b2 = \ord($joined[$i + 2]);
                if (
                    $b1 >= 0xa0 &&
                    $b1 <= 0xaf &&
                    ($b2 & 0xc0) === 0x80 &&
                    \ord($joined[$i + 3]) === 0xed
                ) {
                    $b4 = \ord($joined[$i + 4]);
                    $b5 = \ord($joined[$i + 5]);
                    if ($b4 >= 0xb0 && $b4 <= 0xbf && ($b5 & 0xc0) === 0x80) {
                        $hi = (($b0 & 0x0f) << 12) | (($b1 & 0x3f) << 6) | ($b2 & 0x3f);
                        $lo = ((0xed & 0x0f) << 12) | (($b4 & 0x3f) << 6) | ($b5 & 0x3f);
                        $cp = 0x10000 + (($hi - 0xd800) << 10) + ($lo - 0xdc00);
                        $out .=
                            \chr(0xf0 | ($cp >> 18)) .
                            \chr(0x80 | (($cp >> 12) & 0x3f)) .
                            \chr(0x80 | (($cp >> 6) & 0x3f)) .
                            \chr(0x80 | ($cp & 0x3f));
                        $i += 6;
                        continue;
                    }
                }
            }
            if ($b0 < 0x80) {
                $out .= $joined[$i];
                $i += 1;
            } elseif ($b0 < 0xe0) {
                $out .= \substr($joined, $i, 2);
                $i += 2;
            } elseif ($b0 < 0xf0) {
                $out .= \substr($joined, $i, 3);
                $i += 3;
            } else {
                $out .= \substr($joined, $i, 4);
                $i += 4;
            }
        }
        return $out;
    }

    function phpurs_cu_slice(string $s, int $start, int $end): string
    {
        if ($end <= $start || $s === '') {
            return '';
        }
        $bytes = \strlen($s);
        $check = $end < $bytes ? $end : $bytes;
        if (phpurs_cu_is_ascii_prefix($s, $check)) {
            return \substr($s, $start, $end - $start);
        }
        $i = 0;
        $u = 0;
        $out = '';
        while ($i < $bytes && $u < $end) {
            $b0 = \ord($s[$i]);
            if ($b0 < 0x80) {
                if ($u >= $start) {
                    $out .= $s[$i];
                }
                $i += 1;
                $u += 1;
            } elseif ($b0 < 0xe0) {
                if ($u >= $start) {
                    $out .= \substr($s, $i, 2);
                }
                $i += 2;
                $u += 1;
            } elseif ($b0 < 0xf0) {
                if ($u >= $start) {
                    $out .= \substr($s, $i, 3);
                }
                $i += 3;
                $u += 1;
            } else {
                if ($u >= $start && $u + 2 <= $end) {
                    $out .= \substr($s, $i, 4);
                } elseif ($u + 1 >= $start && $u < $end) {
                    $cp =
                        (($b0 & 0x07) << 18) |
                        ((\ord($s[$i + 1]) & 0x3f) << 12) |
                        ((\ord($s[$i + 2]) & 0x3f) << 6) |
                        (\ord($s[$i + 3]) & 0x3f);
                    $cp -= 0x10000;
                    if ($u >= $start && $u < $end) {
                        $out .= phpurs_cu_unit_to_wtf8(0xd800 + ($cp >> 10));
                    }
                    if ($u + 1 >= $start && $u + 1 < $end) {
                        $out .= phpurs_cu_unit_to_wtf8(0xdc00 + ($cp & 0x3ff));
                    }
                }
                $i += 4;
                $u += 2;
            }
        }
        return $out;
    }

    function phpurs_cu_char_at(string $s, int $index): ?string
    {
        $bytes = \strlen($s);
        if ($index < 0 || $index >= $bytes) {
            return null;
        }
        if ($index === 0) {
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
            return phpurs_cu_unit_to_wtf8(0xd800 + (($cp - 0x10000) >> 10));
        }
        if (phpurs_cu_is_ascii_prefix($s, $index + 1)) {
            return $s[$index];
        }
        $i = 0;
        $u = 0;
        while ($i < $bytes) {
            $b0 = \ord($s[$i]);
            if ($b0 < 0x80) {
                if ($u === $index) {
                    return $s[$i];
                }
                $i += 1;
                $u += 1;
            } elseif ($b0 < 0xe0) {
                if ($u === $index) {
                    return \substr($s, $i, 2);
                }
                $i += 2;
                $u += 1;
            } elseif ($b0 < 0xf0) {
                if ($u === $index) {
                    return \substr($s, $i, 3);
                }
                $i += 3;
                $u += 1;
            } else {
                if ($u === $index || $u + 1 === $index) {
                    $cp =
                        (($b0 & 0x07) << 18) |
                        ((\ord($s[$i + 1]) & 0x3f) << 12) |
                        ((\ord($s[$i + 2]) & 0x3f) << 6) |
                        (\ord($s[$i + 3]) & 0x3f);
                    $cp -= 0x10000;
                    return $u === $index
                        ? phpurs_cu_unit_to_wtf8(0xd800 + ($cp >> 10))
                        : phpurs_cu_unit_to_wtf8(0xdc00 + ($cp & 0x3ff));
                }
                $i += 4;
                $u += 2;
            }
        }
        return null;
    }

    function phpurs_cu_drop(string $s, int $n): string
    {
        if ($n <= 0) {
            return $s;
        }
        $bytes = \strlen($s);
        if ($n >= $bytes) {
            return '';
        }
        if ($n === 1) {
            $b0 = \ord($s[0]);
            if ($b0 < 0x80) {
                return \substr($s, 1);
            }
            if ($b0 < 0xe0) {
                return \substr($s, 2);
            }
            if ($b0 < 0xf0) {
                return \substr($s, 3);
            }
            $cp =
                (($b0 & 0x07) << 18) |
                ((\ord($s[1]) & 0x3f) << 12) |
                ((\ord($s[2]) & 0x3f) << 6) |
                (\ord($s[3]) & 0x3f);
            return phpurs_cu_unit_to_wtf8(0xdc00 + (($cp - 0x10000) & 0x3ff)) . \substr($s, 4);
        }
        if (phpurs_cu_is_ascii_prefix($s, $n)) {
            return \substr($s, $n);
        }
        $i = 0;
        $u = 0;
        while ($i < $bytes && $u < $n) {
            $b0 = \ord($s[$i]);
            if ($b0 < 0x80) {
                $i += 1;
                $u += 1;
            } elseif ($b0 < 0xe0) {
                $i += 2;
                $u += 1;
            } elseif ($b0 < 0xf0) {
                $i += 3;
                $u += 1;
            } else {
                if ($u + 1 === $n) {
                    $cp =
                        (($b0 & 0x07) << 18) |
                        ((\ord($s[$i + 1]) & 0x3f) << 12) |
                        ((\ord($s[$i + 2]) & 0x3f) << 6) |
                        (\ord($s[$i + 3]) & 0x3f);
                    return phpurs_cu_unit_to_wtf8(0xdc00 + (($cp - 0x10000) & 0x3ff)) .
                        \substr($s, $i + 4);
                }
                $i += 4;
                $u += 2;
            }
        }
        return $i >= $bytes ? '' : \substr($s, $i);
    }

    function phpurs_cu_index_of(string $x, string $s): int
    {
        if ($x === '') {
            return 0;
        }
        $pos = \strpos($s, $x);
        if ($pos === false) {
            return -1;
        }
        if ($pos === 0 || phpurs_cu_is_ascii_prefix($s, $pos)) {
            return $pos;
        }
        return phpurs_cu_length(\substr($s, 0, $pos));
    }

    function phpurs_cu_index_of_at(string $x, int $startAt, string $s): int
    {
        $bytes = \strlen($s);
        if (phpurs_cu_is_ascii_prefix($s, $bytes)) {
            if ($startAt < 0 || $startAt > $bytes) {
                return -1;
            }
            if ($x === '') {
                return $startAt;
            }
            $i = \strpos($s, $x, $startAt);
            return $i === false ? -1 : $i;
        }
        $len = phpurs_cu_length($s);
        if ($startAt < 0 || $startAt > $len) {
            return -1;
        }
        if ($x === '') {
            return $startAt;
        }
        $tail = phpurs_cu_slice($s, $startAt, $len);
        $pos = \strpos($tail, $x);
        if ($pos === false) {
            return -1;
        }
        return $startAt +
            ($pos === 0 || phpurs_cu_is_ascii_prefix($tail, $pos)
                ? $pos
                : phpurs_cu_length(\substr($tail, 0, $pos)));
    }

    function phpurs_cu_last_index_of(string $x, string $s): int
    {
        $bytes = \strlen($s);
        if (phpurs_cu_is_ascii_prefix($s, $bytes)) {
            if ($x === '') {
                return $bytes;
            }
            $i = \strrpos($s, $x);
            return $i === false ? -1 : $i;
        }
        if ($x === '') {
            return phpurs_cu_length($s);
        }
        $pos = \strrpos($s, $x);
        if ($pos === false) {
            return -1;
        }
        return $pos === 0 || phpurs_cu_is_ascii_prefix($s, $pos)
            ? $pos
            : phpurs_cu_length(\substr($s, 0, $pos));
    }

    function phpurs_cu_last_index_of_at(string $x, int $startAt, string $s): int
    {
        if ($startAt < 0) {
            $startAt = 0;
        }
        $bytes = \strlen($s);
        if (phpurs_cu_is_ascii_prefix($s, $bytes)) {
            if ($x === '') {
                return $startAt < $bytes ? $startAt : $bytes;
            }
            if ($startAt > $bytes) {
                $startAt = $bytes;
            }
            $sub = \substr($s, 0, $startAt + \strlen($x));
            $pos = \strrpos($sub, $x);
            return $pos !== false && $pos <= $startAt ? $pos : -1;
        }
        $len = phpurs_cu_length($s);
        if ($startAt > $len) {
            $startAt = $len;
        }
        if ($x === '') {
            return $startAt;
        }
        $xLen = phpurs_cu_length($x);
        $sub = phpurs_cu_slice($s, 0, $startAt + $xLen < $len ? $startAt + $xLen : $len);
        $pos = \strrpos($sub, $x);
        if ($pos === false) {
            return -1;
        }
        $u =
            $pos === 0 || phpurs_cu_is_ascii_prefix($sub, $pos)
                ? $pos
                : phpurs_cu_length(\substr($sub, 0, $pos));
        return $u <= $startAt ? $u : -1;
    }

    function phpurs_cu_count_prefix(callable $p, string $s): int
    {
        $bytes = \strlen($s);
        if ($bytes === 0) {
            return 0;
        }
        $i = 0;
        $u = 0;
        while ($i < $bytes) {
            $ch = $s[$i];
            $b0 = \ord($ch);
            if ($b0 < 0x80) {
                if (!$p($ch)) {
                    return $u;
                }
                $i += 1;
                $u += 1;
            } elseif ($b0 < 0xe0) {
                if (!$p(\substr($s, $i, 2))) {
                    return $u;
                }
                $i += 2;
                $u += 1;
            } elseif ($b0 < 0xf0) {
                if (!$p(\substr($s, $i, 3))) {
                    return $u;
                }
                $i += 3;
                $u += 1;
            } else {
                $cp =
                    (($b0 & 0x07) << 18) |
                    ((\ord($s[$i + 1]) & 0x3f) << 12) |
                    ((\ord($s[$i + 2]) & 0x3f) << 6) |
                    (\ord($s[$i + 3]) & 0x3f);
                $cp -= 0x10000;
                if (!$p(phpurs_cu_unit_to_wtf8(0xd800 + ($cp >> 10)))) {
                    return $u;
                }
                $u += 1;
                if (!$p(phpurs_cu_unit_to_wtf8(0xdc00 + ($cp & 0x3ff)))) {
                    return $u;
                }
                $u += 1;
                $i += 4;
            }
        }
        return $u;
    }
}

$fromCharArray = function ($a) {
    return phpurs_cu_from_char_array($a);
};

$toCharArray = function ($s) {
    return phpurs_cu_to_char_array($s);
};

$singleton = function ($c) {
    return $c;
};

$exports['_charAt'] = function ($just, $nothing) {
    $stdJust =
        isset($GLOBALS['Data_Maybe_Just']) &&
        $just === $GLOBALS['Data_Maybe_Just'] &&
        \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    if ($stdJust) {
        return static function ($i, $s = null) use ($nothing) {
            if (\func_num_args() < 2) {
                return static function ($s) use ($i, $nothing) {
                    $ch = phpurs_cu_char_at($s, $i);
                    return $ch === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($ch);
                };
            }
            $ch = phpurs_cu_char_at($s, $i);
            return $ch === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($ch);
        };
    }
    return static function ($i, $s = null) use ($just, $nothing) {
        if (\func_num_args() < 2) {
            return static function ($s) use ($i, $just, $nothing) {
                $ch = phpurs_cu_char_at($s, $i);
                return $ch === null ? $nothing : $just($ch);
            };
        }
        $ch = phpurs_cu_char_at($s, $i);
        return $ch === null ? $nothing : $just($ch);
    };
};

$exports['_toChar'] = function ($just, $nothing) {
    $stdJust =
        isset($GLOBALS['Data_Maybe_Just']) &&
        $just === $GLOBALS['Data_Maybe_Just'] &&
        \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    if ($stdJust) {
        return static function ($s) use ($nothing) {
            return phpurs_cu_length($s) === 1 ? new \Data\Maybe\Data_Maybe_Just($s) : $nothing;
        };
    }
    return static function ($s) use ($just, $nothing) {
        return phpurs_cu_length($s) === 1 ? $just($s) : $nothing;
    };
};

$length = function ($s) {
    return phpurs_cu_length($s);
};

$countPrefix = function ($p, $s) {
    return phpurs_cu_count_prefix($p, $s);
};

$exports['_indexOf'] = function ($just, $nothing) {
    $stdJust =
        isset($GLOBALS['Data_Maybe_Just']) &&
        $just === $GLOBALS['Data_Maybe_Just'] &&
        \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    if ($stdJust) {
        return static function ($x, $s = null) use ($nothing) {
            if (\func_num_args() < 2) {
                return static function ($s) use ($x, $nothing) {
                    $r = phpurs_cu_index_of($x, $s);
                    return $r < 0 ? $nothing : new \Data\Maybe\Data_Maybe_Just($r);
                };
            }
            $r = phpurs_cu_index_of($x, $s);
            return $r < 0 ? $nothing : new \Data\Maybe\Data_Maybe_Just($r);
        };
    }
    return static function ($x, $s = null) use ($just, $nothing) {
        if (\func_num_args() < 2) {
            return static function ($s) use ($x, $just, $nothing) {
                $r = phpurs_cu_index_of($x, $s);
                return $r < 0 ? $nothing : $just($r);
            };
        }
        $r = phpurs_cu_index_of($x, $s);
        return $r < 0 ? $nothing : $just($r);
    };
};

$exports['_indexOfStartingAt'] = function ($just, $nothing) {
    $stdJust =
        isset($GLOBALS['Data_Maybe_Just']) &&
        $just === $GLOBALS['Data_Maybe_Just'] &&
        \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    $wrap = static function ($x, $startAt, $s) use ($just, $nothing, $stdJust) {
        $r = phpurs_cu_index_of_at($x, $startAt, $s);
        return $r < 0 ? $nothing : ($stdJust ? new \Data\Maybe\Data_Maybe_Just($r) : $just($r));
    };
    return static function ($x, $startAt = null, $s = null) use ($wrap) {
        $n = \func_num_args();
        if ($n >= 3) {
            return $wrap($x, $startAt, $s);
        }
        if ($n === 2) {
            return static function ($s) use ($x, $startAt, $wrap) {
                return $wrap($x, $startAt, $s);
            };
        }
        return static function ($startAt, $s = null) use ($x, $wrap) {
            if (\func_num_args() < 2) {
                return static function ($s) use ($x, $startAt, $wrap) {
                    return $wrap($x, $startAt, $s);
                };
            }
            return $wrap($x, $startAt, $s);
        };
    };
};

$exports['_lastIndexOf'] = function ($just, $nothing) {
    $stdJust =
        isset($GLOBALS['Data_Maybe_Just']) &&
        $just === $GLOBALS['Data_Maybe_Just'] &&
        \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    if ($stdJust) {
        return static function ($x, $s = null) use ($nothing) {
            if (\func_num_args() < 2) {
                return static function ($s) use ($x, $nothing) {
                    $r = phpurs_cu_last_index_of($x, $s);
                    return $r < 0 ? $nothing : new \Data\Maybe\Data_Maybe_Just($r);
                };
            }
            $r = phpurs_cu_last_index_of($x, $s);
            return $r < 0 ? $nothing : new \Data\Maybe\Data_Maybe_Just($r);
        };
    }
    return static function ($x, $s = null) use ($just, $nothing) {
        if (\func_num_args() < 2) {
            return static function ($s) use ($x, $just, $nothing) {
                $r = phpurs_cu_last_index_of($x, $s);
                return $r < 0 ? $nothing : $just($r);
            };
        }
        $r = phpurs_cu_last_index_of($x, $s);
        return $r < 0 ? $nothing : $just($r);
    };
};

$exports['_lastIndexOfStartingAt'] = function ($just, $nothing) {
    $stdJust =
        isset($GLOBALS['Data_Maybe_Just']) &&
        $just === $GLOBALS['Data_Maybe_Just'] &&
        \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    $wrap = static function ($x, $startAt, $s) use ($just, $nothing, $stdJust) {
        $r = phpurs_cu_last_index_of_at($x, $startAt, $s);
        return $r < 0 ? $nothing : ($stdJust ? new \Data\Maybe\Data_Maybe_Just($r) : $just($r));
    };
    return static function ($x, $startAt = null, $s = null) use ($wrap) {
        $n = \func_num_args();
        if ($n >= 3) {
            return $wrap($x, $startAt, $s);
        }
        if ($n === 2) {
            return static function ($s) use ($x, $startAt, $wrap) {
                return $wrap($x, $startAt, $s);
            };
        }
        return static function ($startAt, $s = null) use ($x, $wrap) {
            if (\func_num_args() < 2) {
                return static function ($s) use ($x, $startAt, $wrap) {
                    return $wrap($x, $startAt, $s);
                };
            }
            return $wrap($x, $startAt, $s);
        };
    };
};

$take = function ($n, $s) {
    if ($n <= 0 || $s === '') {
        return '';
    }
    if ($n >= \strlen($s)) {
        return $s;
    }
    if (phpurs_cu_is_ascii_prefix($s, $n)) {
        return \substr($s, 0, $n);
    }
    return phpurs_cu_slice($s, 0, $n);
};

$drop = function ($n, $s) {
    return phpurs_cu_drop($s, $n);
};

$slice = function ($b, $e, $s) {
    $bytes = \strlen($s);
    if ($b >= 0 && $e >= 0) {
        if ($e <= $b || $bytes === 0) {
            return '';
        }
        $check = $e < $bytes ? $e : $bytes;
        if (phpurs_cu_is_ascii_prefix($s, $check)) {
            return \substr($s, $b, $e - $b);
        }
        return phpurs_cu_slice($s, $b, $e);
    }
    if (phpurs_cu_is_ascii_prefix($s, $bytes)) {
        $b = $b < 0 ? \max($bytes + $b, 0) : \min($b, $bytes);
        $e = $e < 0 ? \max($bytes + $e, 0) : \min($e, $bytes);
        return $e <= $b ? '' : \substr($s, $b, $e - $b);
    }
    $len = phpurs_cu_length($s);
    $b = $b < 0 ? \max($len + $b, 0) : \min($b, $len);
    $e = $e < 0 ? \max($len + $e, 0) : \min($e, $len);
    return $e <= $b ? '' : phpurs_cu_slice($s, $b, $e);
};

$splitAt = function ($i, $s) {
    if ($i <= 0) {
        return (object) ['before' => '', 'after' => $s];
    }
    $bytes = \strlen($s);
    if ($i >= $bytes) {
        return (object) ['before' => $s, 'after' => ''];
    }
    if (phpurs_cu_is_ascii_prefix($s, $i)) {
        return (object) [
            'before' => \substr($s, 0, $i),
            'after' => \substr($s, $i),
        ];
    }
    $len = phpurs_cu_length($s);
    if ($i >= $len) {
        return (object) ['before' => $s, 'after' => ''];
    }
    return (object) [
        'before' => phpurs_cu_slice($s, 0, $i),
        'after' => phpurs_cu_drop($s, $i),
    ];
};

$exports['fromCharArray'] = $fromCharArray;
$exports['toCharArray'] = $toCharArray;
$exports['singleton'] = $singleton;
$exports['length'] = $length;
$exports['countPrefix'] = $countPrefix;
$exports['take'] = $take;
$exports['drop'] = $drop;
$exports['slice'] = $slice;
$exports['splitAt'] = $splitAt;
return $exports;

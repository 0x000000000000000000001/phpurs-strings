<?php

$showRegexImpl = function ($r) {
    return $r->pattern;
};

$exports['regexImpl'] = function ($left, $right) {
    $run = static function ($s1, $s2) use ($left, $right) {
        $pattern = '/' . $s1 . '/' . $s2;
        $php_flags = \str_replace(['g', 'y'], '', $s2);
        $pcre = "\x01" . $s1 . "\x01" . $php_flags;

        if (@\preg_match($pcre, '') === false) {
            return $left(\error_get_last()['message'] ?? 'Invalid regex');
        }
        return $right(
            (object) [
                'pattern' => $pattern,
                'pcre' => $pcre,
                'source' => $s1,
                'flags' => $s2,
                'isGlobal' => \strpos($s2, 'g') !== false,
            ],
        );
    };
    return static function ($s1, $s2 = null) use ($run) {
        if (\func_num_args() < 2) {
            return static function ($s2) use ($s1, $run) {
                return $run($s1, $s2);
            };
        }
        return $run($s1, $s2);
    };
};

$source = function ($r) {
    return $r->source;
};

$flagsImpl = function ($r) {
    return (object) [
        'multiline' => \strpos($r->flags, 'm') !== false,
        'ignoreCase' => \strpos($r->flags, 'i') !== false,
        'global' => \strpos($r->flags, 'g') !== false,
        'dotAll' => \strpos($r->flags, 's') !== false,
        'sticky' => \strpos($r->flags, 'y') !== false,
        'unicode' => \strpos($r->flags, 'u') !== false,
    ];
};

$test = function ($r, $s) {
    return \preg_match($r->pcre, $s) === 1;
};

$exports['_match'] = function ($just, $nothing) {
    $stdJust = isset($GLOBALS['Data_Maybe_Just']) && $just === $GLOBALS['Data_Maybe_Just']
        && \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    $run = static function ($r, $s) use ($just, $nothing, $stdJust) {
        if ($r->isGlobal) {
            if (\preg_match_all($r->pcre, $s, $matches, \PREG_UNMATCHED_AS_NULL)) {
                $res = [];
                if ($stdJust) {
                    foreach ($matches[0] as $m) {
                        $res[] = $m === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($m);
                    }
                    return new \Data\Maybe\Data_Maybe_Just($res);
                }
                foreach ($matches[0] as $m) {
                    $res[] = $m === null ? $nothing : $just($m);
                }
                return $just($res);
            }
        } else {
            if (\preg_match($r->pcre, $s, $matches, \PREG_UNMATCHED_AS_NULL)) {
                $res = [];
                if ($stdJust) {
                    foreach ($matches as $m) {
                        $res[] = $m === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($m);
                    }
                    return new \Data\Maybe\Data_Maybe_Just($res);
                }
                foreach ($matches as $m) {
                    $res[] = $m === null ? $nothing : $just($m);
                }
                return $just($res);
            }
        }
        return $nothing;
    };
    return static function ($r, $s = null) use ($run) {
        if (\func_num_args() < 2) {
            return static function ($s) use ($r, $run) {
                return $run($r, $s);
            };
        }
        return $run($r, $s);
    };
};

$replace = function ($r, $s1, $s2) {
    $limit = $r->isGlobal ? -1 : 1;
    return \preg_replace($r->pcre, $s1, $s2, $limit);
};

$exports['_replaceBy'] = function ($just, $nothing) {
    $stdJust = isset($GLOBALS['Data_Maybe_Just']) && $just === $GLOBALS['Data_Maybe_Just']
        && \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    $run = static function ($r, $f, $s) use ($just, $nothing, $stdJust) {
        $limit = $r->isGlobal ? -1 : 1;
        return \preg_replace_callback(
            $r->pcre,
            static function ($matches) use ($f, $just, $nothing, $stdJust) {
                $match = $matches[0];
                $n = \count($matches);
                $groups = [];
                if ($stdJust) {
                    for ($i = 1; $i < $n; $i++) {
                        $m = $matches[$i];
                        $groups[] = $m === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($m);
                    }
                } else {
                    for ($i = 1; $i < $n; $i++) {
                        $m = $matches[$i];
                        $groups[] = $m === null ? $nothing : $just($m);
                    }
                }
                return $f($match, $groups);
            },
            $s,
            $limit,
            $count,
            \PREG_UNMATCHED_AS_NULL,
        );
    };
    return static function ($r, $f = null, $s = null) use ($run) {
        $n = \func_num_args();
        if ($n >= 3) {
            return $run($r, $f, $s);
        }
        if ($n === 2) {
            return static function ($s) use ($r, $f, $run) {
                return $run($r, $f, $s);
            };
        }
        return static function ($f, $s = null) use ($r, $run) {
            if (\func_num_args() < 2) {
                return static function ($s) use ($r, $f, $run) {
                    return $run($r, $f, $s);
                };
            }
            return $run($r, $f, $s);
        };
    };
};

$exports['_search'] = function ($just, $nothing) {
    $stdJust = isset($GLOBALS['Data_Maybe_Just']) && $just === $GLOBALS['Data_Maybe_Just']
        && \class_exists(\Data\Maybe\Data_Maybe_Just::class, false);
    $run = static function ($r, $s) use ($just, $nothing, $stdJust) {
        if (\preg_match($r->pcre, $s, $matches, \PREG_OFFSET_CAPTURE)) {
            $pos = $matches[0][1];
            return $stdJust ? new \Data\Maybe\Data_Maybe_Just($pos) : $just($pos);
        }
        return $nothing;
    };
    return static function ($r, $s = null) use ($run) {
        if (\func_num_args() < 2) {
            return static function ($s) use ($r, $run) {
                return $run($r, $s);
            };
        }
        return $run($r, $s);
    };
};

$split = function ($r, $s) {
    if ($r->source === '') {
        return \preg_split($r->pcre, $s, -1, \PREG_SPLIT_NO_EMPTY);
    }
    return \preg_split($r->pcre, $s);
};

$exports['showRegexImpl'] = $showRegexImpl;
$exports['source'] = $source;
$exports['flagsImpl'] = $flagsImpl;
$exports['test'] = $test;
$exports['replace'] = $replace;
$exports['split'] = $split;

if (!\function_exists(__NAMESPACE__ . '\\phpurs_regex_match')) {
    function phpurs_regex_match(object $r, string $s)
    {
        $nothing = \Data\Maybe\Data_Maybe_Nothing::$instance;
        if ($r->isGlobal) {
            if (\preg_match_all($r->pcre, $s, $matches, \PREG_UNMATCHED_AS_NULL)) {
                $res = [];
                foreach ($matches[0] as $m) {
                    $res[] = $m === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($m);
                }
                return new \Data\Maybe\Data_Maybe_Just($res);
            }
        } else {
            if (\preg_match($r->pcre, $s, $matches, \PREG_UNMATCHED_AS_NULL)) {
                $res = [];
                foreach ($matches as $m) {
                    $res[] = $m === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($m);
                }
                return new \Data\Maybe\Data_Maybe_Just($res);
            }
        }
        return $nothing;
    }

    function phpurs_regex_replace_by(object $r, callable $f, string $s)
    {
        $limit = $r->isGlobal ? -1 : 1;
        $nothing = \Data\Maybe\Data_Maybe_Nothing::$instance;
        return \preg_replace_callback(
            $r->pcre,
            static function ($matches) use ($f, $nothing) {
                $match = $matches[0];
                $n = \count($matches);
                $groups = [];
                for ($i = 1; $i < $n; $i++) {
                    $m = $matches[$i];
                    $groups[] = $m === null ? $nothing : new \Data\Maybe\Data_Maybe_Just($m);
                }
                return $f($match, $groups);
            },
            $s,
            $limit,
            $count,
            \PREG_UNMATCHED_AS_NULL,
        );
    }

    function phpurs_regex_replace(object $r, string $rep, string $s)
    {
        $limit = $r->isGlobal ? -1 : 1;
        return \preg_replace($r->pcre, $rep, $s, $limit);
    }

    function phpurs_regex_search(object $r, string $s)
    {
        if (\preg_match($r->pcre, $s, $matches, \PREG_OFFSET_CAPTURE)) {
            return new \Data\Maybe\Data_Maybe_Just($matches[0][1]);
        }
        return \Data\Maybe\Data_Maybe_Nothing::$instance;
    }
}

return $exports;

<?php

namespace o;

class ORegex extends OVar {

    protected $type = 'regex';
    static public $ALLOWED_FLAGS = 'msix';

    private $pattern = '';
    private $flags = '';
    private $startIndex = ONE_INDEX;

    function __toString() {
        return $this->toObjectString();
    }

    public function jsonSerialize():mixed {
        return $this->toObjectString();
    }

    public function u_to_string() {
        return $this->toObjectString();
    }

    function toObjectString() {
        $summary = $this->getPattern();
        return self::getObjectString($this->bareClassName(), $summary);
    }


    public function u_on_print() {

        $this->ARGS('', func_get_args());

        return $this->toObjectString();
    }

    function __construct($pat, $flags='') {

        $this->pattern = $pat;
        $this->flags = $this->validateFlags($flags);
    }

    function getPattern() {

        $pat = $this->getRawPattern();

        // Always implicitly add u = unicode
        return '/' . $pat . '/u' . $this->flags;
    }

    function getRawPattern() {

        // Escape only a slash that is not already escaped. A pattern such as
        // <\/p> already protects the delimiter, and escaping it again would
        // turn the slash into the end of the regex.
        $pat = $this->pattern;
        $out = '';
        $len = strlen($pat);
        $slashes = 0;

        for ($i = 0; $i < $len; $i++) {
            $c = $pat[$i];
            if ($c === '\\') {
                $slashes++;
                $out .= $c;
                continue;
            }

            if ($c === '/' && $slashes % 2 === 0) {
                $out .= '\\/';
            }
            else {
                $out .= $c;
            }
            $slashes = 0;
        }

        return $out;
    }

    function setPattern($pat) {

        $this->pattern = $pat;
    }

    function u_flags($f) {

        $this->ARGS('s', func_get_args());
        $this->flags = $this->validateFlags($f);

        return $this;
    }

    function u_start_index($startIndex) {

        $this->ARGS('i', func_get_args());
        $this->startIndex = $startIndex;

        return $this;
    }

    function getStartIndex() {

        return $this->startIndex;
    }

    // True when the pattern has a capturing group, including named groups.
    // The empty alternative makes the probe match. PREG_PATTERN_ORDER keeps a
    // slot for each capture group. The newline ends an x-flag comment before
    // the wrapper closes.
    function hasCaptureGroups() {

        $probe = '/(?:' . $this->getRawPattern() . "\n" . ')|/u' . $this->flags;
        if (preg_match_all($probe, '', $groups, PREG_PATTERN_ORDER) === false) {
            return false;
        }

        return count($groups) > 1;
    }

    function addFlag($flag) {

        if (strpos($this->flags, $flag) === false) {
            $this->flags .= $flag;
        }
    }

    function validateFlags($flags) {

        $flags = trim($flags);
        if (!$flags) { return ''; }

        foreach (str_split($flags) as $f) {
            if (strpos(self::$ALLOWED_FLAGS, $f) === false) {
                $this->error("Invalid Regex flag: `$f`  Try: `m s i x`");
            }
        }

        return $flags;
    }
}

class u_Regex extends OClass {

    function newObject($className, $args) {

        if (!isset($args[1])) {
            $args[1] = '';
        }
        $this->ARGS('sS', $args);

        return new ORegex ($args[0], $args[1]);
    }
}


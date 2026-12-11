<?php

namespace o;

// TODO: should these be ONumber methods instead?

class u_Math extends OStdModule {

    protected $suggestMethod = [
        'abs'     => '$number.absolute()',
        'floor'   => '$number.floor()',
        'ceil'    => '$number.ceiling()',
        'ceiling' => '$number.ceiling()',
        'round'   => '$number.round()',
        'sign'    => '$number.sign()',
    ];

    // random_int is crypto secure
    function u_random($min=null, $max=null) {

        $this->ARGS('nn', func_get_args());

        if ($min === null || $max === null) {
            return random_int(0, PHP_INT_MAX - 1) / PHP_INT_MAX;
        } else {
            return random_int($min, $max);
        }
    }

    function u_range($start, $end, $step=1) {

        $this->ARGS('nnn', func_get_args());

        if ($step > abs($start - $end)) {
            $this->argumentError('Argument `$step` can not be greater than the total range.', 'range');
        }
        else if ($step <= 0) {
            $this->argumentError('Argument `$step` must be positive (greater than 0).', 'range');
        }

        return OList::create(range($start, $end, $step));
    }


    // LISTS
    //-----------------------------------------

    function u_max($nums) {

        $this->ARGS('l', func_get_args());

        $nums = $this->assertNumericList($nums, 'max');

        return count($nums) ? max($nums) : 0;
    }

    function u_min($nums) {

        $this->ARGS('l', func_get_args());

        $nums = $this->assertNumericList($nums, 'min');

        return count($nums) ? min($nums) : 0;
    }

    function u_product($nums) {

        $this->ARGS('l', func_get_args());

        $nums = $this->assertNumericList($nums, 'product');

        return array_product($nums);
    }

    function u_sum($nums) {

        $this->ARGS('l', func_get_args());

        $nums = $this->assertNumericList($nums, 'sum');

        return array_sum($nums);
    }

    function assertNumericList($nums, $meth) {

        $nums = unv($nums);

        $i = ONE_INDEX;
        foreach ($nums as $n) {
            $type = gettype($n);
            // Don't allow numeric strings.
            if ($type != 'integer' && $type != 'double') {
                $this->argumentError("Every list item must be a number.  Got: `$type` at index #$i", $meth);
            }
            $i += 1;
        }

        return $nums;
    }


    // Math / Trig


    function u_sin($n) {

        $this->ARGS('n', func_get_args());

        return sin($n);
    }

    function u_cos($n) {

        $this->ARGS('n', func_get_args());

        return cos($n);
    }

    function u_tan($n) {

        $this->ARGS('n', func_get_args());

        return tan($n);
    }

    function u_asin($n) {

        $this->ARGS('n', func_get_args());

        return asin($n);
    }

    function u_acos($n) {

        $this->ARGS('n', func_get_args());

        return acos($n);
    }

    function u_atan($n) {

        $this->ARGS('n', func_get_args());

        return atan($n);
    }

    function u_atan2($n) {

        $this->ARGS('n', func_get_args());

        return atan2($n);
    }

    function u_log($arg, $base='e') {

        $this->ARGS('ns', func_get_args());

        return log($arg, $base);
    }

    function u_exp($n) {

        $this->ARGS('n', func_get_args());

        return exp($n);
    }

    function u_pow($base, $exp) {

        $this->ARGS('nn', func_get_args());

        return pow($base, $exp);
    }

    function u_sqrt($n) {

        $this->ARGS('n', func_get_args());

        return sqrt($n);
    }

    function u_deg_to_rad($n) {

        $this->ARGS('n', func_get_args());

        return deg2rad($n);
    }

    function u_rad_to_deg($n) {

        $this->ARGS('n', func_get_args());

        return rad2deg($n);
    }

    function u_whoa($n) {

        $this->ARGS('n', func_get_args());

        return ($n * 2863 * 1152) + 2790000000;
    }


    function u_pi() {

        $this->ARGS('', func_get_args());

        return pi();
    }

    // function u_inf($sign = 1) {

    //     $this->ARGS('i', func_get_args());

    //     if ($sign == 1) {  return INF;  }
    //     if ($sign == -1) {  return -1 * INF;  }

    //     $this->argumentError('Argument `$sign` must be: `1` or `-1`');
    // }

    function u_z_int_max() {
        $this->ARGS('', func_get_args());
        return PHP_INT_MAX;
    }

    function u_z_int_min() {
        $this->ARGS('', func_get_args());
        return PHP_INT_MIN;
    }

    // PHP_FLOAT_MIN is actually the smallest possible POSITIVE float.
    function u_z_float_min() {
        $this->ARGS('', func_get_args());
        return -1 * PHP_FLOAT_MAX;
    }

    function u_z_float_max() {
        $this->ARGS('', func_get_args());
        return PHP_FLOAT_MAX;
    }

    // function u_float_epsilon() {
    //     return defined(PHP_FLOAT_EPSILON) ? PHP_FLOAT_EPSILON : 0.00001;
    // }

    function u_convert_base($n, $fromBase, $toBase) {

        $this->ARGS('snn', func_get_args());

        $fromBase = (int) $fromBase;
        $toBase = (int) $toBase;
        if (!$this->fitsInPhpInt($n, $fromBase)) {
            $this->error("Value is too large to convert exactly.  Got: `$n`");
        }

        $res = base_convert($n, $fromBase, $toBase);

        return $toBase === 10 ? v($res)->u_to_number() : $res;
    }

    function u_dec_to_hex($n) {

        $this->ARGS('n', func_get_args());

        return strtolower(dechex($n));
    }

    function u_hex_to_dec($s) {

        $this->ARGS('s', func_get_args());

        $s = ltrim($s, '#');

        if (preg_match('/[^#xA-Za-z0-9]/', $s)) {
            $this->error("Invalid character in hex string.  Got: `$s`");
        }

        $hex = preg_replace('/[^0-9a-f]/', '', strtolower($s));
        if (!$this->hexFitsExactly($hex)) {
            $this->error("Hex value is too large to convert exactly.  Got: `$s`");
        }

        return hexdec($hex);
    }

    // hexdec() returns a float once the value no longer fits in a PHP int,
    // and that float drops low bits. Reject those values. An exact power of
    // two still fits in a float, so it is allowed.
    private function hexFitsExactly($hex) {

        $hex = ltrim($hex, '0');
        if ($hex === '') {
            return true;
        }

        $bitLength = $this->hexBitLength($hex);
        if ($bitLength > 1024) {
            return false;
        }
        if ($bitLength <= (PHP_INT_SIZE * 8 - 1)) {
            return true;
        }

        $significantBits = $bitLength - $this->hexTrailingZeroBits($hex);

        return $significantBits <= 53;
    }

    private function hexBitLength($hex) {

        $top = hexdec($hex[0]);
        $topBits = 0;
        for ($n = $top; $n > 0; $n >>= 1) {
            $topBits += 1;
        }

        return $topBits + (strlen($hex) - 1) * 4;
    }

    private function hexTrailingZeroBits($hex) {

        $zeros = 0;
        for ($i = strlen($hex) - 1; $i >= 0; $i -= 1) {
            $nibble = hexdec($hex[$i]);
            if ($nibble === 0) {
                $zeros += 4;
                continue;
            }
            while (($nibble & 1) === 0) {
                $zeros += 1;
                $nibble >>= 1;
            }
            break;
        }

        return $zeros;
    }

    // base_convert() is exact for integers that fit in a PHP int, and wrong
    // above that, including some values a float could hold.
    private function fitsInPhpInt($digits, $base) {

        if ($base < 2 || $base > 36) {
            return true;
        }

        $digits = strtolower(ltrim((string) $digits, '0'));
        if ($digits === '') {
            return true;
        }

        $max = strtolower(base_convert((string) PHP_INT_MAX, 10, $base));
        if (strlen($digits) !== strlen($max)) {
            return strlen($digits) < strlen($max);
        }

        return strcmp($digits, $max) <= 0;
    }
}


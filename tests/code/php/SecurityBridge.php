<?php

namespace TestBridge;

// Test-only forwarder. Php.call cannot target namespace o, and the security
// tests need to reach those methods without opening that path to app code.
class SecurityBridge {

    static function call($method, ...$args) {

        $allowed = [
            'validateUserUrl',
            'parseUrl',
            'validateUploadedMimeType',
            'randomHex',
            'isJsonContentType',
            'requestIsHttps',
            'skipApiPostChecks',
            'authorizationHeader',
        ];

        if (!in_array($method, $allowed, true)) {
            throw new \Exception("SecurityBridge method is not available: $method");
        }

        return \o\Security::$method(...$args);
    }
}

<?php

namespace o;

class CliMode {

    static private $SERVER_PORT = 3333;
    static private $SERVER_HOSTNAME = 'localhost';

    static public $CLI_OPTIONS = [
        'new'     => 'new',
        'upgrade' => 'upgrade',
        'server'  => 'server',
        'info'    => 'info',
        'fix'     => 'fix',
     // 'run'     => 'run',
    ];

    static private $options = [];

    static function main() {

        self::initOptions();
        $firstOption = self::$options[0];

        if (!$firstOption) {
            self::printUsage();
        }
        else if ($firstOption === self::$CLI_OPTIONS['new']) {

            self::newApp(isset(self::$options[1]) ? self::$options[1] : '');
        }
        else if ($firstOption === self::$CLI_OPTIONS['info']) {
            self::info();
        }
        else {

            if (!self::isAppInstalled()) {
                self::error("Please 'cd' to your app directory.  Then rerun this command.");
            }
            else if ($firstOption === self::$CLI_OPTIONS['server']) {
                $port = isset(self::$options[1]) ? self::$options[1] : 0;
                self::startTestServer($port);
            }
            else if ($firstOption === self::$CLI_OPTIONS['fix']) {
                self::fix();
            }
            else if ($firstOption === self::$CLI_OPTIONS['upgrade']) {
                self::upgrade();
            }
            // else if ($firstOption === self::$CLI_OPTIONS['run']) {
            //     // Tht::init();
            //     // Compiler::process(self::$options[1]);
            // }
            else {
                self::printUsage();
            }
        }

        return true;
    }

    static private function printUsage() {

        self::printHeaderBox('THT');

        echo "- Version: " . Tht::getThtVersion() . "\n\n";
        echo "- Commands:\n\n";
        echo "  · new <appName>   create an app in the current dir\n";
        echo "  · upgrade         download the latest runtime into this app\n";
        echo "  · fix             clear app cache and update file permissions\n";
        echo "  · info            get detailed config and install info\n";
        echo "  · server          start the local test server (port: 3333)\n";
        echo "  · server <port>   start the local test server on a custom port\n";
     // echo "tht run <filename>   (run script in scripts directory)\n";

        echo "\n> Usage: tht <command>\n";

        echo "\n";
        Tht::exitScript(0);
    }

    static function printHeaderBox($title) {

        $title = trim(strtoupper($title));
        $line = str_repeat('-', strlen($title) + 8);

        echo "\n";
        echo "-$line" . "-\n";
        echo "     $title     \n";
        echo "-$line" . "-\n\n";

        flush();
    }

    static private function initOptions() {
        global $argv;
        if (count($argv) === 1) {
            self::printUsage();
        }
        self::$options = array_slice($argv, 1);
    }

    static function isAppInstalled() {
        $appRoot = Tht::path('app');
        return $appRoot && file_exists($appRoot);
    }

    static private function info() {

        $info = [
            '- THT Version'     => Tht::getThtVersion(),
            '- THT Path'        => $_SERVER['SCRIPT_FILENAME'],
            '- PHP Version'     => Tht::module('Php')->u_get_version(),
            '- php.ini Path'    => php_ini_loaded_file() ?: PHP_CONFIG_FILE_PATH . '/(missing)',
            '- Opcache'         => ini_get('opcache.enable') && extension_loaded('Zend Opcache') ? '✓ ON' : '✕ OFF',
            '- APCu Cache'      => ini_get('apc.enabled') && extension_loaded('apcu')? '✓ ON' : '✕ OFF',
        ];

        self::printHeaderBox('THT Info');
        foreach ($info as $k => $v) {
            echo "$k:\t $v\n";
        }
        echo "\n";
        flush();
    }

    static private function fix() {

        self::printHeaderBox('Fix THT App');

        $appDir = Tht::path('app');

        if (Tht::module('System')->u_get_os() != 'windows') {
            $msg = '> Set app file permissions?';
            if (Tht::module('System')->u_confirm($msg)) {
                self::setPerms();
            }
            echo "\n";
        }

        self::clearCache('Transpiler', 'phpCache');
        self::clearCache('App', 'kvCache');

        // TODO: Create missing app directories or config file?

        // TODO: This has a bug, and not sure if we want to do this yet.
        //echo "- Copying local THT runtime to app...\n";
        //self::copyLocalThtRuntimeToApp();

        self::printHeaderBox('Done!');

        flush();
    }

    static private function clearCache($name, $dirKey) {

        echo "- Clearing $name Cache...\n";
        $num = 0;

        $files = glob(Tht::path($dirKey, '*'));

        $path = Tht::path($dirKey);
        if (!is_dir($path)) {
            self::error("Unable to find app data directory.\n\n> Please `cd` to your app directory and re-run the command.");
        }

        foreach($files as $file){
            if (is_file($file)) {
                unlink($file);
                $num += 1;
            }
        }
        echo "  Cache files deleted: $num\n\n";
        flush();
    }

    static private function setPerms() {

        $currentUser = get_current_user();

        $devUser = Tht::module('System')->u_input('> Name of developer user (' . $currentUser . ')?', $currentUser);
        $wwwGroup = Tht::module('System')->u_input('> Name of web server group (www-data)?', 'www-data');

        $user    = escapeshellarg($devUser);
        $group   = escapeshellarg($wwwGroup);
        $dir     = escapeshellarg(Tht::path('app'));
        $dataDir = escapeshellarg(Tht::path('data'));

        echo "\n- Setting App File Permissions...\n\n";

        self::setPerm("chown -R $user $dir");
        self::setPerm("chgrp -R $group $dir");

        self::setPerm("chmod -R 770 $dir");

        flush();
    }

    static private function setPerm($cmd) {

        echo $cmd . "\n";
        $ok = exec($cmd, $out, $retval);
        if ($retval) {
            self::error("Error setting permissions.  Run `sudo tht fix`?");
        }
    }

    static private function confirmNewApp($appDir) {

        $msg = "- App name: $appDir\n\n> Create new THT app in current directory?";

        if (!Tht::module('System')->u_confirm($msg)) {
            echo "\n- Skipping new app\n\n";
            Tht::exitScript(0);
        }

        usleep(500000);
    }

    static private function error($msg) {
        echo "\n<!> $msg\n\n";
        Tht::exitScript(1);
    }

    static private function newApp($appName) {

        self::printHeaderBox('New App');

        if (!$appName || preg_match('/[^a-zA-Z0-9_]/', $appName)) {
            self::error("Please provide an alpha-numeric app name.\n\n  Ex: tht new myapp");
        }

        $fullAppDir = Tht::makePath(getcwd(), $appName);
        if (file_exists($fullAppDir)) {
            $msg = "The app directory already exists.\n\nTo start over, just delete or move that directory. Then rerun this command.";
            self::error($msg);
        }

        self::confirmNewApp($appName);

        try {
            $appRoot = self::initNewAppBaseDirs($appName);
            Tht::initAppPaths($appRoot);

            // Make a local copy of the THT runtime to app tree
            $srcPath = Tht::systemPath('lib/core/data/starterApp');
            $srcDir = new DirTypeString($srcPath);
            $tgtDir = new DirTypeString($fullAppDir);

            $srcDir->u_copy_dir($tgtDir);

            self::copyLocalThtRuntimeToApp();
            self::createAppFavicon(basename($appName));
            self::writeAppName(basename($appName));
            self::writeScrambleKey();
        }
        catch (\Exception $e) {
            echo "\n<!> Sorry, something went wrong.\n\n";
            echo "  " . $e->getMessage() . "\n\n";
            if (file_exists(Tht::path('app'))) {
                echo "> Move or delete your app directories before trying again:\n\n  " . Tht::path('app');
                echo "\n\n";
            }
            Tht::exitScript(1);
        }

        self::printHeaderBox('Success!');

        echo "> To run your app with the local server, run these commands:\n\n";
        echo "  1.  cd $appName \n";
        echo "  2.  tht server";
        echo "\n\n";

        Tht::exitScript(0);
    }

    static private function copyLocalThtRuntimeToApp() {

        $thtBinPath = Tht::realpath(dirname($_SERVER['SCRIPT_NAME']) . '/..');

        self::copyLocalThtDirToApp($thtBinPath, 'run');
        self::copyLocalThtDirToApp($thtBinPath, 'lib');
    }

    static private function copyLocalThtDirToApp($thtBinPath, $dir) {
        $fromDir = PathTypeString::create($thtBinPath . '/' . $dir);
        $toDir = new DirTypeString(Tht::path('localTht', $dir));
        $fromDir->u_copy_dir($toDir);
    }

    static private function initNewAppBaseDirs($appDir) {

        $appRoot = Tht::makePath(getcwd(), $appDir);

        $dir = new DirTypeString($appRoot);

        if ($dir->u_exists()) {
            self::error("App directory '$appDir' already exists.  Please remove it and try again.");
        }
        $dir->u_make_dir();

        return $appRoot;
    }

    static function startTestServer($port=0) {

        $hostName = self::$SERVER_HOSTNAME;

        if (!$port) {
            $port = self::$SERVER_PORT;
        }
        else if ($port < 1024 || $port >= 10000) {
            echo "\nServer port must be in the range of 1024-9999.\n\n";
            Tht::exitScript(1);
        }

        self::printHeaderBox('Test Server');

        $controller = Tht::path('public', 'front.php');

        if (!file_exists($controller)) {
             self::error("Unable to find front controller file:\n  $controller\n\n  Please 'cd' to your app directory and re-run the command.");
        }

        $name = basename(Tht::path('app'));

        echo "- App: $name\n";
        echo "- URL: http://$hostName:$port\n\n";
        echo "> Press [Ctrl-C] to stop.\n\n";


        $controllerArg = escapeshellarg(realpath($controller));
        $docRootArg = '-t ' . escapeshellarg(Tht::path('public'));

        flush();

        // Have to do this or script will die and leave a zombie process.
        set_time_limit(0);

        passthru("php -S $hostName:$port $docRootArg $controllerArg");
    }

    static function createAppFavicon($appName) {

        if (!extension_loaded('gd')) { return false; }

        $text = strtoupper(substr($appName, 0, 1));

        $icon = Tht::module('Image')->u_create(OMap::create([ 'sizeX' => 128, 'sizeY' => 128 ]));

        $icon->u_fill(OMap::create([ 'x' => 1, 'y' => 1 ]), OMap::create([ 'color' => 'white' ]));
        $icon->u_draw_text($text, OMap::create([ 'x' => 1, 'y' => 20, 'alignX' => 'center', 'fontSize' => 110, 'sizeX' => 128, 'color' => 'black' ]));

        $iconPath = Tht::path('public', '/images/favicon_128.png');
        $icon->u_save(new FileTypeString($iconPath));
    }

    static function writeAppName($appName) {
        $filePath = Tht::path('modules', 'App.tht');
        self::replaceText($filePath, 'MyApp', v($appName)->u_to_humanized());
    }

    static function writeScrambleKey() {
        $filePath = Tht::path('config', 'app.local.jcon');
        $key = Security::getRandomScrambleKey();
        self::replaceText($filePath, '__scrambleNumSecretKey__', $key);
    }

    static function replaceText($filePath, $search, $replace) {
        $content = PathTypeString::create($filePath)->u_read(OMap::create([ 'join' => true ]));
        $content = str_replace($search, $replace, $content);
        PathTypeString::create($filePath)->u_write($content);
    }

    // Replace this app's embedded runtime with the zip published on tht.dev.
    static private function upgrade() {

        self::printHeaderBox('Upgrade THT');

        $runtime = Tht::path('localTht');
        if (!is_dir($runtime)) {
            self::error("Please 'cd' to your app directory.  Then rerun this command.");
        }

        $manifestUrl = self::upgradeManifestUrl();
        $manifest = self::fetchUpgradeManifest($manifestUrl);
        self::requirePhpForManifest($manifest);

        $installed = self::readInstalledVersion($runtime);
        echo "- Installed: " . $installed['version'] . "\n";
        echo "- Latest:    " . $manifest['version'] . "\n\n";

        if ($installed['versionDigits'] === $manifest['versionDigits']) {
            echo "This app is already on the latest THT runtime.\n\n";
            Tht::exitScript(0);
        }

        $msg = "- Runtime: code/php/system/tht\n\n> Replace it with THT " . $manifest['version'] . "?";
        if (!Tht::module('System')->u_confirm($msg)) {
            echo "\n- Skipping upgrade\n\n";
            Tht::exitScript(0);
        }

        $work = sys_get_temp_dir() . '/tht-upgrade-' . getmypid();
        self::removeTree($work);
        if (!mkdir($work, 0755, true)) {
            self::error("Unable to create a temp directory.");
        }

        $zipUrl = self::upgradeZipUrl($manifestUrl, $manifest['file']);
        echo "\n- Downloading $zipUrl\n";
        $zipPath = $work . '/runtime.zip';
        self::downloadUpgradeFile($zipUrl, $zipPath);
        self::extractRuntimeZip($zipPath, $work . '/extracted');
        self::swapRuntimeDirs($runtime, $work . '/extracted/tht', $work);
        self::removeTree($work);

        self::printHeaderBox('Success!');
        echo "- THT runtime is now " . $manifest['version'] . "\n\n";
        Tht::exitScript(0);
    }

    static private function upgradeManifestUrl() {

        $override = getenv('THT_UPGRADE_MANIFEST');
        $local = '#\Ahttps?://(localhost|127\.0\.0\.1)(:\d+)?/downloads/latest\.json\z#';
        if ($override && preg_match($local, $override)) {
            return $override;
        }

        return Tht::getThtSiteUrl('/downloads/latest.json');
    }

    static private function upgradeZipUrl($manifestUrl, $file) {

        $base = preg_replace('#/latest\.json\z#', '/', $manifestUrl);
        return $base . $file;
    }

    static private function fetchUpgradeManifest($url) {

        self::assertUpgradeUrl($url);
        $body = self::httpGet($url);
        $data = json_decode($body, true);
        if (!is_array($data)) {
            self::error("Upgrade manifest is not valid JSON.");
        }

        $digits = isset($data['versionDigits']) ? $data['versionDigits'] : '';
        $phpDigits = isset($data['phpDigits']) ? $data['phpDigits'] : 0;
        $file = isset($data['file']) ? $data['file'] : '';
        $version = isset($data['version']) ? $data['version'] : '';
        $php = isset($data['php']) ? $data['php'] : '';

        $fileOk = preg_match('/\Atht_v\d+_\d+_\d+\.zip\z/', $file);
        $versionOk = is_string($version) && $version !== '' && !preg_match('/[\r\n]/', $version);
        $phpOk = is_string($php) && preg_match('/\A\d+\.\d+\.\d+\z/', $php);
        if (!preg_match('/\A\d{5}\z/', $digits) || !is_int($phpDigits) || !$fileOk || !$versionOk || !$phpOk) {
            self::error("Upgrade manifest is missing a version or zip name.");
        }

        return [
            'version' => $version,
            'versionDigits' => $digits,
            'php' => $php,
            'phpDigits' => $phpDigits,
            'file' => $file,
        ];
    }

    static private function requirePhpForManifest($manifest) {

        if (PHP_VERSION_ID < $manifest['phpDigits']) {
            $msg = "PHP " . $manifest['php'] . " or higher is required.\n\nCurrent Version: " . phpversion();
            self::error($msg);
        }
    }

    static private function readInstalledVersion($runtime) {

        $config = $runtime . '/lib/core/main/Tht/ThtConfig.php';
        $unknown = [ 'version' => 'unknown', 'versionDigits' => '' ];
        if (!is_file($config)) {
            return $unknown;
        }
        $src = file_get_contents($config);
        $hasVersion = preg_match("/\\\$VERSION\\s*=\\s*'([^']+)'/", $src, $label);
        $hasDigits = preg_match("/\\\$VERSION_DIGITS\\s*=\\s*'(\\d+)'/", $src, $digits);
        if (!$hasVersion || !$hasDigits) {
            return $unknown;
        }

        return [
            'version' => $label[1],
            'versionDigits' => str_pad($digits[1], 5, '0', STR_PAD_LEFT),
        ];
    }

    static private function assertUpgradeUrl($url) {

        $parts = parse_url($url);
        $scheme = isset($parts['scheme']) ? $parts['scheme'] : '';
        $host = isset($parts['host']) ? strtolower($parts['host']) : '';
        $local = $host === 'localhost' || $host === '127.0.0.1';
        $site = $host === 'tht.dev' && $scheme === 'https';
        if ((!$local && !$site) || ($scheme !== 'http' && $scheme !== 'https')) {
            self::error("Upgrade URL is not allowed:\n\n  $url");
        }
    }

    static private function downloadUpgradeFile($url, $dest) {

        self::assertUpgradeUrl($url);
        $body = self::httpGet($url);
        if (strlen($body) > 20 * 1024 * 1024) {
            self::error("Runtime download is too large.");
        }
        if (substr($body, 0, 2) !== "PK") {
            self::error("Runtime download is not a zip file.");
        }
        if (file_put_contents($dest, $body) === false) {
            self::error("Unable to save the runtime download.");
        }
    }

    static private function httpGet($url) {

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_USERAGENT => 'THT',
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            ]);
            $body = curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            unset($ch);
            if ($body === false || $status !== 200 || $body === '') {
                self::error("Unable to download:\n\n  $url");
            }
            return $body;
        }

        $context = stream_context_create([
            'http' => [
                'timeout' => 30,
                'follow_location' => 1,
                'header' => "User-Agent: THT\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $context);
        if ($body === false || $body === '') {
            self::error("Unable to download:\n\n  $url");
        }
        return $body;
    }

    static private function extractRuntimeZip($zipPath, $dest) {

        if (!class_exists('ZipArchive')) {
            self::error("PHP zip extension is required to upgrade.");
        }
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            self::error("Unable to open the runtime zip.");
        }

        $hasRun = false;
        $hasLib = false;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', $zip->getNameIndex($i));
            if (!self::isSafeRuntimeZipPath($name)) {
                $zip->close();
                self::error("Runtime zip contains an unsafe path.");
            }
            if ($name === 'tht/run/' || str_starts_with($name, 'tht/run/')) {
                $hasRun = true;
            }
            if ($name === 'tht/lib/' || str_starts_with($name, 'tht/lib/')) {
                $hasLib = true;
            }
        }
        if (!$hasRun || !$hasLib) {
            $zip->close();
            self::error("Runtime zip is missing tht/run or tht/lib.");
        }
        if (!is_dir($dest) && !mkdir($dest, 0755, true)) {
            $zip->close();
            self::error("Unable to create a temp directory.");
        }
        $extracted = $zip->extractTo($dest);
        $zip->close();
        if (!$extracted || !is_file("$dest/tht/run/tht.php") || !is_dir("$dest/tht/lib")) {
            self::error("Runtime zip did not contain a THT runtime.");
        }
    }

    static private function isSafeRuntimeZipPath($name) {

        if ($name === '' || str_contains($name, "\0")) {
            return false;
        }
        if (str_starts_with($name, '/') || preg_match('/\A[A-Za-z]:/', $name)) {
            return false;
        }
        if (!str_starts_with($name, 'tht/')) {
            return false;
        }
        foreach (explode('/', $name) as $part) {
            if ($part === '..') {
                return false;
            }
        }
        return true;
    }

    static private function swapRuntimeDirs($live, $incoming, $work) {

        $stage = dirname($live) . '/.tht-upgrade';
        self::removeTree($stage);
        if (!mkdir($stage, 0755, true)) {
            self::error("Unable to prepare the new runtime.");
        }

        foreach (['run', 'lib'] as $dir) {
            self::copyTree("$incoming/$dir", "$stage/$dir");
        }

        $moved = [];
        foreach (['run', 'lib'] as $dir) {
            $current = "$live/$dir";
            $backup = "$live/$dir.prev";
            if (is_dir($backup)) {
                self::removeTree($backup);
            }
            if (is_dir($current) && !rename($current, $backup)) {
                self::restoreRuntimeDirs($live, $moved);
                self::error("Unable to move the current `$dir` directory aside.");
            }
            if (is_dir($backup)) {
                $moved[] = $dir;
            }
        }

        foreach (['run', 'lib'] as $dir) {
            if (!rename("$stage/$dir", "$live/$dir")) {
                self::restoreRuntimeDirs($live, $moved);
                self::error("Unable to install the new `$dir` directory.");
            }
        }

        foreach (['run', 'lib'] as $dir) {
            self::removeTree("$live/$dir.prev");
        }
        self::removeTree($stage);
        self::removeTree($work);
    }

    static private function restoreRuntimeDirs($live, $dirs) {

        foreach ($dirs as $dir) {
            $current = "$live/$dir";
            $backup = "$live/$dir.prev";
            if (is_dir($current)) {
                self::removeTree($current);
            }
            if (is_dir($backup)) {
                rename($backup, $current);
            }
        }
    }

    static private function copyTree($source, $dest) {

        $sourceNorm = rtrim(str_replace('\\', '/', $source), '/');
        if (!is_dir($sourceNorm)) {
            self::error("Missing runtime directory:\n\n  $sourceNorm");
        }
        if (!mkdir($dest, 0755, true) && !is_dir($dest)) {
            self::error("Unable to create:\n\n  $dest");
        }

        $flags = \FilesystemIterator::SKIP_DOTS;
        $dir = new \RecursiveDirectoryIterator($sourceNorm, $flags);
        $items = new \RecursiveIteratorIterator($dir, \RecursiveIteratorIterator::SELF_FIRST);
        foreach ($items as $item) {
            $itemPath = str_replace('\\', '/', $item->getPathname());
            $target = $dest . substr($itemPath, strlen($sourceNorm));
            if ($item->isDir()) {
                if (!is_dir($target) && !mkdir($target, 0755)) {
                    self::error("Unable to create:\n\n  $target");
                }
            }
            else if (!copy($item->getPathname(), $target)) {
                self::error("Unable to copy:\n\n  $target");
            }
        }
    }

    static private function removeTree($path) {

        if (!file_exists($path)) {
            return;
        }
        if (!is_dir($path)) {
            unlink($path);
            return;
        }

        $flags = \FilesystemIterator::SKIP_DOTS;
        $dir = new \RecursiveDirectoryIterator($path, $flags);
        $items = new \RecursiveIteratorIterator($dir, \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($items as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            }
            else {
                unlink($item->getPathname());
            }
        }
        rmdir($path);
    }
}


<?php

/**
 * Connection check for the MongoDB the client portal runs on.
 *
 * Run it on whichever machine you want to test — the answer depends on the
 * .env sitting beside it, and the server's .env is not the same file as the
 * one on your laptop:
 *
 *     php scripts/check_db.php
 *
 * It prints what is configured (never the password), then proves the
 * connection by authenticating, listing the app's collections and writing a
 * throwaway document that it deletes again.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$vendor = $root . '/vendor/autoload.php';
if (is_file($vendor)) {
    require $vendor;
} else {
    spl_autoload_register(static function (string $class) use ($root): void {
        if (str_starts_with($class, 'App\\')) {
            $path = $root . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($path)) {
                require $path;
            }
        }
    });
}

use App\Config\Env;

Env::load($root);

$fail = static function (string $message): never {
    fwrite(STDERR, "FAILED: " . $message . PHP_EOL);
    exit(1);
};

echo "MongoDB connection check" . PHP_EOL;
echo str_repeat('-', 46) . PHP_EOL;

/* 1. Is the driver even installed? ---------------------------------- */
echo '1. PHP mongodb extension  : ';
echo extension_loaded('mongodb')
    ? 'loaded (' . phpversion('mongodb') . ')' . PHP_EOL
    : 'MISSING' . PHP_EOL;
if (!extension_loaded('mongodb')) {
    $fail('The mongodb PHP extension is not enabled. Enable it in php.ini, or ask your host to.');
}

echo '   MongoDB PHP library    : ';
echo class_exists(\MongoDB\Client::class) ? 'installed' . PHP_EOL : 'MISSING' . PHP_EOL;
if (!class_exists(\MongoDB\Client::class)) {
    $fail('Run "composer install" in the clients folder.');
}

/* 2. What is configured, with the password kept out of the output. --- */
$uri = (string) Env::get('MONGODB_URI', '');
$dbName = (string) Env::get('MONGODB_DATABASE', 'client_leads');

if ($uri === '' || str_starts_with($uri, '<')) {
    $fail('MONGODB_URI is not set in .env (it is ' . ($uri === '' ? 'empty' : 'still the placeholder') . ').');
}

preg_match('#^(mongodb(?:\+srv)?)://(?:([^:@/]+)(?::([^@/]*))?@)?([^/?]+)#', $uri, $m);
$host = $m[4] ?? '(unparsed)';
echo PHP_EOL;
echo '2. Cluster host           : ' . $host . PHP_EOL;
echo '   Scheme                 : ' . ($m[1] ?? '?') . PHP_EOL;
echo '   Username               : ' . (isset($m[2]) ? substr($m[2], 0, 2) . str_repeat('*', max(0, strlen($m[2]) - 2)) : '(none)') . PHP_EOL;
echo '   Password               : ' . (($m[3] ?? '') !== '' ? 'set' : 'NOT SET') . PHP_EOL;
echo '   Database               : ' . $dbName . PHP_EOL;

/* 3. Does the hostname still exist? A deleted Atlas cluster loses DNS. */
if (($m[1] ?? '') === 'mongodb+srv' && function_exists('dns_get_record')) {
    echo PHP_EOL . '3. DNS for the cluster    : ';
    $records = @dns_get_record('_mongodb._tcp.' . $host, DNS_SRV);
    if (!$records) {
        echo 'NOT FOUND' . PHP_EOL;
        $fail(
            'The hostname ' . $host . ' does not resolve.' . PHP_EOL
            . '        That usually means the Atlas cluster was deleted or terminated' . PHP_EOL
            . '        (free M0 clusters are removed after a long idle period).' . PHP_EOL
            . '        Check cloud.mongodb.com, then paste the current connection' . PHP_EOL
            . '        string into MONGODB_URI.'
        );
    }
    echo count($records) . ' node(s) found' . PHP_EOL;
    foreach ($records as $record) {
        echo '     - ' . $record['target'] . ':' . $record['port'] . PHP_EOL;
    }
}

/* 4. Authenticate and use it. --------------------------------------- */
echo PHP_EOL . '4. Connecting             : ';
try {
    $started = microtime(true);
    $client = new \MongoDB\Client($uri, [], ['serverSelectionTimeoutMS' => 12000]);
    $client->selectDatabase('admin')->command(['ping' => 1]);
    printf('connected in %d ms%s', (int) ((microtime(true) - $started) * 1000), PHP_EOL);
} catch (Throwable $exception) {
    echo 'FAILED' . PHP_EOL;
    $fail(get_class($exception) . ' — ' . $exception->getMessage());
}

$database = $client->selectDatabase($dbName);
$existing = [];
foreach ($database->listCollections() as $collection) {
    $existing[] = $collection->getName();
}

echo PHP_EOL . '5. Collections in "' . $dbName . '"' . PHP_EOL;
foreach (['projects', 'clients', 'admin_users', 'push_subscriptions'] as $name) {
    if (!in_array($name, $existing, true)) {
        printf('   %-20s not created yet%s', $name, PHP_EOL);
        continue;
    }
    printf('   %-20s %d document(s)%s', $name, $database->selectCollection($name)->countDocuments([]), PHP_EOL);
}

/* 6. Writing matters as much as reading. ---------------------------- */
echo PHP_EOL . '6. Write permission       : ';
try {
    $probe = $database->selectCollection('_connection_check');
    $id = $probe->insertOne(['at' => new \MongoDB\BSON\UTCDateTime()])->getInsertedId();
    $probe->deleteOne(['_id' => $id]);
    $probe->drop();
    echo 'read and write OK' . PHP_EOL;
} catch (Throwable $exception) {
    echo 'WRITE FAILED' . PHP_EOL;
    $fail($exception->getMessage());
}

echo PHP_EOL . 'Everything checks out.' . PHP_EOL;

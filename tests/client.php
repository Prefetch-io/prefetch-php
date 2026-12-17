<?php
declare(strict_types=1);

require __DIR__ . '/../src/Client.php';
require __DIR__ . '/../src/ApiException.php';

function check(bool $ok): void
{
    if (!$ok) {
        throw new RuntimeException('Request assertion failed');
    }
}

$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);
$server = proc_open([PHP_BINARY, '-S', $address, __DIR__ . '/router.php'], [], $pipes);
try {
    for ($i = 0; $i < 100; ++$i) {
        if ($probe = @stream_socket_client("tcp://$address")) {
            fclose($probe);
            break;
        }
        usleep(20000);
    }
    $client = new Prefetch\Client('test', "http://$address");
    check($client->brand(['url' => 'a&b', 'css' => false])['route'] === 'GET /brand?url=a%26b&css=false');
    $params = ['url' => 'a', 'formats' => ['markdown']];
    check($client->scrape($params)['body'] === $params);
    check($client->cancelBatch('brand', 'abc')['route'] === 'DELETE /batch/brand/abc');
    try {
        $client->search(['query' => 'a']);
        throw new RuntimeException('Expected an error');
    } catch (Prefetch\ApiException $error) {
        check($error->status === 429 && $error->body['retryable']);
    }
    echo "Tests passed\n";
} finally {
    proc_terminate($server);
    proc_close($server);
}

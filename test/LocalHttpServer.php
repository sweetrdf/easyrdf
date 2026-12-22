<?php

namespace Test;

/*
 * This file is licensed under the terms of BSD-3 license and
 * is part of the EasyRdf package.
 *
 * (c) 2026 Konrad Abicht <hi@inspirito.de>
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

/**
 * Runs PHP's built-in web server on a free local port, so that tests can send
 * real HTTP requests without depending on external hosts.
 *
 * Every request is answered by local_http_server_router.php with a JSON
 * description of the request the server received.
 */
final class LocalHttpServer
{
    private const HOST = '127.0.0.1';

    /**
     * Seconds to wait for the server to accept connections.
     */
    private const STARTUP_TIMEOUT = 10;

    /**
     * @var resource|null
     */
    private $process;

    private int $port;

    public function __construct()
    {
        $this->port = self::findFreePort();

        // The command is given as an array, so no shell is involved: the
        // process is PHP itself and can be terminated reliably on every OS.
        $process = proc_open(
            [
                \PHP_BINARY,
                '-S',
                self::HOST.':'.$this->port,
                __DIR__.\DIRECTORY_SEPARATOR.'local_http_server_router.php',
            ],
            [
                0 => ['pipe', 'r'],
                // The server logs every request: discard it, a full pipe
                // would block the server.
                1 => ['file', self::nullDevice(), 'w'],
                2 => ['file', self::nullDevice(), 'w'],
            ],
            $pipes
        );

        if (!\is_resource($process)) {
            throw new \RuntimeException('Failed to start PHP built-in web server');
        }

        $this->process = $process;
        $this->waitUntilReady();
    }

    public function __destruct()
    {
        $this->stop();
    }

    /**
     * @return string URI of the server without trailing slash, e.g. http://127.0.0.1:8080
     */
    public function getBaseUri(): string
    {
        return 'http://'.self::HOST.':'.$this->port;
    }

    public function stop(): void
    {
        if (null !== $this->process) {
            proc_terminate($this->process);
            proc_close($this->process);
            $this->process = null;
        }
    }

    private function waitUntilReady(): void
    {
        $deadline = microtime(true) + self::STARTUP_TIMEOUT;

        while (microtime(true) < $deadline) {
            if (!proc_get_status($this->process)['running']) {
                $this->stop();
                throw new \RuntimeException('PHP built-in web server exited unexpectedly');
            }

            // Failed attempts are expected while the server starts up.
            $socket = @fsockopen(self::HOST, $this->port, $errno, $errstr, 0.1);
            if (\is_resource($socket)) {
                fclose($socket);

                return;
            }

            usleep(50000);
        }

        $this->stop();
        throw new \RuntimeException('PHP built-in web server did not start within '.self::STARTUP_TIMEOUT.' seconds');
    }

    /**
     * Asks the operating system for a free port by binding to port 0.
     */
    private static function findFreePort(): int
    {
        $socket = stream_socket_server('tcp://'.self::HOST.':0', $errno, $errstr);
        if (false === $socket) {
            throw new \RuntimeException('Failed to find a free port: '.$errstr);
        }

        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr($name, strrpos($name, ':') + 1);
    }

    private static function nullDevice(): string
    {
        return '\\' === \DIRECTORY_SEPARATOR ? 'NUL' : '/dev/null';
    }
}

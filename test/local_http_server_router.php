<?php

/*
 * This file is licensed under the terms of BSD-3 license and
 * is part of the EasyRdf package.
 *
 * (c) 2026 Konrad Abicht <hi@inspirito.de>
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

/*
 * Router script for PHP's built-in web server, see Test\LocalHttpServer.
 *
 * Answers every request with a JSON description of the request the server
 * received, so tests can check what the HTTP client actually sent.
 */

header('Content-Type: application/json');

echo json_encode([
    'method' => $_SERVER['REQUEST_METHOD'],
    'uri' => $_SERVER['REQUEST_URI'],
]);

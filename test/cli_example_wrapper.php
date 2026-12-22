#!/usr/bin/env php
<?php

/*
 * This wrapper prepares an environment, similar to running
 * the example on a real web server.
 */

$EXAMPLES_DIR = realpath(__DIR__.'/../examples');
if (count($argv) <= 1) {
    echo "Error: Missing name of the example to run.\n";
    exit(-1);
} else {
    $THIS_SCRIPT = array_shift($argv);
    $EXAMPLE_FILE = array_shift($argv);
}

// Catch more errors
error_reporting(\E_ALL);

// Set time zone to UTC for running tests
date_default_timezone_set('UTC');

// Change to the examples directory
chdir($EXAMPLES_DIR);

// Check that the example exists
if (!file_exists($EXAMPLE_FILE)) {
    echo "Error: example does not exist: $EXAMPLE_FILE\n";
    exit(-1);
}

// Setup the $_GET variable based on command-line arguments
parse_str(implode('&', $argv), $_GET);

// Copy the GET parameters into the REQUEST variable
$_REQUEST = $_GET;

// Answer the HTTP requests of the examples with recorded responses, so that
// the tests do not depend on external hosts. Requests to any other URL fail.
require __DIR__.'/bootstrap.php';

(static function (): void {
    // URL without query string => [fixture file, Content-Type]
    $responses = [
        'http://dbpedia.org/sparql' => ['http/dbpedia-sparql-3g-countries.json', 'application/sparql-results+json'],
        'http://planetrdf.com/index.rdf' => ['http/planetrdf-index.rdf', 'application/rdf+xml'],
        'http://www.w3.org/2000/10/rdf-tests/rdfcore/amp-in-url/test001.rdf' => ['http/w3c-rdf-tests-amp-in-url-test001.rdf', 'application/rdf+xml'],
        'http://www.w3.org/TR/turtle/examples/example1.ttl' => ['http/w3c-turtle-example1.ttl', 'text/turtle'],
        'https://www.rottentomatoes.com/m/oceans_eleven' => ['http/rottentomatoes-oceans-eleven.html', 'text/html; charset=utf-8'],
    ];

    $client = new Test\MockClass\Http\MockClient();
    foreach ($responses as $url => [$fixture, $contentType]) {
        $client->addMock('GET', null, readFixture($fixture), [
            'headers' => ['Content-Type' => $contentType],
            'callback' => static fn (EasyRdf\Http\Client $request): bool => explode('?', $request->getUri(), 2)[0] === $url,
        ]);
    }

    EasyRdf\Http::setDefaultHttpClient($client);
})();

// Run the example
require $EXAMPLE_FILE;

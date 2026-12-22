#!/bin/bash

if [[ "$(php -r 'echo PHP_VERSION;')" == 8.0* ]]; then
    echo "PHP 8.0 found adapt composer.json ..."

    sed -i 's/"sweetrdf\/json-ld":.*/"ml\/json-ld": "^1.2"/' composer.json

    # Composer >= 2.9 refuses to install package versions with known security
    # advisories. All versions of the dev dependency laminas/laminas-http which
    # support PHP 8.0 (<= 2.18.0) are affected, fixed versions require PHP 8.1+.
    # We only need it to test our code against it, so allow these versions.
    composer config audit.block-insecure false

    echo "composer.json adapted"
fi

<?php

namespace Test;

use EasyRdf\Format;
use PHPUnit\Framework\TestCase as FrameworkTestCase;

/*
 * This file is licensed under the terms of BSD-3 license and
 * is part of the EasyRdf package.
 *
 * (c) 2021 Konrad Abicht <hi@inspirito.de>
 * (c) 2009-2020 Nicholas J Humfrey
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

class TestCase extends FrameworkTestCase
{
    public static function assertStringEquals($str1, $str2, $message = null)
    {
        self::assertSame((string) $str1, (string) $str2, (string) $message);
    }

    /**
     * Note: this differs from assertInstanceOf because it disallows subclasses
     */
    public static function assertClass($class, $object)
    {
        self::assertSame($class, $object::class);
    }

    /**
     * Asserts that an Accept header of a request for an RDF graph only lists
     * media types of formats we have a parser for, and which are not excluded
     * from Accept headers in the format registry (q value null). Otherwise
     * servers, such as SPARQL endpoints, may answer with a format we cannot
     * parse or with something which is not RDF at all.
     *
     * @see https://github.com/sweetrdf/easyrdf/issues/47
     * @see https://github.com/sweetrdf/easyrdf/pull/72
     */
    public static function assertAcceptHeaderOnlyListsParsableFormats(string $acceptHeader): void
    {
        self::assertNotSame('', $acceptHeader, 'Accept header is empty');
        self::assertStringNotContainsString('application/sparql-results', $acceptHeader);

        foreach (explode(',', $acceptHeader) as $entry) {
            $mimeType = trim(explode(';', $entry, 2)[0]);
            $format = Format::getFormat($mimeType);

            self::assertNotNull(
                $format->getParserClass(),
                'Accept header lists '.$mimeType.', but there is no parser for it'
            );
            self::assertNotNull(
                $format->getMimeTypes()[$mimeType],
                'Accept header lists '.$mimeType.', but it is excluded from Accept headers'
            );
        }
    }

    /**
     * assertMatchesRegularExpression is not available in lower PHP versions,
     * therefore this polyfill.
     *
     * @todo remove after dropping PHP 7.2 support.
     */
    protected function assertMatchesRegularExpressionPolyfill(
        string $pattern,
        string $string,
        string $message = ''
    ): void {
        if (method_exists($this, 'assertMatchesRegularExpression')) {
            $this->assertMatchesRegularExpression($pattern, $string, $message);
        } else {
            $this->assertRegExp($pattern, $string, $message);
        }
    }
}

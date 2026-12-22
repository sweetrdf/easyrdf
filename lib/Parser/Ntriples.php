<?php

namespace EasyRdf\Parser;

/*
 * EasyRdf
 *
 * LICENSE
 *
 * Copyright (c) 2009-2020 Nicholas J Humfrey.  All rights reserved.
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions are met:
 * 1. Redistributions of source code must retain the above copyright
 *    notice, this list of conditions and the following disclaimer.
 * 2. Redistributions in binary form must reproduce the above copyright notice,
 *    this list of conditions and the following disclaimer in the documentation
 *    and/or other materials provided with the distribution.
 * 3. The name of the author 'Nicholas J Humfrey" may be used to endorse or
 *    promote products derived from this software without specific prior
 *    written permission.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS"
 * AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE
 * IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE
 * ARE DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT OWNER OR CONTRIBUTORS BE
 * LIABLE FOR ANY DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR
 * CONSEQUENTIAL DAMAGES (INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF
 * SUBSTITUTE GOODS OR SERVICES; LOSS OF USE, DATA, OR PROFITS; OR BUSINESS
 * INTERRUPTION) HOWEVER CAUSED AND ON ANY THEORY OF LIABILITY, WHETHER IN
 * CONTRACT, STRICT LIABILITY, OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE)
 * ARISING IN ANY WAY OUT OF THE USE OF THIS SOFTWARE, EVEN IF ADVISED OF THE
 * POSSIBILITY OF SUCH DAMAGE.
 *
 * @package    EasyRdf
 * @copyright  Copyright (c) 2009-2020 Nicholas J Humfrey
 * @license    https://www.opensource.org/licenses/bsd-license.php
 */
use EasyRdf\Graph;
use EasyRdf\Parser;

/**
 * A pure-php class to parse N-Triples with no dependencies.
 *
 * @copyright  Copyright (c) 2009-2020 Nicholas J Humfrey
 * @license    https://www.opensource.org/licenses/bsd-license.php
 */
class Ntriples extends Parser
{
    /**
     * Escape sequences allowed in string literals besides \u and \U (ECHAR)
     *
     * @see https://www.w3.org/TR/n-triples/#grammar-production-ECHAR
     */
    private const STRING_ESCAPES = [
        't' => "\t",
        'b' => "\x08",
        'n' => "\n",
        'r' => "\r",
        'f' => "\x0C",
        '"' => '"',
        "'" => "'",
        '\\' => '\\',
    ];

    /**
     * Line of the statement being parsed, for error messages
     *
     * @var int|null
     */
    private $statementLine;

    /**
     * Decodes the escape sequences of a string literal (ECHAR and UCHAR).
     *
     * @param string $str an encoded string literal
     *
     * @return string the decoded string
     *
     * @throws Exception for an invalid escape sequence
     *
     * @see https://github.com/sweetrdf/easyrdf/issues/87
     */
    protected function unescapeString($str)
    {
        return $this->unescape($str, true);
    }

    /**
     * Decodes the escape sequences of an IRI: only \u and \U (UCHAR) are
     * allowed there.
     *
     * @param string $iri an encoded IRI
     *
     * @return string the decoded IRI
     *
     * @throws Exception for an invalid escape sequence
     */
    protected function unescapeIri($iri)
    {
        return $this->unescape($iri, false);
    }

    /**
     * Creates the exception for an invalid escape sequence.
     */
    protected function escapeError(string $message): Exception
    {
        return new Exception($message, $this->statementLine);
    }

    /**
     * Decodes all escape sequences in a single pass, so that a decoded
     * character is never decoded again, e.g. "\\u0041" is "\u0041", not "\A".
     */
    private function unescape(string $str, bool $withStringEscapes): string
    {
        if (!str_contains($str, '\\')) {
            return $str;
        }

        return preg_replace_callback(
            // (.[\x80-\xBF]*) takes a whole UTF-8 character for the error message
            '/\\\\(?:u([0-9A-Fa-f]{4})|U([0-9A-Fa-f]{8})|(.[\x80-\xBF]*|))/s',
            function (array $match) use ($withStringEscapes): string {
                $hex = $match[1] ?? $match[2];
                if (null !== $hex) {
                    // Unicode scalar values only: no surrogates, nothing above U+10FFFF
                    $codePoint = (int) hexdec($hex);
                    if ($codePoint > 0x10FFFF || ($codePoint >= 0xD800 && $codePoint <= 0xDFFF)) {
                        throw $this->escapeError("invalid code point in escape sequence: {$match[0]}");
                    }

                    return mb_chr($codePoint, 'UTF-8');
                }

                if ($withStringEscapes && isset(self::STRING_ESCAPES[$match[3]])) {
                    return self::STRING_ESCAPES[$match[3]];
                }

                throw $this->escapeError("invalid escape sequence: {$match[0]}");
            },
            $str,
            -1,
            $count,
            \PREG_UNMATCHED_AS_NULL
        );
    }

    /**
     * @ignore
     */
    protected function parseNtriplesSubject($sub, $lineNum)
    {
        if (preg_match('/<([^<>]+)>/', $sub, $matches)) {
            return $this->unescapeIri($matches[1]);
        } elseif (preg_match('/_:([A-Za-z0-9]*)/', $sub, $matches)) {
            if (empty($matches[1])) {
                return $this->graph->newBNodeId();
            } else {
                return $this->remapBnode($matches[1]);
            }
        } else {
            throw new Exception("Failed to parse subject: $sub", $lineNum);
        }
    }

    /**
     * @ignore
     */
    protected function parseNtriplesObject($obj, $lineNum)
    {
        if (preg_match('/"(.+)"\^\^<([^<>]+)>/', $obj, $matches)) {
            return [
                'type' => 'literal',
                'value' => $this->unescapeString($matches[1]),
                'datatype' => $this->unescapeIri($matches[2]),
            ];
        } elseif (preg_match('/"(.+)"@([\w\-]+)/', $obj, $matches)) {
            return [
                'type' => 'literal',
                'value' => $this->unescapeString($matches[1]),
                'lang' => $matches[2],
            ];
        } elseif (preg_match('/"(.*)"/', $obj, $matches)) {
            return ['type' => 'literal', 'value' => $this->unescapeString($matches[1])];
        } elseif (preg_match('/<([^<>]+)>/', $obj, $matches)) {
            return ['type' => 'uri', 'value' => $this->unescapeIri($matches[1])];
        } elseif (preg_match('/_:([A-Za-z0-9]*)/', $obj, $matches)) {
            if (empty($matches[1])) {
                return [
                    'type' => 'bnode',
                    'value' => $this->graph->newBNodeId(),
                ];
            } else {
                return [
                    'type' => 'bnode',
                    'value' => $this->remapBnode($matches[1]),
                ];
            }
        } else {
            throw new Exception("Failed to parse object: $obj", $lineNum);
        }
    }

    /**
     * Parse an N-Triples document into an EasyRdf\Graph
     *
     * @param Graph  $graph   the graph to load the data into
     * @param string $data    the RDF document data
     * @param string $format  the format of the input data
     * @param string $baseUri the base URI of the data being parsed
     *
     * @return int The number of triples added to the graph
     *
     * @throws Exception
     * @throws \EasyRdf\Exception
     */
    public function parse($graph, $data, $format, $baseUri)
    {
        parent::checkParseParams($graph, $data, $format, $baseUri);

        if ('ntriples' != $format) {
            throw new \EasyRdf\Exception("EasyRdf\\Parser\\Ntriples does not support: $format");
        }

        $lines = preg_split('/\x0D?\x0A/', (string) $data);
        foreach ($lines as $index => $line) {
            $this->statementLine = $lineNum = $index + 1;
            if (preg_match('/^\s*#/', $line)) {
                // Comment
                continue;
            } elseif (preg_match('/^\s*(.+?)\s+<([^<>]+?)>\s+(.+?)\s*\.\s*$/', $line, $matches)) {
                $this->addTriple(
                    $this->parseNtriplesSubject($matches[1], $lineNum),
                    $this->unescapeIri($matches[2]),
                    $this->parseNtriplesObject($matches[3], $lineNum)
                );
            } elseif (preg_match('/^\s*$/', $line)) {
                // Blank line
                continue;
            } else {
                throw new Exception('Failed to parse statement', $lineNum);
            }
        }

        return $this->tripleCount;
    }
}

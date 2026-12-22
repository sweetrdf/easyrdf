<?php

namespace EasyRdf\Serialiser;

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
use EasyRdf\Exception;
use EasyRdf\Graph;
use EasyRdf\Serialiser;
use rdfHelpers\NtriplesUtil;

/**
 * Class to serialise an EasyRdf\Graph to N-Triples
 * with no external dependencies.
 *
 * @copyright  Copyright (c) 2009-2020 Nicholas J Humfrey
 * @license    https://www.opensource.org/licenses/bsd-license.php
 */
class Ntriples extends Serialiser
{
    /**
     * Encloses an IRI in angle brackets; characters not allowed in an IRIREF
     * are written as \uXXXX, all others, including non-ASCII characters, are
     * kept as they are.
     *
     * @see https://www.w3.org/TR/n-triples/#grammar-production-IRIREF
     * @see https://github.com/sweetrdf/easyrdf/issues/41
     */
    protected function serialiseIri(string $iri): string
    {
        return '<'.NtriplesUtil::escapeIri($iri).'>';
    }

    /**
     * @ignore
     */
    protected function serialiseResource($res)
    {
        if ('_:' == substr($res, 0, 2)) {
            return $res;
        }

        return $this->serialiseIri($res);
    }

    /**
     * Serialise an RDF value into N-Triples
     *
     * The value can either be an array in RDF/PHP form, or
     * an EasyRdf\Literal or EasyRdf\Resource object.
     *
     * @param array|object $value An associative array or an object
     *
     * @return string The RDF value serialised to N-Triples
     *
     * @throws Exception
     */
    public function serialiseValue($value)
    {
        if (\is_object($value)) {
            $value = $value->toRdfPhp();
        }

        if ('uri' == $value['type'] || 'bnode' == $value['type']) {
            return $this->serialiseResource($value['value']);
        } elseif ('literal' == $value['type']) {
            $escaped = NtriplesUtil::escapeLiteral($value['value']);
            if (isset($value['lang'])) {
                return '"'.$escaped.'"@'.$value['lang'];
            } elseif (isset($value['datatype'])) {
                return '"'.$escaped.'"^^'.$this->serialiseIri($value['datatype']);
            } else {
                return '"'.$escaped.'"';
            }
        } else {
            throw new Exception("Unable to serialise object of type '".$value['type']."' to ntriples: ");
        }
    }

    /**
     * Serialise an EasyRdf\Graph into N-Triples
     *
     * @param Graph  $graph  an EasyRdf\Graph object
     * @param string $format the name of the format to convert to
     *
     * @return string the RDF in the new desired format
     *
     * @throws Exception
     */
    public function serialise(Graph $graph, $format, array $options = [])
    {
        parent::checkSerialiseParams($format);

        if ('ntriples' == $format) {
            $nt = '';
            foreach ($graph->toRdfPhp() as $resource => $properties) {
                foreach ($properties as $property => $values) {
                    foreach ($values as $value) {
                        $nt .= $this->serialiseResource($resource).' ';
                        $nt .= $this->serialiseIri($property).' ';
                        $nt .= $this->serialiseValue($value)." .\n";
                    }
                }
            }

            return $nt;
        } else {
            throw new Exception(__CLASS__." does not support: $format");
        }
    }
}

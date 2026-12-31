<?php

namespace Tests\unit;

use Tests\ARC2_TestCase;

class ARC2_TurtleParserTest extends ARC2_TestCase
{
    public function testDatatypeSpanningTwoReads(): void
    {
        // Keep the closing '>' beyond the format probe and the first 8 KiB read.
        $datatype = 'http://example.org/'.str_repeat('x', 10000);
        $parser = $this->parse('<urn:s> <urn:p> "FOO"^^<'.$datatype.'> .');

        $this->assertSame([], $parser->getErrors());
        $triples = $parser->getTriples();
        $this->assertCount(1, $triples);
        $this->assertSame('FOO', $triples[0]['o']);
        $this->assertSame($datatype, $triples[0]['o_datatype']);
    }

    public function testMissingDatatypeAtEndOfInput(): void
    {
        $data = '<urn:s> <urn:p> "FOO"^^';
        $parser = $this->parse($data);

        $this->assertNotEmpty($parser->getErrors());
        $this->assertSame([], $parser->getTriples());
        $this->assertSame($data, $parser->getUnparsedCode());
    }

    public function testIncompleteDatatypeAfterLeadingWhitespace(): void
    {
        $tail = str_repeat(' ', 30).'<urn:s> <urn:p> "FOO"^^<urn:t';
        $parser = $this->parse('<urn:a> <urn:q> "ok" .'.$tail);

        $this->assertNotEmpty($parser->getErrors());
        $this->assertSame(['ok'], array_column($parser->getTriples(), 'o'));
        $this->assertSame($tail, $parser->getUnparsedCode());
    }

    private function parse(string $data): \ARC2_TurtleParser
    {
        $parser = \ARC2::getTurtleParser();
        set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
            throw new \ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            $parser->parseData($data);
        } finally {
            restore_error_handler();
        }

        return $parser;
    }
}

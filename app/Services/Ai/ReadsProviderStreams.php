<?php

namespace App\Services\Ai;

use Generator;
use Illuminate\Http\Client\Response;

/**
 * Reads server-sent events from a streamed provider response.
 *
 * Providers send newline-delimited "data:" frames; this keeps the parsing in
 * one place so both clients only map their own JSON shape to text.
 */
trait ReadsProviderStreams
{
    /**
     * Yield the JSON payload of every server-sent event.
     *
     * @return Generator<int, string>
     */
    protected function dataLines(Response $response): Generator
    {
        $body = $response->toPsrResponse()->getBody();
        $buffer = '';

        while (! $body->eof()) {
            $chunk = $body->read(2048);

            if ($chunk === '') {
                break;
            }

            $buffer .= $chunk;

            while (($position = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $position));
                $buffer = substr($buffer, $position + 1);

                if (! str_starts_with($line, 'data:')) {
                    continue;
                }

                $data = trim(substr($line, 5));

                if ($data === '' || $data === '[DONE]') {
                    continue;
                }

                yield $data;
            }
        }

        $data = trim($buffer);

        if (str_starts_with($data, 'data:')) {
            $data = trim(substr($data, 5));

            if ($data !== '' && $data !== '[DONE]') {
                yield $data;
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Fynn\Http\Client;

use Fynn\Core\EventLoop\EventLoop;
use Fynn\Promise\Promise;
use Fynn\Promise\Deferred;
use Fynn\Stream\Contract\StreamInterface;
use Fynn\Http\Parser\HttpParser;
use Fynn\Http\HttpException;
use Fynn\Network\NetworkException;

class PendingRequest
{
    private EventLoop $loop;
    private Request $request;
    private StreamInterface $stream;
    private HttpParser $parser;
    private Deferred $deferred;
    private string $buffer = '';
    private bool $timedOut = false;
    private ?string $timerId = null;
    
    public function __construct(EventLoop $loop, Request $request, StreamInterface $stream)
    {
        $this->loop = $loop;
        $this->request = $request;
        $this->stream = $stream;
        $this->parser = new HttpParser();
        $this->deferred = new Deferred($loop);
        
        $this->setupTimeout();
        $this->sendRequest();
        $this->startReading();
    }
    
    private function setupTimeout(): void
    {
        $timeout = $this->request->getTimeout();
        
        if ($timeout > 0) {
            $this->timerId = $this->loop->delay($timeout, function () {
                $this->timedOut = true;
                $this->stream->close();
                $this->deferred->reject(new HttpException(
                    'Request timeout: ' . $this->request->getUrl()
                ));
            });
        }
    }
    
    private function sendRequest(): void
    {
        $httpString = $this->request->toHttpString();
        
        $this->stream->write($httpString)->then(
            function () {
                // Request sent successfully
            },
            function (\Throwable $error) {
                $this->fail(new HttpException(
                    'Failed to send request: ' . $error->getMessage(),
                    0,
                    $error
                ));
            }
        );
    }
    
    private function startReading(): void
    {
        $this->stream->onData(function ($data) {
            if (!$this->timedOut) {
                $this->handleData($data);
            }
        });
        
        $this->stream->onClose(function () {
            if (!$this->timedOut && !$this->deferred->isResolved() && !$this->deferred->isRejected()) {
                $this->finalizeResponse();
            }
        });
    }
    
    private function handleData(string $data): void
    {
        $this->buffer .= $data;
        $this->parser->feed($data);
        
        if ($this->parser->isComplete()) {
            $this->finalizeResponse();
        }
    }
    
    private function finalizeResponse(): void
    {
        if ($this->timerId !== null) {
            $this->loop->cancelTimer($this->timerId);
            $this->timerId = null;
        }
        
        if ($this->deferred->isResolved() || $this->deferred->isRejected()) {
            return;
        }
        
        $statusCode = $this->parser->getStatusCode();
        
        if ($statusCode === 0) {
            $this->fail(new HttpException('Invalid response from server'));
            return;
        }
        
        $response = new Response(
            $statusCode,
            $this->parser->getStatusReason() ?: 'Unknown',
            $this->parser->getHeaders(),
            $this->parser->getBody(),
            $this->parser->getProtocolVersion() ?: '1.1'
        );
        
        $this->deferred->resolve($response);
    }
    
    private function fail(\Throwable $error): void
    {
        if ($this->timerId !== null) {
            $this->loop->cancelTimer($this->timerId);
            $this->timerId = null;
        }
        
        $this->stream->close();
        
        if (!$this->deferred->isResolved() && !$this->deferred->isRejected()) {
            $this->deferred->reject($error);
        }
    }
    
    public function getPromise(): Promise
    {
        return $this->deferred->promise();
    }
    
    public function cancel(): void
    {
        $this->fail(new HttpException('Request cancelled'));
    }
}
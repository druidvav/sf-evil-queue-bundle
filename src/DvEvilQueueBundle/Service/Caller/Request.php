<?php
namespace DvEvilQueueBundle\Service\Caller;

use RuntimeException;

class Request
{
    const PROTOCOL_XML_RPC = 'xmlrpc';
    const PROTOCOL_HTTP = 'http';
    const PROTOCOL_JSON_RPC = 'jsonrpc';

    protected $protocol;
    protected $url;
    protected $method;
    protected $requestParam;
    protected $requestTimeout = 30;
    protected $idSuffix;

    public static function fromArray(array $request): Request
    {
        if ($request['protocol'] == self::PROTOCOL_HTTP) {
            $protocol = self::PROTOCOL_HTTP;
        } else if ($request['protocol'] == self::PROTOCOL_JSON_RPC) {
            $protocol = self::PROTOCOL_JSON_RPC;
        } else {
            $protocol = self::PROTOCOL_XML_RPC;
        }
        $payload = ltrim($request['request_param'] ?? '', " \t\r\n");
        $firstCharacter = substr($payload, 0, 1);
        if ($firstCharacter === '[' || $firstCharacter === '{') {
            $requestParam = json_decode($payload, true);
        } else {
            $requestParam = @unserialize($payload, ['allowed_classes' => false]);
        }
        if (!is_array($requestParam)) {
            throw new RuntimeException('Invalid queue request parameters');
        }
        $object = new self($protocol, $request['url'], $request['method'], $requestParam);
        if (!empty($request['request_timeout'])) $object->setTimeout($request['request_timeout']);
        if ($object->isJsonRpc() && isset($request['comment'])
            && preg_match('/\Ajsonrpc_id_suffix=(.+)\z/s', $request['comment'], $matches)) {
            $object->setIdSuffix($matches[1]);
        }
        return $object;
    }

    public function __construct($protocol, $url, $method, array $param)
    {
        $this->protocol = $protocol;
        $this->url = $url;
        $this->method = $method;
        $this->requestParam = $param;
    }

    public function setTimeout($timeout)
    {
        $this->requestTimeout = $timeout;
    }

    public function setIdSuffix(?string $suffix): void
    {
        $this->idSuffix = $suffix;
    }

    public function getIdSuffix(): ?string
    {
        return $this->idSuffix;
    }

    public function isXmlRpc(): bool
    {
        return $this->protocol == self::PROTOCOL_XML_RPC;
    }

    public function isHttp(): bool
    {
        return $this->protocol == self::PROTOCOL_HTTP;
    }

    public function isJsonRpc(): bool
    {
        return $this->protocol == self::PROTOCOL_JSON_RPC;
    }

    public function getProtocol()
    {
        return $this->protocol;
    }

    public function getUrl()
    {
        return $this->url;
    }

    public function getMethod()
    {
        return $this->method;
    }

    public function getRequestParam(): array
    {
        return $this->isHttp() ? $this->requestParam : array_values($this->requestParam);
    }

    public function getRequestTimeout(): int
    {
        return $this->requestTimeout;
    }
}

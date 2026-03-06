<?php

namespace AnonEx;

use WebSocket\Client;

/**
 * WebSocket client for the AnonEx exchange.
 * Uses JSON-RPC 2.0 protocol.
 *
 * Usage:
 *   $ws = new AnonExWebSocket();
 *   $ws->connect();
 *   $ws->subscribeTicker('BTC/USDT');
 *   while ($msg = $ws->receive()) { print_r($msg); }
 */
class AnonExWebSocket
{
    private ?string $apiKey;
    private ?string $apiSecret;
    private string $wsUrl;
    private int $timeout;
    private ?Client $client = null;
    private int $msgId = 0;

    public function __construct(
        ?string $apiKey = null,
        ?string $apiSecret = null,
        string $wsUrl = 'wss://api.anonex.io',
        int $timeout = 60
    ) {
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
        $this->wsUrl = $wsUrl;
        $this->timeout = $timeout;
    }

    private function nextId(): int
    {
        return ++$this->msgId;
    }

    /** Connect to the WebSocket server */
    public function connect(): void
    {
        $this->client = new Client($this->wsUrl, [
            'timeout' => $this->timeout,
        ]);
    }

    /** Disconnect from the WebSocket server */
    public function disconnect(): void
    {
        if ($this->client) {
            $this->client->close();
            $this->client = null;
        }
    }

    /**
     * Send a JSON-RPC message.
     * @return int Message ID
     */
    public function send(string $method, array $params = []): int
    {
        $id = $this->nextId();
        $msg = json_encode(['method' => $method, 'params' => (object)$params, 'id' => $id]);
        $this->client->text($msg);
        return $id;
    }

    /**
     * Receive a message from the WebSocket.
     * @return array|null Decoded JSON message, or null on timeout/close
     */
    public function receive(): ?array
    {
        try {
            $msg = $this->client->receive();
            if ($msg === null) return null;
            return json_decode((string)$msg, true);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Send a message and wait for the response.
     * @return array Response data
     */
    public function sendAndReceive(string $method, array $params = []): array
    {
        $id = $this->send($method, $params);
        while (true) {
            $response = $this->receive();
            if ($response === null) {
                throw new AnonExException('Connection closed while waiting for response');
            }
            if (isset($response['id']) && $response['id'] === $id) {
                return $response;
            }
        }
    }

    // ========================
    //  Public Methods
    // ========================

    public function ping(): int { return $this->send('ping'); }
    public function subscribeTicker(string $symbol): int { return $this->send('subscribeTicker', ['symbol' => $symbol]); }
    public function subscribeOnlyTickers(array $symbols): int { return $this->send('subscribeOnlyTickers', ['symbols' => $symbols]); }
    public function unsubscribeTicker(string $symbol): int { return $this->send('unsubscribeTicker', ['symbol' => $symbol]); }
    public function subscribeOrderbook(string $symbol, int $limit = 100): int { return $this->send('subscribeOrderbook', ['symbol' => $symbol, 'limit' => $limit]); }
    public function unsubscribeOrderbook(string $symbol): int { return $this->send('unsubscribeOrderbook', ['symbol' => $symbol]); }
    public function subscribeTrades(string $symbol): int { return $this->send('subscribeTrades', ['symbol' => $symbol]); }
    public function unsubscribeTrades(string $symbol): int { return $this->send('unsubscribeTrades', ['symbol' => $symbol]); }
    public function subscribeCandles(string $symbol, int $period = 5): int { return $this->send('subscribeCandles', ['symbol' => $symbol, 'period' => $period]); }
    public function unsubscribeCandles(string $symbol, int $period = 5): int { return $this->send('unsubscribeCandles', ['symbol' => $symbol, 'period' => $period]); }
    public function getAsset(string $ticker): int { return $this->send('getAsset', ['ticker' => $ticker]); }
    public function getAssets(): int { return $this->send('getAssets'); }
    public function getMarket(string $symbol): int { return $this->send('getMarket', ['symbol' => $symbol]); }
    public function getMarkets(): int { return $this->send('getMarkets'); }

    // ========================
    //  Authenticated Methods
    // ========================

    /** Authenticate the WebSocket connection */
    public function login(): array
    {
        if (!$this->apiKey || !$this->apiSecret) {
            throw new AnonExException('API key and secret required for login');
        }
        return $this->sendAndReceive('login', [
            'algo' => 'BASIC',
            'pKey' => $this->apiKey,
            'sKey' => $this->apiSecret,
        ]);
    }

    public function getTradingBalance(): int { return $this->send('getTradingBalance'); }
    public function getBalanceValues(): int { return $this->send('getBalanceValues'); }
    public function subscribeReports(): int { return $this->send('subscribeReports'); }
    public function subscribeSubAccountReports(): int { return $this->send('subscribeSubAccountReports'); }
    public function subscribeBalances(): int { return $this->send('subscribeBalances'); }
    public function subscribeSubAccountBalances(): int { return $this->send('subscribeSubAccountBalances'); }
    public function subscribeTransfers(): int { return $this->send('subscribeTransfers'); }
    public function subscribeSubAccountTransfers(): int { return $this->send('subscribeSubAccountTransfers'); }
    public function newOrder(array $params): int { return $this->send('newOrder', $params); }
    public function newTriggerOrder(array $params): int { return $this->send('newTriggerOrder', $params); }
    public function cancelOrder(string $id, string $type = 'standard'): int { return $this->send('cancelOrder', ['id' => $id, 'type' => $type]); }
    public function getOrders(array $params = []): int { return $this->send('getOrders', $params); }
    public function getWsTrades(array $params = []): int { return $this->send('getTrades', $params); }
}

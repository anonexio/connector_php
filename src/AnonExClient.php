<?php

namespace AnonEx;

/**
 * REST client for the AnonEx cryptocurrency exchange API.
 *
 * Supports HMAC-SHA256 (default) and Basic Auth authentication.
 *
 * Usage:
 *   $client = new AnonExClient();
 *   $markets = $client->getMarketList();
 *
 *   $client = new AnonExClient('api_key', 'api_secret');
 *   $balances = $client->getBalances();
 */
class AnonExClient
{
    private ?string $apiKey;
    private ?string $apiSecret;
    private string $baseUrl;
    private string $authMethod;
    private int $timeout;

    public function __construct(
        ?string $apiKey = null,
        ?string $apiSecret = null,
        string $baseUrl = 'https://api.anonex.io',
        string $authMethod = 'hmac',
        int $timeout = 30
    ) {
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->authMethod = $authMethod;
        $this->timeout = $timeout;
    }

    private function signRequest(string $url, string $body = ''): array
    {
        $nonce = (string)(microtime(true) * 1000) . bin2hex(random_bytes(4));
        $message = $this->apiKey . $url . $body . $nonce;
        $signature = hash_hmac('sha256', $message, $this->apiSecret);
        return [
            'x-api-key: ' . $this->apiKey,
            'x-api-nonce: ' . $nonce,
            'x-api-sign: ' . $signature,
        ];
    }

    private function getAuthHeaders(string $url, string $body = ''): array
    {
        if (!$this->apiKey || !$this->apiSecret) {
            throw new AnonExException('API key and secret are required');
        }
        if ($this->authMethod === 'basic') {
            return ['Authorization: Basic ' . base64_encode($this->apiKey . ':' . $this->apiSecret)];
        }
        return $this->signRequest($url, $body);
    }

    /**
     * @return mixed
     * @throws AnonExException
     */
    private function request(string $method, string $path, ?array $params = null, ?array $data = null, bool $auth = false)
    {
        $url = $this->baseUrl . $path;
        if ($params) {
            $params = array_filter($params, fn($v) => $v !== null);
            if ($params) {
                $url .= '?' . http_build_query($params);
            }
        }

        $bodyStr = $data ? json_encode($data) : '';

        $headers = ['Content-Type: application/json'];
        if ($auth) {
            $headers = array_merge($headers, $this->getAuthHeaders($url, $bodyStr));
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CUSTOMREQUEST => $method,
        ]);

        if ($data && $method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $bodyStr);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new AnonExException('Connection error: ' . $error);
        }

        $result = json_decode($response, true);
        if ($result === null && json_last_error() !== JSON_ERROR_NONE) {
            return $response;
        }

        if (is_array($result) && isset($result['error'])) {
            throw new AnonExException(
                $result['error']['message'] ?? 'Unknown error',
                $result['error']['code'] ?? null,
                $result['error']['description'] ?? null
            );
        }

        return $result;
    }

    private function get(string $path, ?array $params = null, bool $auth = false) { return $this->request('GET', $path, $params, null, $auth); }
    private function post(string $path, ?array $data = null, bool $auth = false) { return $this->request('POST', $path, null, $data, $auth); }

    // ========================
    //  Public Endpoints
    // ========================

    public function getInfo(): array { return $this->get('/api/v2/info'); }
    public function getTime(): array { return $this->get('/api/v2/time'); }
    public function getSummary(): array { return $this->get('/api/v2/summary'); }

    // Assets
    public function getAssets(array $params = []): array { return $this->get('/api/v2/asset/getlist', $params); }
    public function getAssetInfo(array $params = []): array { return $this->get('/api/v2/asset/info', $params); }
    public function getAssetChart(string $ticker, array $params = []): array { return $this->get("/api/v2/asset/getsimplechart/{$ticker}", $params); }

    // Markets
    public function getMarketList(): array { return $this->get('/api/v2/market/getlist'); }
    public function getMarketListFull(): array { return $this->get('/api/v2/market/listfull'); }
    public function getMarketsPaginated(array $params = []): array { return $this->get('/api/v2/market/list', $params); }
    public function getMarketInfo(array $params = []): array { return $this->get('/api/v2/market/info', $params); }
    public function getCandles(array $params = []): array { return $this->get('/api/v2/market/candles', $params); }
    public function getMarketOrderbook(array $params = []): array { return $this->get('/api/v2/market/orderbook', $params); }
    public function getMarketTrades(array $params = []): array { return $this->get('/api/v2/market/trades', $params); }
    public function getMarkets(array $params = []): array { return $this->get('/api/v2/markets', $params); }
    public function getPairs(): array { return $this->get('/api/v2/pairs'); }
    public function getTicker(string $symbol): array { return $this->get("/api/v2/ticker/{$symbol}"); }
    public function getTickers(): array { return $this->get('/api/v2/tickers'); }
    public function getOrderbook(array $params = []): array { return $this->get('/api/v2/orderbook', $params); }
    public function getOrderSnapshot(array $params = []): array { return $this->get('/api/v2/orders/snapshot', $params); }
    public function getTrades(array $params = []): array { return $this->get('/api/v2/trades', $params); }

    // Pools
    public function getPoolList(): array { return $this->get('/api/v2/pool/getlist'); }
    public function getPoolListFull(): array { return $this->get('/api/v2/pool/listfull'); }
    public function getPoolsPaginated(array $params = []): array { return $this->get('/api/v2/pool/list', $params); }
    public function getPoolInfo(array $params = []): array { return $this->get('/api/v2/pool/info', $params); }
    public function getPoolTrades(array $params = []): array { return $this->get('/api/v2/pool/trades', $params); }
    public function getPoolTickers(): array { return $this->get('/api/v2/pooltickers'); }
    public function getPoolTicker(string $symbol): array { return $this->get("/api/v2/poolticker/{$symbol}"); }

    // Misc
    public function getAccountByAddress(string $address): array { return $this->get("/api/v2/getaccountbyaddress/{$address}"); }

    // ========================
    //  Private Endpoints
    // ========================

    public function getBalances(array $params = []): array { return $this->get('/api/v2/balances', $params, true); }
    public function getTradingFees(): array { return $this->get('/api/v2/tradingfees', null, true); }
    public function getDepositAddress(string $ticker): array { return $this->get("/api/v2/getdepositaddress/{$ticker}", null, true); }
    public function getDeposits(array $params = []): array { return $this->get('/api/v2/getdeposits', $params, true); }
    public function getWithdrawals(array $params = []): array { return $this->get('/api/v2/getwithdrawals', $params, true); }
    public function createWithdrawal(array $data): array { return $this->post('/api/v2/createwithdrawal', $data, true); }
    public function getTransfers(array $params = []): array { return $this->get('/api/v2/gettransfers', $params, true); }
    public function createTransfer(array $data): array { return $this->post('/api/v2/createtransfer', $data, true); }
    public function findTransaction(string $transferId): array { return $this->get("/api/v2/findtransaction/{$transferId}", null, true); }
    public function createOrder(array $data): array { return $this->post('/api/v2/createorder', $data, true); }
    public function createTriggerOrder(array $data): array { return $this->post('/api/v2/createtriggerorder', $data, true); }
    public function cancelOrder(array $data): array { return $this->post('/api/v2/cancelorder', $data, true); }
    public function cancelAllOrders(array $data): array { return $this->post('/api/v2/cancelallorders', $data, true); }
    public function getOrder(string $orderId): array { return $this->get("/api/v2/getorder/{$orderId}", null, true); }
    public function getOrderWithTrades(string $orderId): array { return $this->get("/api/v2/getorderwithtrades/{$orderId}", null, true); }
    public function getAccountOrders(array $params = []): array { return $this->get('/api/v2/account/orders', $params, true); }
    public function getOrders(array $params = []): array { return $this->get('/api/v2/getorders', $params, true); }
    public function getPoolLiquidity(array $params = []): array { return $this->get('/api/v2/account/pliquidity', $params, true); }
    public function getAccountTrades(array $params = []): array { return $this->get('/api/v2/account/trades', $params, true); }
    public function getMyTrades(array $params = []): array { return $this->get('/api/v2/gettrades', $params, true); }
    public function getTradesSince(array $params = []): array { return $this->get('/api/v2/gettradessince', $params, true); }
    public function getMyPoolTrades(array $params = []): array { return $this->get('/api/v2/getpooltrades', $params, true); }
    public function getPoolTradesSince(array $params = []): array { return $this->get('/api/v2/getpooltradessince', $params, true); }
}

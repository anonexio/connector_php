# AnonEx PHP Connector

Official PHP client for the AnonEx cryptocurrency exchange API.

## Installation

```bash
composer install
```

Requires PHP 7.4+ with cURL extension.

## Quick Start

```php
use AnonEx\AnonExClient;

// Public data
$client = new AnonExClient();
$markets = $client->getMarketList();
$ticker = $client->getTicker('BTC_USDT');

// Authenticated
$client = new AnonExClient('YOUR_KEY', 'YOUR_SECRET');
$balances = $client->getBalances();
```

## Authentication

```php
// HMAC-SHA256 (default, recommended)
$client = new AnonExClient('key', 'secret', 'https://api.anonex.io', 'hmac');

// Basic Auth
$client = new AnonExClient('key', 'secret', 'https://api.anonex.io', 'basic');
```

## REST API

### Public Endpoints

```php
$client->getInfo();                                    // Exchange info
$client->getTime();                                    // Server time
$client->getSummary();                                 // Market summary
$client->getAssets(['limit' => 50, 'search' => 'btc']); // List assets
$client->getAssetInfo(['ticker' => 'BTC']);             // Asset info
$client->getAssetChart('BTC', ['interval' => '1D']);    // Price chart
$client->getMarketList();                              // Markets (simple)
$client->getMarketListFull();                          // Markets (full)
$client->getMarketsPaginated(['base' => 'USDT']);      // Paginated markets
$client->getMarketInfo(['symbol' => 'BTC/USDT']);      // Market info
$client->getCandles(['symbol' => 'BTC/USDT', 'resolution' => 60]);
$client->getMarketOrderbook(['symbol' => 'BTC/USDT']);
$client->getMarketTrades(['symbol' => 'BTC/USDT']);
$client->getMarkets(['type' => 'spot']);
$client->getPairs();
$client->getTicker('BTC_USDT');
$client->getTickers();
$client->getOrderbook(['ticker_id' => 'BTC_USDT']);
$client->getPoolList();
$client->getPoolInfo(['symbol' => 'BTC/USDT']);
$client->getPoolTrades(['symbol' => 'BTC/USDT']);
$client->getPoolTickers();
$client->getAccountByAddress('ADDRESS');
```

### Private Endpoints

```php
$client->getBalances(['tickerlist' => 'BTC,ETH']);
$client->getTradingFees();
$client->getDepositAddress('BTC');
$client->getDeposits(['ticker' => 'BTC', 'limit' => 50]);
$client->getWithdrawals(['limit' => 50]);
$client->createWithdrawal(['ticker' => 'BTC', 'address' => 'bc1q...', 'quantity' => '0.01']);
$client->getTransfers(['ticker' => 'USDT']);
$client->createTransfer(['ticker' => 'USDT', 'accountid' => 'user@email.com', 'quantity' => '100']);
$client->findTransaction('TX_ID');
$client->createOrder(['symbol' => 'BTC/USDT', 'side' => 'buy', 'type' => 'limit', 'quantity' => '0.001', 'price' => '50000']);
$client->cancelOrder(['id' => 'ORDER_ID']);
$client->cancelAllOrders(['symbol' => 'BTC/USDT', 'side' => 'all']);
$client->getOrder('ORDER_ID');
$client->getOrderWithTrades('ORDER_ID');
$client->getAccountOrders(['symbol' => 'BTC/USDT', 'status' => 'active']);
$client->getAccountTrades(['symbol' => 'BTC/USDT']);
$client->getPoolLiquidity(['symbol' => 'BTC/USDT']);
```

## WebSocket API

```php
use AnonEx\AnonExWebSocket;

$ws = new AnonExWebSocket();
$ws->connect();
$ws->subscribeTicker('BTC/USDT');

while ($msg = $ws->receive()) {
    $method = $msg['method'] ?? '';
    if ($method === 'ticker') {
        echo "Ticker: " . json_encode($msg['params']) . "\n";
    }
}
```

### Authenticated WebSocket

```php
$ws = new AnonExWebSocket('API_KEY', 'API_SECRET');
$ws->connect();
$loginResponse = $ws->login();

$ws->subscribeReports();
$ws->subscribeBalances();

$ws->newOrder([
    'symbol' => 'BTC/USDT', 'side' => 'buy', 'type' => 'limit',
    'quantity' => '0.001', 'price' => '50000',
]);

while ($msg = $ws->receive()) {
    echo json_encode($msg) . "\n";
}
```

### WebSocket Methods

| Method | Auth | Description |
|--------|------|-------------|
| `ping()` | No | Heartbeat |
| `subscribeTicker($symbol)` | No | Ticker updates |
| `subscribeOnlyTickers($symbols)` | No | Subscribe specific tickers |
| `unsubscribeTicker($symbol)` | No | Stop ticker |
| `subscribeOrderbook($symbol, $limit)` | No | Orderbook updates |
| `subscribeTrades($symbol)` | No | Trade updates |
| `subscribeCandles($symbol, $period)` | No | Candle updates |
| `getAsset($ticker)` | No | Asset info |
| `getAssets()` | No | All assets |
| `getMarket($symbol)` | No | Market info |
| `getMarkets()` | No | All markets |
| `login()` | Yes | Authenticate |
| `getTradingBalance()` | Yes | Balances |
| `subscribeReports()` | Yes | Order reports |
| `subscribeBalances()` | Yes | Balance updates |
| `subscribeTransfers()` | Yes | Transfer updates |
| `newOrder($params)` | Yes | Place order |
| `cancelOrder($id, $type)` | Yes | Cancel order |
| `getOrders($params)` | Yes | Active orders |

## Error Handling

```php
use AnonEx\AnonExException;

try {
    $order = $client->createOrder([...]);
} catch (AnonExException $e) {
    echo "Error: {$e->getMessage()} (code: {$e->errorCode})\n";
    echo "Description: {$e->description}\n";
}
```

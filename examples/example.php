<?php

require_once __DIR__ . '/../vendor/autoload.php';

use AnonEx\AnonExClient;
use AnonEx\AnonExWebSocket;

// ========================================
//  Public REST API
// ========================================

$client = new AnonExClient();

$info = $client->getInfo();
echo "Exchange: {$info['name']}\n";

$time = $client->getTime();
echo "Server time: {$time['serverTime']}\n";

$assets = $client->getAssets(['limit' => 10]);
echo "Assets: " . count($assets) . " returned\n";

$btc = $client->getAssetInfo(['ticker' => 'BTC']);
echo "BTC: {$btc['name']}\n";

$markets = $client->getMarketList();
echo "Markets: " . count($markets) . "\n";

$ticker = $client->getTicker('BTC_USDT');
echo "BTC/USDT bid={$ticker['bid']}, ask={$ticker['ask']}\n";

$ob = $client->getMarketOrderbook(['symbol' => 'BTC/USDT', 'limit' => 5]);
echo "Orderbook: " . count($ob['bids'] ?? []) . " bids\n";

// ========================================
//  Authenticated REST API
// ========================================

// $authClient = new AnonExClient('YOUR_API_KEY', 'YOUR_API_SECRET');
// $balances = $authClient->getBalances(['tickerlist' => 'BTC,ETH']);
// $fees = $authClient->getTradingFees();
// $order = $authClient->createOrder([
//     'symbol' => 'BTC/USDT', 'side' => 'buy', 'type' => 'limit',
//     'quantity' => '0.001', 'price' => '50000',
// ]);
// $result = $authClient->cancelOrder(['id' => 'ORDER_ID']);

// ========================================
//  WebSocket
// ========================================

// $ws = new AnonExWebSocket();
// $ws->connect();
// $ws->subscribeTicker('BTC/USDT');
// while ($msg = $ws->receive()) {
//     print_r($msg);
// }

// Authenticated WebSocket
// $ws = new AnonExWebSocket('YOUR_API_KEY', 'YOUR_API_SECRET');
// $ws->connect();
// $loginResponse = $ws->login();
// $ws->subscribeReports();
// $ws->newOrder([
//     'symbol' => 'BTC/USDT', 'side' => 'buy', 'type' => 'limit',
//     'quantity' => '0.001', 'price' => '50000',
// ]);

echo "\nExamples complete.\n";

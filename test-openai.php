<?php
require __DIR__ . '/api/helpers.php';
$config = require __DIR__ . '/api/config/config.php';

echo "<h1>Testing OpenAI Integration</h1>";
echo "<p>Testing with content: 'Closed 2 deals this week but CAC feels too high. Thinking about switching ad platforms. Should I double down on referrals instead?'</p>";

$analysis = analyzeNote("Closed 2 deals this week but CAC feels too high. Thinking about switching ad platforms. Should I double down on referrals instead?", $config);

echo "<h2>Analysis Result:</h2>";
echo "<pre>";
print_r($analysis);
echo "</pre>";

echo "<h2>Config:</h2>";
echo "<pre>";
print_r([
    'provider' => $config['ai']['provider'],
    'has_api_key' => !empty($config['ai']['openai_api_key'])
]);
echo "</pre>";

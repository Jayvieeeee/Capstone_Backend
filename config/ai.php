<?php

require_once __DIR__ . '/bootstrap.php';

return [
    'url' => appEnv('STEVIACHAT_API_URL', 'https://stevia-chatbot-bpba.vercel.app/api/chat'),
    'api_key' => appEnv('STEVIACHAT_API_KEY', ''),
    'connect_timeout' => (int) appEnv('STEVIACHAT_CONNECT_TIMEOUT', '5'),
    'timeout' => (int) appEnv('STEVIACHAT_TIMEOUT', '20'),
];
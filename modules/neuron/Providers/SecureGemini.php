<?php

namespace PerfexChat\Neuron\Providers;

use GuzzleHttp\Client;
use NeuronAI\Chat\Messages\Message;
use NeuronAI\Providers\Gemini\Gemini;
use NeuronAI\Providers\HttpClientOptions;

/**
 * Google Gemini Provider with environment-aware SSL verification and automatic model fallback.
 * Built for Q4 by Alaga Michael.
 */
class SecureGemini extends Gemini
{
    public function __construct(
        string $key,
        string $model = 'gemini-3.8-flash',
        array $parameters = [],
        ?HttpClientOptions $httpOptions = null
    ) {
        $model = trim($model ?: 'gemini-3.8-flash');
        if (str_starts_with($model, 'gpt-') || str_starts_with($model, 'o1') || str_starts_with($model, 'o3')) {
            $model = 'gemini-3.8-flash';
        }

        parent::__construct($key, $model, $parameters, $httpOptions);

        $verify_ssl = (defined('ENVIRONMENT') && ENVIRONMENT === 'production');

        $config = [
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $this->key,
            ],
            'verify' => $verify_ssl,
            'timeout' => 45,
        ];

        if ($this->httpOptions instanceof HttpClientOptions) {
            $config = $this->mergeHttpOptions($config, $this->httpOptions);
        }

        $this->client = new Client($config);
    }

    public function chat(array $messages): Message
    {
        $candidates = array_values(array_unique([
            $this->model,
            'gemini-3.8-flash',
            'gemini-2.5-flash',
            'gemini-2.0-flash',
        ]));

        $lastException = null;
        foreach ($candidates as $candidateModel) {
            $this->model = $candidateModel;
            try {
                return $this->chatAsync($messages)->wait();
            } catch (\Throwable $e) {
                $lastException = $e;
                if (strpos($e->getMessage(), '404') !== false || strpos($e->getMessage(), 'NOT_FOUND') !== false) {
                    continue;
                }
                throw $e;
            }
        }

        throw $lastException ?? new \RuntimeException('Gemini chat request failed.');
    }
}


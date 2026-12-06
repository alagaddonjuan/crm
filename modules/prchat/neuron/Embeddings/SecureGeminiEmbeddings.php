<?php

namespace PerfexChat\Neuron\Embeddings;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;
use NeuronAI\RAG\Document;
use NeuronAI\RAG\Embeddings\AbstractEmbeddingsProvider;

/**
 * Google Gemini Embeddings Provider with environment-aware SSL verification.
 * Built for Q4 by Alaga Michael.
 */
class SecureGeminiEmbeddings extends AbstractEmbeddingsProvider
{
    protected Client $client;
    protected string $baseUri = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct(
        protected string $apiKey,
        protected string $model = 'gemini-embedding-001',
        protected array $config = []
    ) {
        $verify_ssl = (defined('ENVIRONMENT') && ENVIRONMENT === 'production');

        $this->client = new Client([
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'x-goog-api-key' => $this->apiKey,
            ],
            'verify' => $verify_ssl,
            'timeout' => 30,
        ]);
    }

    /**
     * Get candidate embedding models in priority order.
     */
    protected function getCandidateModels(): array
    {
        $primary = str_replace('models/', '', trim($this->model ?: 'gemini-embedding-001'));
        return array_values(array_unique([
            $primary,
            'gemini-embedding-001',
            'text-embedding-004',
        ]));
    }

    /**
     * Embed a single text string.
     */
    public function embedText(string $text): array
    {
        $payload = [
            'content' => [
                'parts' => [
                    ['text' => $text]
                ]
            ]
        ];

        if (!empty($this->config)) {
            $payload['embedding_config'] = $this->config;
        }

        $lastException = null;
        foreach ($this->getCandidateModels() as $modelName) {
            try {
                $url = rtrim($this->baseUri, '/') . "/{$modelName}:embedContent";
                $response = $this->client->post($url, [
                    RequestOptions::JSON => $payload,
                ]);

                $body = $response->getBody()->getContents();
                $data = json_decode($body, true);

                if (isset($data['embedding']['values'])) {
                    $this->model = $modelName;
                    return $data['embedding']['values'];
                }
            } catch (\Throwable $e) {
                $lastException = $e;
                // If 404 model not found, try next candidate model
                if (strpos($e->getMessage(), '404') !== false || strpos($e->getMessage(), 'NOT_FOUND') !== false) {
                    continue;
                }
                throw $e;
            }
        }

        throw new \RuntimeException(
            'Gemini embeddings API failed: ' . ($lastException ? $lastException->getMessage() : 'Invalid response')
        );
    }

    /**
     * Embed multiple texts at once (chunked into batches of 50).
     */
    public function embedTexts(array $texts): array
    {
        if (empty($texts)) {
            return [];
        }

        $allEmbeddings = [];
        $batches = array_chunk($texts, 50);

        foreach ($batches as $batch) {
            $batchResult = null;

            foreach ($this->getCandidateModels() as $modelName) {
                $fullModelPath = 'models/' . $modelName;
                $requests = [];
                foreach ($batch as $text) {
                    $requests[] = [
                        'model' => $fullModelPath,
                        'content' => [
                            'parts' => [
                                ['text' => $text]
                            ]
                        ]
                    ];
                }

                try {
                    $url = rtrim($this->baseUri, '/') . "/{$modelName}:batchEmbedContents";
                    $response = $this->client->post($url, [
                        RequestOptions::JSON => [
                            'requests' => $requests,
                        ],
                    ]);

                    $data = json_decode($response->getBody()->getContents(), true);
                    if (isset($data['embeddings']) && is_array($data['embeddings'])) {
                        $this->model = $modelName;
                        $batchResult = array_map(fn($item) => $item['values'], $data['embeddings']);
                        break;
                    }
                } catch (\Throwable $e) {
                    if (strpos($e->getMessage(), '404') !== false || strpos($e->getMessage(), 'NOT_FOUND') !== false) {
                        continue;
                    }
                    break;
                }
            }

            if ($batchResult !== null) {
                foreach ($batchResult as $emb) {
                    $allEmbeddings[] = $emb;
                }
            } else {
                foreach ($batch as $text) {
                    $allEmbeddings[] = $this->embedText($text);
                }
            }
        }

        return $allEmbeddings;
    }
}


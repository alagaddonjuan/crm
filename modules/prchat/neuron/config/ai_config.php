<?php

/**
 * AI Configuration
 * 
 * Centralized AI configuration for the chatbot module.
 * Built for Q4 by Alaga Michael.
 */

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Resolve the Google Gemini API key.
 *
 * Priority:
 * 1. chatbot-specific key (chatbot_gemini_api_key option)
 * 2. global gemini_api_key option as fallback
 *
 * @return string The API key, or empty string if none found.
 */
function chatbot_resolve_gemini_key(): string
{
    $chatbotKey = get_option('chatbot_gemini_api_key');
    if (!empty($chatbotKey)) {
        return $chatbotKey;
    }

    return get_option('gemini_api_key') ?: '';
}

/**
 * Resolve the OpenAI API key.
 * 
 * Priority:
 * 1. chatbot-specific key (chatbot_openai_api_key option)
 * 2. openai module key (openai_api_key option) as fallback
 *
 * @return string The API key, or empty string if none found.
 */
function chatbot_resolve_openai_key(): string
{
    $chatbotKey = get_option('chatbot_openai_api_key');
    if (!empty($chatbotKey)) {
        return $chatbotKey;
    }

    return get_option('openai_api_key') ?: '';
}

/**
 * Resolve the active API key based on provider.
 *
 * @param string|null $provider 'gemini' or 'openai'
 * @return string
 */
function chatbot_resolve_api_key(?string $provider = null): string
{
    if (empty($provider)) {
        $provider = get_option('chatbot_default_provider') ?: 'gemini';
    }

    if ($provider === 'gemini') {
        $key = chatbot_resolve_gemini_key();
        return !empty($key) ? $key : chatbot_resolve_openai_key();
    }

    $key = chatbot_resolve_openai_key();
    return !empty($key) ? $key : chatbot_resolve_gemini_key();
}

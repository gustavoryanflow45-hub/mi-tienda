<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * El asistente no puede responder: sin ANTHROPIC_API_KEY o la API de
 * Anthropic falló. Es un 503 (en /api, code http_error). El mensaje es
 * genérico a propósito: nunca lleva el cuerpo de la respuesta de Anthropic.
 */
class AssistantUnavailableException extends HttpException
{
    public function __construct()
    {
        parent::__construct(503, __('El asistente no está disponible en este momento. Inténtalo más tarde.'));
    }
}

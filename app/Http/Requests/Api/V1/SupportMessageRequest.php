<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Un mensaje para el asistente. El widget web valida con las mismas reglas
 * (fieldRules()). El usuario nunca viaja en el cuerpo: es el del token o la
 * sesión.
 */
class SupportMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return self::fieldRules();
    }

    public static function fieldRules(): array
    {
        return [
            'message' => ['required', 'string', 'max:'.config('assistant.max_message_length')],
            'conversation_id' => ['nullable', 'integer', 'min:1'],
            // Ficha que el cliente está viendo (contexto, opcional). No se
            // comprueba aquí: uno que no esté a la venta se ignora.
            'product_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('message'))) {
            $this->merge(['message' => trim($this->input('message'))]);
        }
    }
}

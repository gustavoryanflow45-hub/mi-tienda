<?php

namespace App\Services\Assistant\Tools;

use App\Models\User;

/**
 * Una herramienta que el modelo puede pedir. Solo lectura: ninguna mueve
 * dinero ni cambia un pedido.
 *
 * El usuario lo pasa SupportAssistant desde la sesión o el token: nunca sale
 * del input del modelo, que solo trae los parámetros de definition().
 */
interface AssistantTool
{
    /** Nombre que ve el modelo (snake_case, estable). */
    public function name(): string;

    /** Definición para el campo 'tools' de la API: name, description, input_schema. */
    public function definition(): array;

    /**
     * Ejecuta la herramienta. Devuelve el texto para el tool_result.
     *
     * @throws \InvalidArgumentException si el input no es válido (se devuelve al modelo como error)
     */
    public function handle(User $user, array $input): string;
}

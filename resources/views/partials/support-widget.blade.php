{{--
    Asistente de atención al cliente: botón flotante + panel de chat.
    Solo con sesión iniciada y con ANTHROPIC_API_KEY configurada. Habla con
    POST /support/messages (Shop\SupportController), que comparte servicio y
    límite con la API. Visible en cualquier ancho: debajo de xl sube por
    encima de la navegación móvil inferior (partials/header). Los mensajes se
    pintan con textContent: ni el texto del cliente ni el del modelo se
    interpretan como HTML. La conversación vive solo en esta página.
--}}
@auth
@if(app(\App\Services\Assistant\SupportAssistant::class)->available())
<style>
    #sw-toggle {
        position: fixed; right: 16px; bottom: 16px; z-index: 1040;
        width: 56px; height: 56px; border-radius: 50%; border: 0;
        box-shadow: 0 4px 14px rgb(0 0 0 / 25%);
    }
    #sw-panel {
        position: fixed; right: 16px; bottom: 84px; z-index: 1041;
        width: 360px; max-width: calc(100vw - 32px);
        height: 480px; max-height: calc(100vh - 120px);
        display: none; flex-direction: column;
        background: #fff; border-radius: .5rem; overflow: hidden;
        box-shadow: 0 8px 28px rgb(0 0 0 / 25%);
    }
    #sw-panel.sw-open { display: flex; }
    #sw-messages { flex: 1 1 auto; overflow-y: auto; padding: 12px; background: #f7f8fa; }
    .sw-msg { max-width: 85%; margin-bottom: 8px; padding: 8px 12px; border-radius: 12px; white-space: pre-wrap; word-wrap: break-word; font-size: 14px; }
    .sw-msg-user { margin-left: auto; background: var(--primary, #e62e04); color: #fff; }
    .sw-msg-assistant { margin-right: auto; background: #fff; border: 1px solid #e2e5ec; }
    .sw-msg-error { margin-right: auto; background: #fff3f3; border: 1px solid #f5c2c7; color: #842029; }
    #sw-form textarea { resize: none; }
    @media (max-width: 1199.98px) {
        #sw-toggle { bottom: 84px; }
        #sw-panel { bottom: 152px; max-height: calc(100vh - 170px); }
    }
</style>

<button type="button" id="sw-toggle" class="btn btn-primary" aria-controls="sw-panel" aria-expanded="false"
        aria-label="{{ __('Abrir el asistente de ayuda') }}" title="{{ __('¿Necesitas ayuda?') }}">
    <i class="las la-comments fs-24"></i>
</button>

<div id="sw-panel" role="dialog" aria-labelledby="sw-title">
    <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-primary text-white">
        <div>
            <div id="sw-title" class="fw-600">{{ __('Asistente de ayuda') }}</div>
            <small class="opacity-80">{{ __('Pedidos, pagos, envíos, devoluciones y tu cuenta') }}</small>
        </div>
        <button type="button" id="sw-close" class="btn btn-sm text-white" aria-label="{{ __('Cerrar') }}">
            <i class="las la-times fs-18"></i>
        </button>
    </div>

    <div id="sw-messages" aria-live="polite">
        <div class="sw-msg sw-msg-assistant">{{ __('Hola, soy el asistente de guStore. ¿En qué te ayudo? No escribas aquí contraseñas ni datos de tarjeta.') }}</div>
    </div>

    <form id="sw-form" class="border-top p-2 bg-white" autocomplete="off">
        <div class="d-flex">
            <label for="sw-input" class="sr-only">{{ __('Escribe tu pregunta') }}</label>
            <textarea id="sw-input" class="form-control form-control-sm mr-2" rows="2"
                      maxlength="{{ config('assistant.max_message_length') }}"
                      placeholder="{{ __('Escribe tu pregunta') }}"></textarea>
            <button type="submit" id="sw-send" class="btn btn-primary btn-sm" aria-label="{{ __('Enviar') }}">
                <i class="las la-paper-plane fs-18"></i>
            </button>
        </div>
        <div class="d-flex justify-content-between mt-1">
            <small id="sw-status" class="text-muted"></small>
            <button type="button" id="sw-new" class="btn btn-link btn-sm p-0">{{ __('Nueva conversación') }}</button>
        </div>
    </form>
</div>

<script>
(function () {
    var url      = @json(route('support.messages.store'));
    var csrf     = document.querySelector('meta[name="csrf-token"]').content;
    var greeting = @json(__('Hola, soy el asistente de guStore. ¿En qué te ayudo? No escribas aquí contraseñas ni datos de tarjeta.'));
    var texts    = {
        typing:    @json(__('Escribiendo…')),
        network:   @json(__('Error de red, inténtalo de nuevo')),
        remaining: @json(__('Te quedan :count mensajes en esta conversación')),
        ended:     @json(__('Esta conversación terminó. Empieza una nueva.')),
        escalated: @json(__('Una persona del equipo de soporte revisará tu caso. Si tienes otra consulta, empieza una nueva conversación.'))
    };

    var toggle   = document.getElementById('sw-toggle');
    var panel    = document.getElementById('sw-panel');
    var list     = document.getElementById('sw-messages');
    var form     = document.getElementById('sw-form');
    var input    = document.getElementById('sw-input');
    var send     = document.getElementById('sw-send');
    var status   = document.getElementById('sw-status');
    var conversationId = null;
    var busy = false;

    function open(show) {
        panel.classList.toggle('sw-open', show);
        toggle.setAttribute('aria-expanded', show ? 'true' : 'false');
        if (show) { input.focus(); }
    }

    function add(text, kind) {
        var div = document.createElement('div');
        div.className = 'sw-msg sw-msg-' + kind;
        div.textContent = text;
        list.appendChild(div);
        list.scrollTop = list.scrollHeight;
    }

    function reset() {
        conversationId = null;
        list.innerHTML = '';
        add(greeting, 'assistant');
        status.textContent = '';
        input.disabled = send.disabled = false;
    }

    toggle.addEventListener('click', function () { open(!panel.classList.contains('sw-open')); });
    document.getElementById('sw-close').addEventListener('click', function () { open(false); });
    document.getElementById('sw-new').addEventListener('click', reset);

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit ? form.requestSubmit() : send.click(); }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var message = input.value.trim();
        if (!message || busy) { return; }

        busy = true;
        send.disabled = true;
        add(message, 'user');
        input.value = '';
        status.textContent = texts.typing;

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            credentials: 'same-origin',
            body: JSON.stringify({ message: message, conversation_id: conversationId })
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) { return { ok: res.ok, code: res.status, data: data }; });
        }).then(function (r) {
            status.textContent = '';
            if (r.ok && r.data.status === 'success') {
                conversationId = r.data.conversation_id;
                add(r.data.reply, 'assistant');
                if (r.data.conversation_status === 'escalated') {
                    // Pasó a una persona: el asistente ya no responde aquí.
                    status.textContent = texts.escalated;
                    input.disabled = true;
                } else if (r.data.remaining_messages <= 0) {
                    status.textContent = texts.ended;
                    input.disabled = true;
                } else if (r.data.remaining_messages <= 5) {
                    status.textContent = texts.remaining.replace(':count', r.data.remaining_messages);
                }
                return;
            }
            // Conversación ajena/cerrada o en el tope: el siguiente mensaje empieza otra.
            if (r.code === 404 || (r.code === 422 && !r.data.errors)) { conversationId = null; }
            add(r.data.message || texts.network, 'error');
        }).catch(function () {
            status.textContent = '';
            add(texts.network, 'error');
        }).finally(function () {
            busy = false;
            if (!input.disabled) { send.disabled = false; input.focus(); }
        });
    });
})();
</script>
@endif
@endauth

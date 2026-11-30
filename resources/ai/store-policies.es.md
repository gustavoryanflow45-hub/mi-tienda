<!--
Texto público de políticas para el asistente (GetStorePolicyTool). Resume
las páginas de Términos, Devoluciones, Soporte y Privacidad del sitio
(resources/views/pages/policy.blade.php), que son las que tienen validez.
Cada sección empieza con "## [tema] Título"; los temas deben coincidir con
GetStorePolicyTool::TOPICS y con store-policies.en.md. Solo información
pública: nada de claves, configuración, correos internos ni rutas del panel
(lo comprueba tests/Feature/Assistant/SupportPolicyTextTest.php).
Si cambias una política del sitio, actualiza aquí y en la versión en inglés.
-->

## [orders] Pedidos y su seguimiento

- Un pedido queda confirmado solo cuando la pasarela de pago aprueba el cobro. Un pedido sin pagar es un checkout que no se completó y no genera ninguna entrega.
- Una vez pagado, el pedido avanza por estos pasos: pendiente (la tienda aún no lo acepta), confirmado (la tienda lo aceptó), en almacén (la tienda lo entregó al almacén de guStore), en camino (despachado) y entregado.
- El estado y la fecha de cada paso se ven en todo momento en «Mis pedidos», abriendo el detalle del pedido. Además, el cliente recibe un aviso en cada cambio de estado.
- Un pedido puede incluir productos de varias tiendas; cada tienda prepara los suyos.

## [payments] Pagos

- Los precios están en dólares de los Estados Unidos e incluyen el IVA de Ecuador cuando corresponde. Antes de pagar se muestra el desglose: subtotal, envío e impuestos.
- Los pagos se procesan con pasarelas autorizadas: PayPhone en Ecuador (tarjeta en la página de PayPhone o saldo de la app de PayPhone) y Stripe en el resto de países. La pasarela se elige según el país, y en el checkout se puede cambiar a la otra.
- guStore no almacena números de tarjeta ni códigos de seguridad: esos datos se escriben directamente en la pasarela.
- Un pago rechazado o pendiente no genera obligación de entrega. Si el cobro aparece en el banco y el pedido sigue sin pagar, o hay un cobro duplicado o no reconocido, hay que escribir a soporte: se atiende con prioridad.

## [shipping] Envíos y entregas

- El costo de envío lo fija cada tienda para cada producto y se muestra por separado antes de pagar.
- Los pedidos pagados pasan por el almacén de guStore, que los despacha y entrega.
- Los plazos de entrega son estimados y dependen de la tienda y del destino. El avance real se consulta en el detalle del pedido, en «Mis pedidos».
- Si el pedido figura como despachado y no llega en el plazo informado, hay que escribir a soporte. Si se confirma que se extravió en tránsito, el cliente tiene derecho al reenvío o al reembolso total, incluido el envío.

## [returns] Devoluciones, cambios y reembolsos

- Hay 30 días calendario desde la entrega para pedir una devolución. Esto no reemplaza la garantía legal de la Ley Orgánica de Defensa del Consumidor, que sigue vigente.
- El producto debe devolverse sin uso, en las mismas condiciones, con accesorios, manuales, empaques, etiquetas y sellos, y con el código del pedido. Estas condiciones no se exigen si llegó defectuoso, incompleto, dañado o distinto a lo comprado.
- No admiten devolución, salvo defecto: perecederos, ropa interior y artículos de higiene o cuidado personal con el sello abierto, productos hechos a medida o personalizados, y contenidos digitales, licencias o códigos ya entregados.
- Cómo pedirla: en «Mis pedidos», abrir el detalle del pedido y contactar a la tienda con el código del pedido, el producto y el motivo (con fotos si llegó dañado o equivocado). La tienda debe responder en un máximo de 48 horas hábiles e indicar cómo y a dónde enviarlo. No hay que enviar nada antes de esa confirmación.
- Envío de la devolución: si el producto llegó defectuoso, dañado, incompleto o distinto, lo paga la tienda y además se reintegra el envío original. Si es un cambio de opinión, el envío de retorno lo paga el cliente y el envío original no se reembolsa.
- Reembolso: dentro de los 10 días hábiles después de que la tienda reciba y revise el producto, por el mismo medio de pago (PayPhone o Stripe). El tiempo en verse en el estado de cuenta depende del banco.
- Cambios: se puede pedir otra talla, color o variante del mismo producto si hay stock; si no hay, se reembolsa.
- Si la tienda no responde en plazo o rechaza una devolución que cumple la política, hay que escribir a soporte: guStore interviene como mediador.

## [account] Tu cuenta

- Al crear la cuenta se envía un enlace para verificar el correo; el enlace vence a los 60 minutos y se puede pedir otro desde la página de verificación.
- Para recuperar la contraseña, usar «¿Olvidaste tu contraseña?» en el inicio de sesión: llega un enlace por correo que vence a los 60 minutos.
- El correo de la cuenta no se cambia desde la app; se cambia en la web.
- guStore nunca pide la contraseña, el código de seguridad de la tarjeta ni transferencias a cuentas personales. Un mensaje que lo pida no es de guStore: hay que reportarlo a soporte.

## [wallet] Billetera

- La billetera guarda un saldo en la cuenta. Se recarga con una transferencia en cripto (redes BEP20, TRC20 o ERC20) adjuntando el comprobante, y se retira a una cuenta bancaria.
- Toda recarga y todo retiro quedan pendientes hasta que el equipo de guStore los revisa. Un retiro descuenta el saldo al pedirlo; si se rechaza, el monto vuelve entero.
- Las solicitudes hechas desde la app tienen una comisión de red, que la app muestra antes de enviar.
- El saldo y el historial de movimientos se ven en «Billetera».

## [sellers] Vender en guStore

- Cualquiera puede registrar una tienda. La solicitud se revisa en un plazo de hasta 5 días hábiles y puede requerir documento de identidad, RUC u otra información. La decisión llega por correo y en el panel.
- Mientras la tienda esté pendiente o rechazada no se pueden publicar productos ni recibir pedidos.
- Las ventas se pagan a la tienda cuando el pedido está pagado y entregado: guStore descuenta su comisión y acredita el neto en la billetera, desde donde se retira. La comisión se muestra en el panel del vendedor.

## [support] Contacto y soporte

- Sobre un pedido en curso (envío, un producto que llegó mal, una devolución o un cambio), primero hay que escribir a la tienda desde el detalle del pedido en «Mis pedidos».
- Sobre la cuenta o la plataforma (acceso, verificación del correo, cobros no reconocidos, aprobación de una tienda o una tienda que no responde), hay que escribir a guStore.
- Canales: el correo soporte@gustore.com o el formulario de contacto del sitio. Los dos llegan al mismo equipo.
- Horario: de lunes a viernes, de 9:00 a 18:00, hora de Ecuador (UTC-5), excepto feriados. Fuera de ese horario se atiende el siguiente día hábil.
- Primera respuesta: consultas generales y cobros no reconocidos o duplicados, dentro de 24 horas hábiles; reclamos por un pedido, la tienda tiene 48 horas hábiles y si no responde interviene guStore.
- Ayuda a resolverlo más rápido: escribir desde el correo de la cuenta, con el código del pedido, el nombre del producto, lo que pasó y fotos o capturas si sirve.
- El soporte no negocia precios con las tiendas, no asesora sobre el uso técnico de los productos y no cubre compras acordadas fuera de guStore.

// coverage:ignore-file
// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, unused_import, invalid_annotation_target, unnecessary_import

import 'package:dio/dio.dart';
import 'package:retrofit/retrofit.dart';

import '../models/post_support_messages_response.dart';
import '../models/support_messages_request_body.dart';

part 'soporte_client.g.dart';

@RestApi()
abstract class SoporteClient {
  factory SoporteClient(Dio dio, {String? baseUrl}) = _SoporteClient;

  /// Envía un mensaje al asistente y devuelve su respuesta.
  ///
  /// Sin `conversation_id` empieza una conversación nueva; con el de una.
  /// respuesta anterior, la continúa. Una conversación admite como mucho.
  /// `ASSISTANT_MAX_MESSAGES` mensajes del cliente (30 por defecto):.
  /// `remaining_messages` dice cuántos quedan y al llegar a 0 responde.
  /// `422 business_rule` (empezar otra). El asistente solo responde sobre.
  /// la tienda y no ejecuta acciones; lo único que puede hacer es pasar el.
  /// caso a una persona (`status: escalated`), tras lo cual la conversación.
  /// tampoco admite mensajes (`422 business_rule`). También busca en el.
  /// catálogo y responde sobre productos a la venta (precio, tallas,.
  /// colores, disponibilidad), con su url. El mismo límite (10/min por.
  /// usuario) lo comparte el widget de la web.
  @POST('/support/messages')
  Future<PostSupportMessagesResponse> sendSupportMessage({
    @Body() required SupportMessagesRequestBody body,
  });
}

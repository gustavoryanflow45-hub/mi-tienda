// coverage:ignore-file
// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, unused_import, invalid_annotation_target, unnecessary_import

import 'package:json_annotation/json_annotation.dart';

part 'support_messages_request_body.g.dart';

@JsonSerializable()
class SupportMessagesRequestBody {
  const SupportMessagesRequestBody({
    required this.message,
    this.conversationId,
    this.productId,
  });
  
  factory SupportMessagesRequestBody.fromJson(Map<String, Object?> json) => _$SupportMessagesRequestBodyFromJson(json);
  
  final String message;

  /// El de una respuesta anterior; uno ajeno o inexistente es 404.
  @JsonKey(name: 'conversation_id')
  final int? conversationId;

  /// Producto que el usuario está viendo, como contexto del mensaje; uno que no esté a la venta se ignora.
  @JsonKey(name: 'product_id')
  final int? productId;

  Map<String, Object?> toJson() => _$SupportMessagesRequestBodyToJson(this);
}

// coverage:ignore-file
// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, unused_import, invalid_annotation_target, unnecessary_import

import 'package:json_annotation/json_annotation.dart';

import 'support_reply_status.dart';

part 'support_reply.g.dart';

@JsonSerializable()
class SupportReply {
  const SupportReply({
    required this.conversationId,
    required this.status,
    required this.reply,
    required this.remainingMessages,
  });
  
  factory SupportReply.fromJson(Map<String, Object?> json) => _$SupportReplyFromJson(json);
  
  /// Reenviarlo en el siguiente mensaje para seguir la conversación.
  @JsonKey(name: 'conversation_id')
  final int conversationId;

  /// `escalated`: pasó a una persona del equipo de soporte, que escribirá al correo de la cuenta; la conversación ya no admite mensajes (422 `business_rule`).
  final SupportReplyStatus status;

  /// Texto plano, en el idioma de Accept-Language o del mensaje.
  final String reply;

  /// Mensajes que quedan en esta conversación.
  @JsonKey(name: 'remaining_messages')
  final int remainingMessages;

  Map<String, Object?> toJson() => _$SupportReplyToJson(this);
}

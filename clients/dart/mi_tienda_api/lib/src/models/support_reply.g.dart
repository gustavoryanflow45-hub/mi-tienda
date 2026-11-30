// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'support_reply.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

SupportReply _$SupportReplyFromJson(Map<String, dynamic> json) => SupportReply(
  conversationId: (json['conversation_id'] as num).toInt(),
  status: SupportReplyStatus.fromJson(json['status'] as String),
  reply: json['reply'] as String,
  remainingMessages: (json['remaining_messages'] as num).toInt(),
);

Map<String, dynamic> _$SupportReplyToJson(SupportReply instance) =>
    <String, dynamic>{
      'conversation_id': instance.conversationId,
      'status': _$SupportReplyStatusEnumMap[instance.status]!,
      'reply': instance.reply,
      'remaining_messages': instance.remainingMessages,
    };

const _$SupportReplyStatusEnumMap = {
  SupportReplyStatus.open: 'open',
  SupportReplyStatus.escalated: 'escalated',
  SupportReplyStatus.$unknown: r'$unknown',
};

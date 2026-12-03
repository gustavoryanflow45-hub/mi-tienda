// GENERATED CODE - DO NOT MODIFY BY HAND

part of 'support_messages_request_body.dart';

// **************************************************************************
// JsonSerializableGenerator
// **************************************************************************

SupportMessagesRequestBody _$SupportMessagesRequestBodyFromJson(
  Map<String, dynamic> json,
) => SupportMessagesRequestBody(
  message: json['message'] as String,
  conversationId: (json['conversation_id'] as num?)?.toInt(),
  productId: (json['product_id'] as num?)?.toInt(),
);

Map<String, dynamic> _$SupportMessagesRequestBodyToJson(
  SupportMessagesRequestBody instance,
) => <String, dynamic>{
  'message': instance.message,
  'conversation_id': instance.conversationId,
  'product_id': instance.productId,
};

// coverage:ignore-file
// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, unused_import, invalid_annotation_target, unnecessary_import

import 'package:json_annotation/json_annotation.dart';

import 'support_reply.dart';

part 'post_support_messages_response.g.dart';

@JsonSerializable()
class PostSupportMessagesResponse {
  const PostSupportMessagesResponse({
    required this.data,
  });
  
  factory PostSupportMessagesResponse.fromJson(Map<String, Object?> json) => _$PostSupportMessagesResponseFromJson(json);
  
  final SupportReply data;

  Map<String, Object?> toJson() => _$PostSupportMessagesResponseToJson(this);
}

// coverage:ignore-file
// GENERATED CODE - DO NOT MODIFY BY HAND
// ignore_for_file: type=lint, unused_import, invalid_annotation_target, unnecessary_import

import 'package:json_annotation/json_annotation.dart';

/// `escalated`: pasó a una persona del equipo de soporte, que escribirá al correo de la cuenta; la conversación ya no admite mensajes (422 `business_rule`).
@JsonEnum()
enum SupportReplyStatus {
  @JsonValue('open')
  open('open'),
  @JsonValue('escalated')
  escalated('escalated'),
  /// Default value for all unparsed values, allows backward compatibility when adding new values on the backend.
  $unknown(null);

  const SupportReplyStatus(this.json);

  factory SupportReplyStatus.fromJson(String json) => values.firstWhere(
        (e) => e.json == json,
        orElse: () => $unknown,
      );

  final String? json;

  @override
  String toString() => json?.toString() ?? super.toString();
  /// Returns all defined enum values excluding the $unknown value.
  static List<SupportReplyStatus> get $valuesDefined => values.where((value) => value != $unknown).toList();
}

import 'package:flutter/material.dart';

/// Display label for request-change destination picker rows.
String reqChangePosDestinationLabel(String type, String name) {
  switch (type) {
    case 'car':
      return 'ทะเบียนรถ: $name';
    case 'hos':
      return 'รพ: $name';
    case 'fac':
      return 'ศูนย์: $name';
    case 'zon':
      // Zone/route names already include "สาย" (e.g. "สาย 01 - …").
      return name;
    default:
      return '';
  }
}

/// Display name persisted with a tank change request row.
String reqChangePosSavedDestinationName(String type, String name) {
  switch (type) {
    case 'car':
      return 'ทะเบียนรถ $name';
    case 'zon':
      // Same as display: names already start with "สาย".
      return name;
    default:
      return name;
  }
}

IconData reqChangePosDestinationIcon(String type) {
  switch (type) {
    case 'car':
      return Icons.local_shipping_outlined;
    case 'hos':
      return Icons.local_hospital_outlined;
    case 'fac':
      return Icons.factory_rounded;
    case 'zon':
      return Icons.alt_route_rounded;
    default:
      return Icons.place_outlined;
  }
}

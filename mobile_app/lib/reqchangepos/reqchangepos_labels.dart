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
      return 'สาย: $name';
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
      return 'สาย $name';
    default:
      return name;
  }
}

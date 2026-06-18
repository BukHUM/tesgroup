
class SelectFactory {
  String factoryid;
  String factoryname;
  String? latitude;
  String? longitude;
  bool hasCoordinates;

  SelectFactory({
    this.factoryid = '',
    this.factoryname = '',
    this.latitude,
    this.longitude,
    this.hasCoordinates = false,
  });
}

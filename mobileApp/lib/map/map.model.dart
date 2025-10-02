class MapModel {
  String? lat;
  String? lng;

  MapModel({this.lat, this.lng});

  List<MapModel> toMyLIST(List<dynamic> data, dynamic context) {
    return <MapModel>[];
  }
}
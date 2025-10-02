// import 'package:flutter/material.dart';
// import 'package:flutterapp/map/map.model.dart';
// import 'package:google_maps_flutter/google_maps_flutter.dart';
// import 'package:map_launcher/map_launcher.dart';

// class MapPage extends StatefulWidget {
//   final LatLngModel latlng;
//   MapPage({Key key, @required this.latlng}) : super(key: key);

//   @override
//   _MapPageState createState() => _MapPageState();
// }

// class _MapPageState extends State<MapPage> {
//   @override
//   Widget build(BuildContext context) {
//     return Scaffold(
//       appBar: AppBar(
//         title: Text('MAP'),
//       ),
//       body: showMap(),
//     );
//   }

//   Container showMap() {
//     LatLng latlng = new LatLng(13.608897, 100.539495);
//     CameraPosition cameraPosition = CameraPosition(
//       target: latlng,
//       zoom: 15.0,
//     );
//     return Container(
//       height: MediaQuery.of(context).size.height-90,
//       child: GoogleMap(
//         initialCameraPosition: cameraPosition,
//         mapType: MapType.normal,
//         onMapCreated: (controller){},
//       ),
//     );
//   }










// }

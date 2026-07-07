import 'package:flutter/material.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight.hospital.controller.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight_hospital_ui.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class FirstWeightHospital extends StatefulWidget {
  final String dataType;
  final String zoneid;
  const FirstWeightHospital({
    super.key,
    required this.dataType,
    required this.zoneid,
  });

  @override
  State<FirstWeightHospital> createState() => _FirstWeightHospitalState();
}

class _FirstWeightHospitalState extends State<FirstWeightHospital> {
  FirstWeightHospitalController contrl = FirstWeightHospitalController();
  late String dataType;
  String txtTitleAppBar = 'เลือกหน่วยงาน-เจ้าของถังมูลฝอย';
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    dataType = widget.dataType;
    if (dataType == 'onsite') {
      txtTitleAppBar = 'เลือกสายงานที่ใช้ถัง';
    }
    Future.delayed(const Duration(milliseconds: 10), () => getDATA());
  }

  Future<void> getDATA() async {
    if (!mounted) return;
    setState(() => _isLoading = true);
    try {
      if (dataType == 'hos') {
        await getHospitals();
      } else if (dataType == 'onsite') {
        await getDataOnSite();
      }
    } finally {
      if (mounted) {
        setState(() => _isLoading = false);
      }
    }
  }

  Future<void> getHospitals() async {
    contrl.host = [];
    contrl.duplicatehost = [];
    await contrl.getHospitalALL(context, setState, '', widget.zoneid);
  }

  Future<void> getDataOnSite() async {
    contrl.host = [];
    contrl.duplicatehost = [];
    await contrl.getDataOnSite(context, setState, '', widget.zoneid);
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: txtTitleAppBar,
      onRefresh: getDATA,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back),
        onPressed: () => Navigator.pop(context, null),
      ),
      body: FirstWeightHospitalPickerBody(
        dataType: dataType,
        isLoading: _isLoading,
        items: contrl.host,
        searchController: contrl.editingController,
        onSearchChanged: (value) {
          contrl.filterSearchResults(context, setState, value, dataType);
        },
        onItemTap: (item) => Navigator.pop(context, item),
      ),
    );
  }
}

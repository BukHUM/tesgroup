import 'package:flutter/material.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight.hospital.controller.dart';
import 'package:flutterapp/firstweight/hospitals/firstweight.hospital.model.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';
import 'package:google_fonts/google_fonts.dart';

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
    contrl.host = <FirstWeightHospitalModel>[];
    contrl.duplicatehost = <FirstWeightHospitalModel>[];
    await contrl.getHospitalALL(context, setState, '', widget.zoneid);
  }

  Future<void> getDataOnSite() async {
    contrl.host = <FirstWeightHospitalModel>[];
    contrl.duplicatehost = <FirstWeightHospitalModel>[];
    await contrl.getDataOnSite(context, setState, '', widget.zoneid);
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: txtTitleAppBar,
      leading: IconButton(
        icon: const Icon(Icons.arrow_back),
        onPressed: () => Navigator.pop(context, null),
      ),
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: <Widget>[
          if (_isLoading) _loadingBanner(),
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppTheme.screenPaddingH,
              AppTheme.gapLg,
              AppTheme.screenPaddingH,
              AppTheme.gapSm,
            ),
            child: TextField(
              onChanged: (value) {
                contrl.filterSearchResults(context, setState, value);
              },
              controller: contrl.editingController,
              decoration: InputDecoration(
                labelText: 'ค้นหา',
                hintText: 'ค้นหา',
                prefixIcon: const Icon(Icons.search),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(AppTheme.radiusMd),
                ),
              ),
            ),
          ),
          Expanded(
            child: _isLoading && contrl.host.isEmpty
                ? const SizedBox.shrink()
                : ListView.builder(
              padding: const EdgeInsets.only(bottom: 24),
              itemCount: contrl.host.length,
              itemBuilder: (context, index) {
                return TesListCard(
                  onTap: () {
                    Navigator.pop(context, contrl.host[index]);
                  },
                  padding: const EdgeInsets.symmetric(
                    vertical: AppTheme.gapMd,
                  ),
                  child: Align(
                    alignment: Alignment.centerLeft,
                    child: Text(
                      contrl.host[index].hospitalname,
                      style: GoogleFonts.prompt(
                        fontSize: 15,
                        color: AppTheme.gray800,
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _loadingBanner() {
    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapMd,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const SizedBox(
            width: 18,
            height: 18,
            child: CircularProgressIndicator(strokeWidth: 2),
          ),
          const SizedBox(width: 10),
          Text(
            'กำลังโหลดรายการ…',
            style: AppTheme.prompt(fontSize: 13, color: AppTheme.gray600),
          ),
        ],
      ),
    );
  }
}

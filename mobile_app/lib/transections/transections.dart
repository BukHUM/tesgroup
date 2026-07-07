import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutterapp/transections/model.teansection.dart';
import 'package:flutterapp/utils/services.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/widgets/tes_shell.dart';

class Transection extends StatefulWidget {
  const Transection({super.key});

  @override
  State<Transection> createState() => _TransectionState();
}

class _TransectionState extends State<Transection> {
  List<TransectionModel> transections = [];

  @override
  void initState() {
    super.initState();
    fetchPostView();
  }


  Future fetchPostView() async {
    Services sv = Services();
    final List<TransectionModel> next = [];
    var param = {"where": "5", "txt": "2020/05/04", "uname": "123"};
    var response = await sv.postData(param,context,null);
    if (response.statusCode == 200) {
      //appDebugLog(response.body);
      var map = json.decode(response.body);
      for (var item in map) {
        next.add(TransectionModel.fromJson(item));
      }
      setState(() {
        transections = next;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return TesScreenScaffold(
      title: 'รายการธุรกรรม',
      onRefresh: fetchPostView,
      body: transections.isEmpty
          ? TesScrollableForRefresh(
              child: Center(
                child: Text(
                  'ไม่มีข้อมูล',
                  style: AppTheme.prompt(fontSize: 15, color: AppTheme.gray600),
                ),
              ),
            )
          : ListView(
              physics: tesRefreshScrollPhysics,
              padding: const EdgeInsets.symmetric(
                horizontal: AppTheme.screenPaddingH,
                vertical: AppTheme.gapMd,
              ),
              children: transections.map((d) {
                return Card(
                  clipBehavior: Clip.antiAlias,
                  child: ListTile(
                    title: Text(
                      d.hospitalName,
                      style: AppTheme.prompt(
                        fontSize: 16,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.success,
                      ),
                    ),
                    subtitle: Text(
                      'วันที่: ${d.ordDate}  #${d.ordId}',
                      style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray600),
                    ),
                    trailing: Text(
                      'รายการ',
                      style: AppTheme.prompt(fontSize: 12, color: AppTheme.gray700),
                    ),
                  ),
                );
              }).toList(),
            ),
    );
  }










}

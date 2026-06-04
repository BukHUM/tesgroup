import 'dart:typed_data';

/// Thai code-page conversion for ESC/POS printers.
List<int> thaiTextToRawBytes(String txt) {
  const thaiUint8Code =
      '3585,3586,3587,3588,3589,3590,3591,3592,3593,3594,3595,3596,3597,3598,3599,3600,3601,3602,3603,3604,3605,3606,3607,3608,3609,3610,3611,3612,3613,3614,3615,3616,3617,3618,3619,3620,3621,3622,3623,3624,3625,3626,3627,3628,3629,3630,3631,3632,3633,3634,3635,3636,3637,3638,3639,3640,3641,3642,3647,3648,3649,3650,3651,3652,3653,3654,3655,3656,3657,3658,3659,3660,3661,3662,3663,3664,3665,3666,3667,3668,3669,3670,3671,3672,3673,3674,3675';
  const thaiAsciiCode =
      '161,162,163,164,165,166,167,168,169,170,171,172,173,174,175,176,177,178,179,180,181,182,183,184,185,186,187,188,189,190,191,192,193,194,195,196,197,198,199,200,201,202,203,204,205,206,207,208,209,210,211,212,213,214,215,216,217,218,223,224,225,226,227,228,229,230,231,232,233,234,235,236,237,238,239,240,241,242,243,244,245,246,247,248,249,250,251';
  final arrThaiUint8Code = thaiUint8Code.split(',');
  final arrThaiAsciiCode = thaiAsciiCode.split(',');
  final d0 = <int>[];
  for (var i = 0; i < txt.length; i++) {
    var d = txt.codeUnitAt(i);
    if (d > 251) {
      for (var n = 0; n < arrThaiUint8Code.length; n++) {
        if (arrThaiUint8Code[n] == d.toString()) {
          d = int.parse(arrThaiAsciiCode[n]);
          break;
        }
      }
    }
    d0.add(d);
  }
  return d0;
}

Uint8List thaiTextToUint8List(String txt) {
  return Uint8List.fromList(thaiTextToRawBytes(txt));
}

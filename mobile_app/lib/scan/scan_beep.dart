import 'package:audioplayers/audioplayers.dart';
import 'package:flutter/services.dart';

/// Short scanner-style beep for successful QR / barcode reads.
class ScanBeep {
  ScanBeep._();

  static final AudioPlayer _player = AudioPlayer();
  static bool _ready = false;

  static Future<void> playSuccess() async {
    try {
      HapticFeedback.lightImpact();
      if (!_ready) {
        await _player.setReleaseMode(ReleaseMode.stop);
        await _player.setPlayerMode(PlayerMode.lowLatency);
        _ready = true;
      }
      await _player.stop();
      await _player.play(AssetSource('sounds/scan_beep.wav'));
    } catch (_) {
      try {
        await SystemSound.play(SystemSoundType.click);
      } catch (_) {}
    }
  }

  static Future<void> playFail() async {
    try {
      HapticFeedback.mediumImpact();
      await SystemSound.play(SystemSoundType.click);
    } catch (_) {}
  }
}

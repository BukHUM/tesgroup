import 'package:path/path.dart' as p;
import 'package:sqflite/sqflite.dart';

/// SQLite cache for mobile list/stats (P1 performance policy).
class MobileCacheDb {
  MobileCacheDb._();
  static final MobileCacheDb instance = MobileCacheDb._();

  static const int _version = 1;
  Database? _db;

  Future<Database> get database async {
    final existing = _db;
    if (existing != null) {
      return existing;
    }
    final base = await getDatabasesPath();
    final path = p.join(base, 'wtms_mobile_cache.db');
    _db = await openDatabase(
      path,
      version: _version,
      onCreate: (db, version) async {
        await db.execute('''
          CREATE TABLE cache_rows (
            cache_key TEXT PRIMARY KEY,
            payload TEXT NOT NULL,
            updated_at_ms INTEGER NOT NULL
          )
        ''');
      },
    );
    return _db!;
  }

  /// Test-only: close and delete in-memory handling.
  Future<void> closeForTest() async {
    await _db?.close();
    _db = null;
  }
}

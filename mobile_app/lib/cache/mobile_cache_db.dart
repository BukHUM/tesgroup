import 'package:path/path.dart' as p;
import 'package:sqflite/sqflite.dart';

/// SQLite cache for mobile list/stats (P1 performance policy).
class MobileCacheDb {
  MobileCacheDb._();
  static final MobileCacheDb instance = MobileCacheDb._();

  static const int _version = 3;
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
        await _createV1(db);
        await _createV2Extras(db);
        await _createV3OfflineDraft(db);
      },
      onUpgrade: (db, oldVersion, newVersion) async {
        if (oldVersion < 1) {
          await _createV1(db);
        }
        if (oldVersion < 2) {
          await _createV2Extras(db);
        }
        if (oldVersion < 3) {
          await _createV3OfflineDraft(db);
        }
      },
    );
    return _db!;
  }

  static Future<void> _createV1(Database db) async {
    await db.execute('''
      CREATE TABLE IF NOT EXISTS cache_rows (
        cache_key TEXT PRIMARY KEY,
        payload TEXT NOT NULL,
        updated_at_ms INTEGER NOT NULL
      )
    ''');
  }

  static Future<void> _createV2Extras(Database db) async {
    await db.execute('''
      CREATE TABLE IF NOT EXISTS mobile_outbox (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        idempotency_key TEXT NOT NULL UNIQUE,
        api_path TEXT NOT NULL,
        body_json TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'pending',
        retry_count INTEGER NOT NULL DEFAULT 0,
        created_at_ms INTEGER NOT NULL,
        last_error TEXT
      )
    ''');
    await db.execute('''
      CREATE TABLE IF NOT EXISTS qr_by_hospital (
        hospital_id INTEGER PRIMARY KEY,
        payload TEXT NOT NULL,
        updated_at_ms INTEGER NOT NULL
      )
    ''');
  }

  static Future<void> _createV3OfflineDraft(Database db) async {
    await db.execute('''
      CREATE TABLE IF NOT EXISTS offline_transaction_draft (
        client_txn_id TEXT PRIMARY KEY,
        hospital_id INTEGER NOT NULL,
        hospital_name TEXT,
        factory_id INTEGER,
        car_id INTEGER,
        driver_id INTEGER,
        waste_type_id INTEGER NOT NULL DEFAULT 1,
        tankcar TEXT NOT NULL DEFAULT 'Y',
        doc_date TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'local_draft',
        server_transaction_id INTEGER,
        lines_json TEXT NOT NULL DEFAULT '[]',
        created_at_ms INTEGER NOT NULL,
        updated_at_ms INTEGER NOT NULL
      )
    ''');
    await db.execute('''
      CREATE INDEX IF NOT EXISTS idx_offline_draft_status
      ON offline_transaction_draft(status, updated_at_ms)
    ''');
  }

  /// Test-only: close and delete in-memory handling.
  Future<void> closeForTest() async {
    await _db?.close();
    _db = null;
  }
}

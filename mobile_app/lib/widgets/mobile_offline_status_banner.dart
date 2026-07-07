import 'package:flutter/material.dart';
import 'package:flutterapp/cache/mobile_outbox_store.dart';
import 'package:flutterapp/offline/offline_pending_notifier.dart';
import 'package:flutterapp/offline/offline_pending_page.dart';
import 'package:flutterapp/offline/offline_transaction_draft_store.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:flutterapp/utils/mobile_app_policy.dart';
import 'package:google_fonts/google_fonts.dart';

/// App-wide banner for offline drafts / outbox queue.
class MobileOfflineStatusBanner extends StatefulWidget {
  const MobileOfflineStatusBanner({super.key});

  @override
  State<MobileOfflineStatusBanner> createState() =>
      _MobileOfflineStatusBannerState();
}

class _MobileOfflineStatusBannerState extends State<MobileOfflineStatusBanner> {
  int _pendingTotal = 0;
  late final VoidCallback _notifierListener;

  @override
  void initState() {
    super.initState();
    _notifierListener = () => _refresh();
    OfflinePendingNotifier.instance.revision.addListener(_notifierListener);
    if (MobileAppPolicy.showOfflinePendingQueue()) {
      _refresh();
    }
  }

  @override
  void dispose() {
    OfflinePendingNotifier.instance.revision.removeListener(_notifierListener);
    super.dispose();
  }

  Future<void> _refresh() async {
    if (!MobileAppPolicy.showOfflinePendingQueue()) {
      if (!mounted) return;
      setState(() => _pendingTotal = 0);
      return;
    }
    final draftCount = await OfflineTransactionDraftStore.instance.activeCount();
    final outboxCount = await MobileOutboxStore.instance.pendingCount();
    final total = draftCount + outboxCount;
    if (!mounted) return;
    setState(() => _pendingTotal = total);
  }

  @override
  Widget build(BuildContext context) {
    if (!MobileAppPolicy.showOfflinePendingQueue()) {
      return const SizedBox.shrink();
    }

    if (_pendingTotal <= 0) {
      return const SizedBox.shrink();
    }

    return Padding(
      padding: const EdgeInsets.fromLTRB(
        AppTheme.screenPaddingH,
        AppTheme.gapSm,
        AppTheme.screenPaddingH,
        0,
      ),
      child: Material(
        color: const Color(0xFFFFF7ED),
        borderRadius: BorderRadius.circular(AppTheme.radiusMd),
        child: InkWell(
          borderRadius: BorderRadius.circular(AppTheme.radiusMd),
          onTap: () async {
            await Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => const OfflinePendingPage(),
              ),
            );
            await _refresh();
          },
          child: Container(
            width: double.infinity,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(AppTheme.radiusMd),
              border: Border.all(
                color: AppTheme.warning.withValues(alpha: 0.45),
              ),
            ),
            child: Row(
              children: [
                const Icon(
                  Icons.cloud_upload_outlined,
                  color: AppTheme.warningDark,
                  size: 20,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    'รอส่ง $_pendingTotal รายการ (ออฟไลน์) — แตะเพื่อดูคิว',
                    style: GoogleFonts.prompt(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: const Color(0xFF9A3412),
                    ),
                  ),
                ),
                const Icon(
                  Icons.chevron_right_rounded,
                  color: AppTheme.warningDark,
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

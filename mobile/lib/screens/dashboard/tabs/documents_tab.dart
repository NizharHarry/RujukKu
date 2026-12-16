import 'dart:math' as math;
import 'dart:typed_data';

import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';
import 'package:pdfrx/pdfrx.dart';

import '../../../utils/portal_formatters.dart';
import '../../../widgets/common/dashboard_primitives.dart';
import '../../../widgets/dashboard/dashboard_header.dart';

int? readDocumentId(Map<String, dynamic> document) {
  return int.tryParse(document['id']?.toString() ?? '');
}

String resolveDocumentSource(Map<String, dynamic> document) {
  return document['document_source']?.toString() == 'referral'
      ? 'referral'
      : 'patient';
}

bool isPdfDocument(Map<String, dynamic> document) {
  final mimeType = document['mime_type']?.toString().toLowerCase() ?? '';
  final name = document['original_name']?.toString().toLowerCase() ?? '';
  return mimeType == 'application/pdf' || name.endsWith('.pdf');
}

/// Tab 4 (Dokumen): ruang dokumen pasien, ringkasan verifikasi, dan aksi berkas.
class DocumentsTab extends StatelessWidget {
  const DocumentsTab({
    super.key,
    required this.allDocuments,
    required this.documentsLoading,
    required this.referralsLoading,
    required this.documentsError,
    required this.referralsError,
    required this.patientId,
    required this.documentUploadInProgress,
    required this.deletingDocumentId,
    required this.hasUnreadNotifications,
    required this.onNotificationsTap,
    required this.onProfileTap,
    required this.onUploadDocument,
    required this.onReloadDocuments,
    required this.onPreviewDocument,
    required this.onDownloadDocument,
    required this.onDeleteDocument,
  });

  final List<Map<String, dynamic>> allDocuments;
  final bool documentsLoading;
  final bool referralsLoading;
  final String? documentsError;
  final String? referralsError;
  final int? patientId;
  final bool documentUploadInProgress;
  final int? deletingDocumentId;
  final bool hasUnreadNotifications;
  final VoidCallback onNotificationsTap;
  final VoidCallback onProfileTap;
  final VoidCallback onUploadDocument;
  final Future<void> Function() onReloadDocuments;
  final ValueChanged<Map<String, dynamic>> onPreviewDocument;
  final ValueChanged<Map<String, dynamic>> onDownloadDocument;
  final ValueChanged<Map<String, dynamic>> onDeleteDocument;

  @override
  Widget build(BuildContext context) {
    final verifiedCount = allDocuments
        .where((document) => document['verification_status'] == 'verified')
        .length;
    final completion = allDocuments.isEmpty
        ? 0.0
        : verifiedCount / allDocuments.length;

    return DashboardScrollPage(
      children: [
        DashboardHeader(
          hasUnreadNotifications: hasUnreadNotifications,
          onNotificationsTap: onNotificationsTap,
          onProfileTap: onProfileTap,
        ),
        const SizedBox(height: 20),
        const DashboardPageIntro(
          title: 'Dokumen Saya',
          subtitle: 'Simpan dan periksa kelengkapan dokumen rujukan.',
          icon: Icons.folder_copy_rounded,
        ),
        GlassSurface(
          padding: 16,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 42,
                    height: 42,
                    decoration: BoxDecoration(
                      color: DashboardColors.iceBlue.withValues(alpha: 0.17),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: const Icon(
                      Icons.lock_rounded,
                      color: DashboardColors.mistBlue,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Ruang Dokumen Aman',
                          style: dashboardTextStyle(
                            size: 11,
                            weight: FontWeight.w800,
                          ),
                        ),
                        Text(
                          'Dokumen pribadi dari akun dan rujukan Anda',
                          style: dashboardTextStyle(
                            color: DashboardColors.secondaryText,
                            size: 8,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const DashboardSmallStatusPill('Privat'),
                ],
              ),
              const SizedBox(height: 17),
              Row(
                children: [
                  Expanded(
                    child: Text(
                      'Dokumen terverifikasi',
                      style: dashboardTextStyle(
                        size: 10,
                        weight: FontWeight.w800,
                      ),
                    ),
                  ),
                  Text(
                    '$verifiedCount/${allDocuments.length}',
                    style: GoogleFonts.epilogue(
                      color: DashboardColors.mistBlue,
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 9),
              ClipRRect(
                borderRadius: BorderRadius.circular(20),
                child: LinearProgressIndicator(
                  value: completion,
                  minHeight: 8,
                  backgroundColor: const Color(0xFFDCEEF4),
                  valueColor: const AlwaysStoppedAnimation<Color>(
                    DashboardColors.iceBlue,
                  ),
                ),
              ),
              const SizedBox(height: 7),
              Text(
                allDocuments.isEmpty
                    ? 'Belum ada dokumen yang tersimpan.'
                    : '${allDocuments.length - verifiedCount} dokumen masih menunggu verifikasi atau perlu diperiksa.',
                style: dashboardTextStyle(
                  color: DashboardColors.secondaryText,
                  size: 8,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),
        Row(
          children: [
            const Expanded(child: DashboardSectionTitle('Daftar Dokumen')),
            TextButton.icon(
              onPressed: documentUploadInProgress || patientId == null
                  ? null
                  : onUploadDocument,
              style: TextButton.styleFrom(
                foregroundColor: DashboardColors.mistBlue,
                padding: const EdgeInsets.symmetric(horizontal: 8),
                visualDensity: VisualDensity.compact,
              ),
              icon: documentUploadInProgress
                  ? const SizedBox(
                      width: 14,
                      height: 14,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: DashboardColors.iceBlue,
                      ),
                    )
                  : const Icon(Icons.upload_file_rounded, size: 17),
              label: Text(
                documentUploadInProgress ? 'Mengunggah' : 'Unggah',
                style: dashboardTextStyle(
                  color: DashboardColors.mistBlue,
                  size: 9,
                  weight: FontWeight.w800,
                ),
              ),
            ),
            IconButton(
              tooltip: 'Muat ulang dokumen',
              onPressed:
                  documentsLoading ||
                      documentUploadInProgress ||
                      deletingDocumentId != null
                  ? null
                  : onReloadDocuments,
              icon: const Icon(
                Icons.refresh_rounded,
                color: DashboardColors.mistBlue,
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        if (documentsLoading || referralsLoading)
          const GlassSurface(
            padding: 22,
            child: Center(
              child: CircularProgressIndicator(color: DashboardColors.iceBlue),
            ),
          )
        else if (documentsError != null || referralsError != null)
          GlassSurface(
            padding: 15,
            child: Column(
              children: [
                const Icon(
                  Icons.cloud_off_rounded,
                  color: DashboardColors.secondaryText,
                ),
                const SizedBox(height: 7),
                Text(
                  'Dokumen belum dapat dimuat.',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                const SizedBox(height: 5),
                Text(
                  documentsError ?? referralsError ?? '',
                  textAlign: TextAlign.center,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
              ],
            ),
          )
        else if (allDocuments.isEmpty)
          GlassSurface(
            padding: 20,
            child: Column(
              children: [
                const Icon(
                  Icons.folder_open_rounded,
                  color: DashboardColors.secondaryText,
                  size: 30,
                ),
                const SizedBox(height: 8),
                Text(
                  'Belum ada dokumen tersimpan',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                Text(
                  'Dokumen identitas dan dokumen rujukan akan ditampilkan setelah diunggah ke akun Anda.',
                  textAlign: TextAlign.center,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
              ],
            ),
          )
        else
          for (final document in allDocuments) ...[
            _DocumentCard(
              document: document,
              isDeleting: deletingDocumentId == readDocumentId(document),
              onPreview: () => onPreviewDocument(document),
              onDownload: () => onDownloadDocument(document),
              onDetail: () => showPatientDocumentDetailDialog(
                context: context,
                document: document,
              ),
              onDelete: () => onDeleteDocument(document),
            ),
            const SizedBox(height: 9),
          ],
        const SizedBox(height: 15),
        const DashboardSectionTitle('Tips Persiapan'),
        const SizedBox(height: 9),
        GlassSurface(
          padding: 14,
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(
                Icons.lightbulb_outline_rounded,
                color: DashboardColors.mistBlue,
                size: 20,
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Text(
                  'Pastikan dokumen identitas dan surat rujukan dapat dibaca dengan jelas sebelum datang ke fasilitas kesehatan.',
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 9,
                  ),
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _DocumentCard extends StatelessWidget {
  const _DocumentCard({
    required this.document,
    required this.isDeleting,
    required this.onPreview,
    required this.onDownload,
    required this.onDetail,
    required this.onDelete,
  });

  final Map<String, dynamic> document;
  final bool isDeleting;
  final VoidCallback onPreview;
  final VoidCallback onDownload;
  final VoidCallback onDetail;
  final VoidCallback onDelete;

  @override
  Widget build(BuildContext context) {
    final category = document['category']?.toString() ?? '';
    final status = document['verification_status']?.toString() ?? 'pending';
    final source = document['document_source']?.toString() ?? 'profile';
    final icon = category == 'identity'
        ? Icons.badge_outlined
        : category == 'insurance'
        ? Icons.credit_card_rounded
        : category == 'referral_letter'
        ? Icons.description_rounded
        : Icons.folder_copy_outlined;

    return GlassSurface(
      padding: 12,
      radius: 17,
      child: Row(
        children: [
          DashboardIconBox(icon: icon),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  document['original_name']?.toString() ?? 'Dokumen',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: dashboardTextStyle(size: 9, weight: FontWeight.w800),
                ),
                const SizedBox(height: 3),
                Text(
                  '${PortalFormatters.documentCategoryLabel(category)}${source == 'referral' ? ' • ${document['referral_code'] ?? 'Rujukan'}' : ''}',
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
                const SizedBox(height: 6),
                DashboardSmallStatusPill(
                  PortalFormatters.documentStatusLabel(status),
                  active: status == 'verified',
                ),
              ],
            ),
          ),
          if (isPdfDocument(document))
            IconButton(
              tooltip: 'Preview PDF',
              visualDensity: VisualDensity.compact,
              onPressed: onPreview,
              icon: const Icon(
                Icons.visibility_outlined,
                color: DashboardColors.mistBlue,
                size: 19,
              ),
            ),
          IconButton(
            tooltip: 'Unduh dokumen',
            visualDensity: VisualDensity.compact,
            onPressed: onDownload,
            icon: const Icon(
              Icons.download_rounded,
              color: DashboardColors.mistBlue,
              size: 19,
            ),
          ),
          IconButton(
            tooltip: 'Informasi dokumen',
            visualDensity: VisualDensity.compact,
            onPressed: onDetail,
            icon: const Icon(
              Icons.info_outline_rounded,
              color: DashboardColors.mistBlue,
              size: 19,
            ),
          ),
          if (source == 'profile' && document['can_delete'] == true)
            IconButton(
              tooltip: 'Hapus dokumen',
              visualDensity: VisualDensity.compact,
              onPressed: isDeleting ? null : onDelete,
              icon: isDeleting
                  ? const SizedBox(
                      width: 17,
                      height: 17,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.red,
                      ),
                    )
                  : const Icon(
                      Icons.delete_outline_rounded,
                      color: Colors.red,
                      size: 19,
                    ),
            ),
        ],
      ),
    );
  }
}

Future<void> showPatientDocumentDetailDialog({
  required BuildContext context,
  required Map<String, dynamic> document,
}) {
  final source = document['document_source']?.toString() ?? 'profile';
  return showDialog<void>(
    context: context,
    builder: (dialogContext) => AlertDialog(
      title: const Text('Informasi Dokumen'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            document['original_name']?.toString() ?? 'Dokumen',
            style: dashboardTextStyle(
              color: DashboardColors.darkBlue,
              size: 10,
              weight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 9),
          DashboardInfoRow(
            label: 'Kategori',
            value: PortalFormatters.documentCategoryLabel(
              document['category']?.toString() ?? '',
            ),
            icon: Icons.folder_outlined,
          ),
          DashboardInfoRow(
            label: 'Status',
            value: PortalFormatters.documentStatusLabel(
              document['verification_status']?.toString() ?? 'pending',
            ),
            icon: Icons.verified_user_outlined,
          ),
          if (source == 'referral')
            DashboardInfoRow(
              label: 'Kode rujukan',
              value: document['referral_code']?.toString() ?? '-',
              icon: Icons.tag_rounded,
            ),
          if ((document['verification_notes']?.toString() ?? '')
              .isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              'Catatan verifikasi',
              style: dashboardTextStyle(
                color: DashboardColors.darkBlue,
                size: 9,
                weight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              document['verification_notes'].toString(),
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 8,
              ),
            ),
          ],
        ],
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.pop(dialogContext),
          child: const Text('Tutup'),
        ),
      ],
    ),
  );
}

Future<void> showPatientPdfPreviewDialog({
  required BuildContext context,
  required int documentId,
  required String fileName,
  required Uint8List bytes,
}) {
  return showDialog<void>(
    context: context,
    barrierDismissible: true,
    builder: (dialogContext) => Dialog(
      insetPadding: const EdgeInsets.all(14),
      clipBehavior: Clip.antiAlias,
      child: SizedBox(
        width: math.min(920.0, MediaQuery.of(dialogContext).size.width),
        height: MediaQuery.of(dialogContext).size.height * 0.88,
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(14, 10, 8, 8),
              child: Row(
                children: [
                  const Icon(
                    Icons.picture_as_pdf_rounded,
                    color: DashboardColors.mistBlue,
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      fileName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: dashboardTextStyle(
                        size: 10,
                        weight: FontWeight.w800,
                      ),
                    ),
                  ),
                  IconButton(
                    tooltip: 'Tutup preview',
                    onPressed: () => Navigator.pop(dialogContext),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ],
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: PdfViewer.data(
                bytes,
                sourceName:
                    'rujukku-$documentId-${DateTime.now().microsecondsSinceEpoch}.pdf',
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

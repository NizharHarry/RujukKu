import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart' show kIsWeb;
import 'package:flutter/services.dart' show rootBundle;
import 'package:http/http.dart' as http;
import 'package:path_provider/path_provider.dart';

import '../utils/facility_filter_helper.dart';

/// Mengambil dan menormalkan data fasilitas kesehatan Surabaya dari OpenStreetMap Overpass.
/// Sumber data lokasi fasilitas (urutan prioritas):
///  1. Cache perangkat yang masih segar (< 7 hari) — instan.
///  2. Overpass API (beberapa server publik, bergantian).
///  3. Cache perangkat yang sudah lama.
///  4. Snapshot bawaan aplikasi (`assets/data/osm_surabaya_facilities.json`).
///
/// Jika cache belum ada / sudah lama, data cadangan langsung ditampilkan dan
/// pembaruan dari Overpass berjalan di latar belakang, sehingga peta tidak
/// pernah menunggu server Overpass yang sering penuh.
class OsmFacilityService {
  OsmFacilityService({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;

  static const String _overpassQuery = r"""
[out:json][timeout:60];
(
  nwr["amenity"~"^(hospital|clinic|health_centre)$"](-7.40,112.55,-7.14,112.86);
  nwr["healthcare"~"^(hospital|clinic|centre)$"](-7.40,112.55,-7.14,112.86);
);
out center tags;
""";

  static const List<String> _endpoints = [
    'https://overpass-api.de/api/interpreter',
    'https://ovp.dresel.systems/api-as/interpreter',
    'https://overpass.private.coffee/api/interpreter',
    'https://overpass.kumi.systems/api/interpreter',
  ];

  /// Overpass memblokir User-Agent bawaan Dart (`Dart/x (dart:io)`), jadi
  /// aplikasi wajib mengidentifikasi dirinya sesuai kebijakan penggunaan.
  static const Map<String, String> _headers = {
    'Accept': 'application/json',
    'User-Agent': 'RujukKu/1.0 (Flutter; aplikasi rujukan kesehatan Surabaya)',
  };

  static const String _bundledAsset = 'assets/data/osm_surabaya_facilities.json';
  static const String _cacheFileName = 'osm_surabaya_facilities.json';
  static const Duration _cacheMaxAge = Duration(days: 7);
  static const Duration _requestTimeout = Duration(seconds: 45);
  static const Duration _totalBudget = Duration(seconds: 90);

  static Future<bool>? _backgroundRefresh;

  /// [forceRefresh] dipakai tombol "Coba lagi": menunggu data terbaru dari
  /// Overpass, lalu kembali ke cache/snapshot bila semua server gagal.
  Future<List<Map<String, dynamic>>> fetchSurabayaFacilities({
    bool forceRefresh = false,
  }) async {
    final cache = await _readCache();

    if (!forceRefresh && cache != null && !cache.isStale) {
      return parseOverpassResponse(cache.body);
    }

    if (forceRefresh) {
      final fresh = await _downloadAndCache();
      if (fresh != null) return parseOverpassResponse(fresh);
    } else {
      // Perbarui diam-diam; hasilnya dipakai pada pembukaan berikutnya.
      unawaited(refreshCacheInBackground());
    }

    if (cache != null) return parseOverpassResponse(cache.body);

    final bundled = await rootBundle.loadString(_bundledAsset);
    return parseOverpassResponse(bundled);
  }

  /// Unduh data terbaru ke cache tanpa memblokir UI. Mengembalikan true
  /// jika berhasil. Pemanggilan ganda berbagi proses yang sama.
  Future<bool> refreshCacheInBackground() {
    return _backgroundRefresh ??= _downloadAndCache()
        .then((body) => body != null)
        .catchError((_) => false)
        .whenComplete(() => _backgroundRefresh = null);
  }

  Future<String?> _downloadAndCache() async {
    final stopwatch = Stopwatch()..start();

    for (final endpoint in _endpoints) {
      final remaining = _totalBudget - stopwatch.elapsed;
      if (remaining <= Duration.zero) break;

      try {
        final response = await _client
            .post(
              Uri.parse(endpoint),
              // Browser memakai User-Agent-nya sendiri (header terlarang di web).
              headers: kIsWeb ? const {'Accept': 'application/json'} : _headers,
              body: const {'data': _overpassQuery},
            )
            .timeout(remaining < _requestTimeout ? remaining : _requestTimeout);

        // Server Overpass kadang membalas HTTP 200 berisi halaman error
        // (HTML) atau {"error": ...}; hanya JSON dengan "elements" yang sah.
        if (response.statusCode == 200 && _isValidOverpassJson(response.body)) {
          await _writeCache(response.body);
          return response.body;
        }
      } catch (_) {
        // Coba server berikutnya.
      }
    }

    return null;
  }

  static bool _isValidOverpassJson(String body) {
    try {
      final decoded = jsonDecode(body);
      return decoded is Map<String, dynamic> &&
          decoded['elements'] is List &&
          (decoded['elements'] as List).isNotEmpty;
    } catch (_) {
      return false;
    }
  }

  Future<File> _cacheFile() async {
    final directory = await getApplicationSupportDirectory();
    return File('${directory.path}/$_cacheFileName');
  }

  Future<({String body, bool isStale})?> _readCache() async {
    // Versi web tidak punya sistem file; browser sudah meng-cache aset.
    if (kIsWeb) return null;
    try {
      final file = await _cacheFile();
      if (!await file.exists()) return null;
      final body = await file.readAsString();
      if (!_isValidOverpassJson(body)) return null;
      final age = DateTime.now().difference(await file.lastModified());
      return (body: body, isStale: age > _cacheMaxAge);
    } catch (_) {
      return null;
    }
  }

  Future<void> _writeCache(String body) async {
    if (kIsWeb) return;
    try {
      final file = await _cacheFile();
      await file.writeAsString(body, flush: true);
    } catch (_) {
      // Cache bersifat opsional.
    }
  }

  /// Ubah respons Overpass menjadi daftar fasilitas yang siap ditampilkan.
  static List<Map<String, dynamic>> parseOverpassResponse(String body) {
    final decoded = jsonDecode(body);
    if (decoded is! Map<String, dynamic> || decoded['elements'] is! List) {
      throw const FormatException('Format data OpenStreetMap tidak dikenali.');
    }

    final elements = decoded['elements'] as List<dynamic>;
    final discovered = <Map<String, dynamic>>[];
    final seenOsmItems = <String>{};

    for (final rawElement in elements) {
      if (rawElement is! Map) continue;
      final rawTags = rawElement['tags'];
      if (rawTags is! Map) continue;

      final tags = Map<String, dynamic>.from(rawTags);
      final name = tags['name']?.toString().trim() ?? '';
      if (name.isEmpty) continue;

      final center = rawElement['center'];
      final latitudeValue =
          rawElement['lat'] ?? (center is Map ? center['lat'] : null);
      final longitudeValue =
          rawElement['lon'] ?? (center is Map ? center['lon'] : null);
      if (latitudeValue is! num || longitudeValue is! num) continue;

      final latitude = latitudeValue.toDouble();
      final longitude = longitudeValue.toDouble();
      if (!latitude.isFinite || !longitude.isFinite) continue;

      final addressCity = tags['addr:city']?.toString().toLowerCase() ?? '';
      if (addressCity.isNotEmpty && !addressCity.contains('surabaya')) {
        continue;
      }

      final category = FacilityFilterHelper.classifyOsmFacility(name, tags);
      if (category == null) continue;

      final elementType = rawElement['type']?.toString() ?? 'element';
      final elementId = rawElement['id']?.toString() ?? '';
      final normalizedName = FacilityFilterHelper.normalizeFacilityName(name);
      final dedupeKey =
          '$category|$normalizedName|'
          '${latitude.toStringAsFixed(4)}|${longitude.toStringAsFixed(4)}';
      if (!seenOsmItems.add(dedupeKey)) continue;

      final address = FacilityFilterHelper.addressFromOsmTags(tags);
      final openingHours = tags['opening_hours']?.toString() ?? '';
      final isOpen24Hours = RegExp(
        r'(^|[;,\s])24/7($|[;,\s])|00:00-24:00',
        caseSensitive: false,
      ).hasMatch(openingHours);
      final bpjsText = [
        tags['healthcare:bpjs'],
        tags['health_insurance'],
        tags['payment:health_insurance'],
        tags['insurance:healthcare'],
      ].whereType<Object>().join(' ').toLowerCase();

      discovered.add({
        'name': name,
        'type': category == 'Rumah Sakit'
            ? 'Kelas belum terverifikasi'
            : category,
        'category': category,
        'address': address,
        'beds': 'Informasi tempat tidur tidak tersedia',
        'queue': 'Informasi tidak tersedia',
        'service':
            tags['healthcare:speciality']?.toString() ??
            'Informasi layanan perlu dikonfirmasi ke fasilitas.',
        'bpjs': bpjsText.contains('bpjs') ? true : null,
        'open24Hours': isOpen24Hours ? true : null,
        'operationalHours': openingHours.isEmpty ? null : openingHours,
        'source': 'OpenStreetMap contributors',
        'locationVerified': true,
        'latitude': latitude,
        'longitude': longitude,
        'osmId': '$elementType/$elementId',
        'operator': tags['operator']?.toString(),
        'osmTags': tags,
        'specialties':
            tags['healthcare:speciality'] ?? tags['healthcare:specialty'],
        'medicalFacilities': tags['healthcare:facility'],
        'additionalServices':
            tags['healthcare:services'] ?? tags['healthcare:service'],
      });
    }

    return discovered;
  }
}

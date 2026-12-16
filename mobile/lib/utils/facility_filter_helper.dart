import 'dart:math' as math;

import '../data/surabaya_facilities_catalog.dart';

/// Helper pemetaan, penggabungan, dan penyaringan fasilitas kesehatan.
class FacilityFilterHelper {
  FacilityFilterHelper._();

  static String advancedFilterKey(String group, String option) =>
      '$group::$option';

  static String advancedFilterLabel(String key) {
    final separator = key.indexOf('::');
    return separator < 0 ? key : key.substring(separator + 2);
  }

  static Map<String, dynamic> mapDatabaseFacility(Map<String, dynamic> raw) {
    final rawType = raw['type']?.toString().trim().toLowerCase() ?? '';
    String category;

    switch (rawType) {
      case 'hospital':
      case 'rumah sakit':
      case 'rs':
        category = 'Rumah Sakit';
        break;
      case 'clinic':
      case 'klinik':
      case 'clinic_pratama':
      case 'clinic_utama':
        category = 'Klinik';
        break;
      case 'puskesmas':
      case 'community_health_center':
        category = 'Puskesmas';
        break;
      default:
        category = 'Fasilitas Kesehatan';
    }

    final rawServices = raw['services'];
    final services = <Map<String, dynamic>>[];
    if (rawServices is List) {
      for (final item in rawServices) {
        if (item is Map) {
          services.add(Map<String, dynamic>.from(item));
        }
      }
    }

    final serviceNames = services
        .map((service) {
          final name = service['name']?.toString().trim() ?? '';
          final specialty = service['specialty']?.toString().trim() ?? '';
          if (name.isEmpty) return specialty;
          if (specialty.isEmpty ||
              specialty.toLowerCase() == name.toLowerCase()) {
            return name;
          }
          return '$name — $specialty';
        })
        .where((value) => value.isNotEmpty)
        .toList(growable: false);

    final name = raw['name']?.toString().trim() ?? '';
    final address = raw['address']?.toString().trim() ?? '';
    final phone = raw['phone']?.toString().trim() ?? '';
    final rawHours = raw['operational_hours'];
    final hoursText = rawHours is Map
        ? rawHours.entries
              .map((entry) => '${entry.key}: ${entry.value}')
              .join(' • ')
        : rawHours?.toString();

    return {
      'name': name.isEmpty ? 'Fasilitas Kesehatan' : name,
      'type': category,
      'category': category,
      'address': address.isEmpty ? 'Alamat belum tersedia' : address,
      'phone': phone.isEmpty ? null : phone,
      'beds': 'Informasi tempat tidur belum tersedia',
      'queue': 'Informasi antrean belum tersedia',
      'service': serviceNames.isEmpty
          ? 'Layanan belum tercatat di database RujukKu.'
          : serviceNames.join(' • '),
      'specialties': services
          .map((service) => service['specialty'])
          .where((value) => value != null && value.toString().trim().isNotEmpty)
          .toList(growable: false),
      'medicalFacilities': serviceNames,
      'additionalServices': services
          .map((service) => service['description'])
          .where((value) => value != null && value.toString().trim().isNotEmpty)
          .toList(growable: false),
      'bpjs': raw['bpjs_accepted'],
      'open24Hours': raw['emergency_24_hours'],
      'operationalHours': hoursText,
      'latitude': raw['latitude'] is num
          ? (raw['latitude'] as num).toDouble()
          : double.tryParse(raw['latitude']?.toString() ?? ''),
      'longitude': raw['longitude'] is num
          ? (raw['longitude'] as num).toDouble()
          : double.tryParse(raw['longitude']?.toString() ?? ''),
      'description': raw['description'],
      'source': 'Database RujukKu',
      'locationVerified': false,
      'isDatabaseFacility': true,
      'databaseFacilityId': int.tryParse(raw['id']?.toString() ?? ''),
      'databaseFacilityCode': raw['code']?.toString(),
      'databaseServices': services,
    };
  }

  static void mergeDatabaseFacilities(
    List<Map<String, dynamic>> catalog,
    List<Map<String, dynamic>> databaseFacilities,
  ) {
    for (final databaseFacility in databaseFacilities) {
      final matchIndex = findCatalogFacilityMatch(catalog, databaseFacility);

      if (matchIndex < 0) {
        catalog.insert(0, databaseFacility);
        continue;
      }

      // Jika nama sudah ada dalam katalog lokal/OSM, tautkan record DB ke
      // entri tersebut dan pertahankan koordinat/sumber geografisnya.
      final existing = catalog[matchIndex];
      existing['databaseFacilityId'] = databaseFacility['databaseFacilityId'];
      existing['databaseFacilityCode'] =
          databaseFacility['databaseFacilityCode'];
      existing['databaseServices'] = databaseFacility['databaseServices'];
      existing['isDatabaseFacility'] = true;

      for (final key in const [
        'specialties',
        'medicalFacilities',
        'additionalServices',
      ]) {
        final currentValues = existing[key];
        final databaseValues = databaseFacility[key];
        final combined = <String>{};
        if (currentValues is Iterable) {
          combined.addAll(
            currentValues
                .where((value) => value != null)
                .map((value) => value.toString().trim())
                .where((value) => value.isNotEmpty),
          );
        } else if (currentValues != null) {
          combined.add(currentValues.toString().trim());
        }
        if (databaseValues is Iterable) {
          combined.addAll(
            databaseValues
                .where((value) => value != null)
                .map((value) => value.toString().trim())
                .where((value) => value.isNotEmpty),
          );
        } else if (databaseValues != null) {
          combined.add(databaseValues.toString().trim());
        }
        if (combined.isNotEmpty) existing[key] = combined.toList();
      }

      final databasePhone = databaseFacility['phone']?.toString() ?? '';
      final currentPhone = existing['phone']?.toString() ?? '';
      if (currentPhone.trim().isEmpty && databasePhone.trim().isNotEmpty) {
        existing['phone'] = databasePhone;
      }

      for (final metadataKey in const [
        'latitude',
        'longitude',
        'bpjs',
        'open24Hours',
        'operationalHours',
        'description',
      ]) {
        final currentValue = existing[metadataKey];
        final databaseValue = databaseFacility[metadataKey];
        final hasCurrentValue =
            currentValue != null && currentValue.toString().trim().isNotEmpty;
        if (!hasCurrentValue && databaseValue != null) {
          existing[metadataKey] = databaseValue;
        }
      }

      final currentAddress = existing['address']?.toString() ?? '';
      final databaseAddress = databaseFacility['address']?.toString() ?? '';
      if ((currentAddress.trim().isEmpty ||
              currentAddress.toLowerCase().contains('perlu diverifikasi') ||
              currentAddress.toLowerCase().contains('alamat belum')) &&
          databaseAddress.trim().isNotEmpty) {
        existing['address'] = databaseAddress;
      }

      final databaseService = databaseFacility['service']?.toString() ?? '';
      if (databaseService.trim().isNotEmpty &&
          !databaseService.toLowerCase().contains('belum tercatat')) {
        existing['databaseServiceSummary'] = databaseService;
      }
    }
  }

  static ({int addedCount, int matchedCount}) mergeOsmFacilities(
    List<Map<String, dynamic>> catalog,
    List<Map<String, dynamic>> osmFacilities,
  ) {
    var matchedCount = 0;
    var addedCount = 0;

    for (final osmFacility in osmFacilities) {
      final matchIndex = findCatalogFacilityMatch(catalog, osmFacility);

      if (matchIndex >= 0) {
        final existing = catalog[matchIndex];
        if (existing['latitude'] is! num || existing['longitude'] is! num) {
          existing['latitude'] = osmFacility['latitude'];
          existing['longitude'] = osmFacility['longitude'];
          existing['locationVerified'] = true;
          existing['osmId'] = osmFacility['osmId'];
          matchedCount++;
        }

        final currentAddress = existing['address']?.toString() ?? '';
        final osmAddress = osmFacility['address']?.toString() ?? '';
        if (osmAddress.isNotEmpty &&
            (currentAddress.contains('perlu diverifikasi') ||
                currentAddress == 'Surabaya, Jawa Timur' ||
                currentAddress.startsWith('Alamat belum'))) {
          existing['address'] = osmAddress;
        }

        if (osmFacility['open24Hours'] == true) {
          existing['open24Hours'] = true;
        }
        if (osmFacility['bpjs'] == true) {
          existing['bpjs'] = true;
        }
        if (osmFacility['osmTags'] is Map) {
          existing['osmTags'] = osmFacility['osmTags'];
          existing['specialties'] ??= osmFacility['specialties'];
          existing['medicalFacilities'] ??= osmFacility['medicalFacilities'];
          existing['additionalServices'] ??= osmFacility['additionalServices'];
        }
        existing['osmSource'] = 'OpenStreetMap contributors';
        continue;
      }

      catalog.add(osmFacility);
      addedCount++;
    }

    return (addedCount: addedCount, matchedCount: matchedCount);
  }

  static String? classifyOsmFacility(String name, Map<String, dynamic> tags) {
    final lowerName = name.toLowerCase();
    final amenity = tags['amenity']?.toString().toLowerCase() ?? '';
    final healthcare = tags['healthcare']?.toString().toLowerCase() ?? '';

    if (lowerName.contains('puskesmas') || lowerName.contains('pustu')) {
      return 'Puskesmas';
    }
    if (amenity == 'hospital' ||
        healthcare == 'hospital' ||
        lowerName.contains('rumah sakit') ||
        RegExp(r'\b(rsud|rsup|rspal|rsal|rsia)\b').hasMatch(lowerName)) {
      return 'Rumah Sakit';
    }
    if (amenity == 'clinic' ||
        healthcare == 'clinic' ||
        lowerName.contains('klinik')) {
      return 'Klinik';
    }
    return null;
  }

  static String addressFromOsmTags(Map<String, dynamic> tags) {
    final fullAddress = tags['addr:full']?.toString().trim() ?? '';
    if (fullAddress.isNotEmpty) return fullAddress;

    final street = tags['addr:street']?.toString().trim() ?? '';
    final houseNumber = tags['addr:housenumber']?.toString().trim() ?? '';
    final suburb = tags['addr:suburb']?.toString().trim() ?? '';
    final district =
        tags['addr:city']?.toString().trim() ??
        tags['addr:district']?.toString().trim() ??
        '';
    final parts = <String>[
      if (street.isNotEmpty)
        [street, houseNumber].where((part) => part.isNotEmpty).join(' No. '),
      if (suburb.isNotEmpty) suburb,
      if (district.isNotEmpty) district,
    ];
    if (parts.isEmpty) return 'Alamat belum tercantum di OpenStreetMap';
    return parts.join(', ');
  }

  static String normalizeFacilityName(String value) {
    return value
        .toLowerCase()
        .replaceAll(
          RegExp(
            r'\b(rumah sakit umum daerah|rumah sakit umum|rumah sakit|rsud|rsup|rspal|rsal|rsia|rs|puskesmas|klinik utama|klinik pratama|klinik|dr|dokter|umum|daerah|surabaya)\b',
          ),
          ' ',
        )
        .replaceAll(RegExp(r'[^a-z0-9]+'), ' ')
        .trim()
        .replaceAll(RegExp(r'\s+'), ' ');
  }

  static int findCatalogFacilityMatch(
    List<Map<String, dynamic>> catalog,
    Map<String, dynamic> targetFacility,
  ) {
    final targetCategory = targetFacility['category']?.toString();
    final targetName = normalizeFacilityName(
      targetFacility['name']?.toString() ?? '',
    );
    if (targetName.isEmpty) return -1;

    final targetTokens = targetName
        .split(' ')
        .where((token) => token.isNotEmpty)
        .toSet();

    for (var index = 0; index < catalog.length; index++) {
      final candidate = catalog[index];
      if (candidate['category'] != targetCategory) continue;

      final candidateName = normalizeFacilityName(
        candidate['name']?.toString() ?? '',
      );
      if (candidateName.isEmpty) continue;
      if (candidateName == targetName) return index;

      final candidateTokens = candidateName
          .split(' ')
          .where((token) => token.isNotEmpty)
          .toSet();
      if (targetTokens.length < 2 || candidateTokens.length < 2) continue;

      final sharedTokens = targetTokens.intersection(candidateTokens).length;
      final similarity =
          sharedTokens / math.max(targetTokens.length, candidateTokens.length);
      if (sharedTokens >= 2 && similarity >= 0.82) return index;
    }
    return -1;
  }

  static String _filterValueText(Object? value) {
    if (value == null) return '';
    if (value is Iterable) return value.join(' ');
    return value.toString();
  }

  static String _humanizeServiceTag(String value) {
    final normalized = value
        .trim()
        .replaceAll('_', ' ')
        .replaceAll('-', ' ')
        .replaceAll(RegExp(r'\s+'), ' ');
    if (normalized.isEmpty) return '';

    const knownLabels = <String, String>{
      'cardiology': 'Jantung dan Pembuluh Darah',
      'cardiac': 'Jantung dan Pembuluh Darah',
      'internal medicine': 'Penyakit Dalam',
      'general internal medicine': 'Penyakit Dalam',
      'paediatrics': 'Kesehatan Anak',
      'pediatrics': 'Kesehatan Anak',
      'paediatric': 'Kesehatan Anak',
      'pediatric': 'Kesehatan Anak',
      'dentistry': 'Kesehatan Gigi dan Mulut',
      'dental': 'Kesehatan Gigi dan Mulut',
      'neurology': 'Saraf',
      'neurological': 'Saraf',
      'ophthalmology': 'Mata',
      'ophthalmologist': 'Mata',
      'eye': 'Mata',
      'dermatology': 'Kulit dan Kelamin',
      'dermatovenereology': 'Kulit dan Kelamin',
      'aesthetic dermatology': 'Dermatologi Estetika',
      'obstetrics': 'Kebidanan dan Kandungan',
      'gynaecology': 'Kebidanan dan Kandungan',
      'gynecology': 'Kebidanan dan Kandungan',
      'obstetrics and gynaecology': 'Kebidanan dan Kandungan',
      'obstetrics and gynecology': 'Kebidanan dan Kandungan',
      'psychiatry': 'Kesehatan Jiwa',
      'mental health': 'Kesehatan Jiwa',
      'surgery': 'Bedah',
      'general surgery': 'Bedah',
      'otorhinolaryngology': 'THT',
      'ent': 'THT',
      'pulmonology': 'Paru',
      'respiratory': 'Paru',
      'orthopaedics': 'Ortopedi',
      'orthopedics': 'Ortopedi',
      'urology': 'Urologi',
      'oncology': 'Onkologi',
      'nephrology': 'Ginjal dan Hipertensi',
      'endocrinology': 'Endokrin',
      'gastroenterology': 'Pencernaan',
      'hematology': 'Hematologi',
      'rheumatology': 'Reumatologi',
      'geriatrics': 'Geriatri',
      'kidney': 'Ginjal dan Hipertensi',
      'renal medicine': 'Ginjal dan Hipertensi',
      'digestive diseases': 'Pencernaan',
      'gastrointestinal': 'Pencernaan',
      'anaesthetics': 'Anestesi',
      'anesthetics': 'Anestesi',
      'anesthesiology': 'Anestesi',
      'pathology': 'Patologi',
      'radiology': 'Radiologi',
      'general practice': 'Dokter Umum',
      'general practitioner': 'Dokter Umum',
      'general': 'Dokter Umum',
      'family medicine': 'Kedokteran Keluarga',
      'family practice': 'Kedokteran Keluarga',
    };

    final key = normalized.toLowerCase();
    if (knownLabels.containsKey(key)) return knownLabels[key]!;

    const ignoredTags = {
      'yes',
      'no',
      'unknown',
      'doctor',
      'biology',
      'mother child',
      'mother and child',
      'mother child hospital',
      'mother and child hospital',
      'hospital',
      'clinic',
      'medical centre',
      'medical center',
    };
    if (ignoredTags.contains(key)) return '';

    return '';
  }

  static Map<String, Set<String>> serviceFilterAttributes(
    Map<String, dynamic> facility,
  ) {
    final result = <String, Set<String>>{
      for (final group in advancedFilterGroupOrder) group: <String>{},
    };

    final serviceText = [
      facility['service'],
      facility['medicalFacilities'],
      facility['additionalServices'],
    ].map(_filterValueText).join(' ').toLowerCase();

    final rawTags = facility['osmTags'];
    final tags = rawTags is Map
        ? Map<String, dynamic>.from(rawTags)
        : <String, dynamic>{};

    final emergencyText = [
      serviceText,
      tags['emergency'],
      tags['healthcare:emergency'],
      tags['emergency_service'],
      tags['healthcare:services'],
      tags['healthcare:service'],
    ].map(_filterValueText).join(' ').toLowerCase();

    if (RegExp(
          r'\b(igd|ugd|emergency department|emergency room|gawat darurat)\b',
        ).hasMatch(emergencyText) ||
        const {
          'yes',
          'designated',
          'emergency_ward',
          'emergency',
        }.contains(tags['emergency']?.toString().toLowerCase())) {
      result['Layanan Darurat']!.add('IGD / UGD');
    }

    final ambulanceText = [
      tags['amenity'],
      tags['emergency'],
      tags['emergency:ambulance'],
      tags['healthcare:emergency'],
    ].map(_filterValueText).join(' ').toLowerCase();
    if (ambulanceText.contains('ambulance') ||
        ambulanceText.contains('ambulans')) {
      result['Layanan Darurat']!.add('Layanan Ambulans');
    }

    final category = facility['category']?.toString();

    if (category == 'Rumah Sakit' ||
        category == 'Puskesmas' ||
        category == 'Klinik') {
      result['Fasilitas Medis']!.add('Rawat Jalan');
    }
    if (category == 'Rumah Sakit') {
      result['Fasilitas Medis']!.add('Rawat Inap');
    }

    final medicalText = [
      serviceText,
      facility['medicalFacilities'],
      tags['healthcare'],
      tags['amenity'],
      tags['healthcare:facility'],
      tags['healthcare:services'],
      tags['healthcare:service'],
      tags['healthcare:diagnostics'],
      tags['medical_facility'],
      tags['medical_facilities'],
      tags['facilities'],
    ].map(_filterValueText).join(' ').toLowerCase();

    final medicalRules = <String, RegExp>{
      'Rawat Inap': RegExp(
        r'\b(rawat inap|inpatient|hospitalisation|hospitalization)\b',
      ),
      'Rawat Jalan': RegExp(r'\b(rawat jalan|outpatient|ambulatory care)\b'),
      'Laboratorium': RegExp(
        r'\b(laboratorium|laboratory|clinical lab|lab test)\b',
      ),
      'Radiologi': RegExp(
        r'\b(radiologi|radiology|x[ -]?ray|ultrasound|mri|ct scan|medical imaging)\b',
      ),
      'Farmasi / Apotek': RegExp(r'\b(farmasi|apotek|pharmacy|dispensary)\b'),
      'Ruang Operasi': RegExp(
        r'\b(ruang operasi|operating theatre|operating room|operating theater)\b',
      ),
      'ICU': RegExp(r'\b(icu|intensive care unit)\b'),
      'NICU': RegExp(r'\b(nicu|neonatal intensive care)\b'),
      'PICU': RegExp(
        r'\b(picu|paediatric intensive care|pediatric intensive care)\b',
      ),
      'Hemodialisis': RegExp(
        r'\b(hemodialisis|haemodialysis|hemodialysis|dialysis)\b',
      ),
      'Rehabilitasi Medik': RegExp(
        r'\b(rehabilitasi medik|medical rehabilitation|physiotherapy|fisioterapi)\b',
      ),
      'Bank Darah': RegExp(r'\b(bank darah|blood bank|blood transfusion)\b'),
    };
    for (final entry in medicalRules.entries) {
      if (entry.value.hasMatch(medicalText)) {
        result['Fasilitas Medis']!.add(entry.key);
      }
    }

    final specialtiesRaw = [
      facility['specialties'],
      facility['specialty'],
      tags['healthcare:speciality'],
      tags['healthcare:specialty'],
      tags['healthcare:speciality:en'],
    ].map(_filterValueText).where((value) => value.trim().isNotEmpty).join(';');

    for (final rawSpecialty in specialtiesRaw.split(RegExp(r'[;,|]'))) {
      final label = _humanizeServiceTag(rawSpecialty);
      if (label.isNotEmpty) {
        result['Layanan Spesialis']!.add(label);
      }
    }

    final additionalText = [
      serviceText,
      facility['additionalServices'],
      tags['healthcare:services'],
      tags['healthcare:service'],
      tags['healthcare:speciality:additional'],
    ].map(_filterValueText).join(' ').toLowerCase();

    final additionalRules = <String, RegExp>{
      'Kesehatan Ibu dan Anak': RegExp(
        r'(ibu dan anak|maternal and child|child health|\bkia\b)',
      ),
      'Persalinan': RegExp(
        r'\b(persalinan|maternity|childbirth|delivery service)\b',
      ),
      'Pemeriksaan Kehamilan': RegExp(
        r'\b(pemeriksaan kehamilan|antenatal|prenatal care)\b',
      ),
      'Imunisasi': RegExp(
        r'\b(imunisasi|immuni[sz]ation|vaccination|vaksinasi)\b',
      ),
      'Pemeriksaan Kesehatan': RegExp(
        r'\b(medical check[ -]?up|\bmcu\b|pemeriksaan kesehatan berkala)',
      ),
      'Konsultasi Gizi': RegExp(
        r'\b(konsultasi gizi|nutrition counselling|nutrition counseling|dietitian)\b',
      ),
      'Telekonsultasi': RegExp(
        r'\b(telekonsultasi|telemedicine|teleconsultation)\b',
      ),
    };
    for (final entry in additionalRules.entries) {
      if (entry.value.hasMatch(additionalText)) {
        result['Pelayanan Tambahan']!.add(entry.key);
      }
    }

    final normalizedSpecialtyText = specialtiesRaw.toLowerCase();
    if (RegExp(
      r'mother[ _-]?(and[ _-]?)?child',
    ).hasMatch(normalizedSpecialtyText)) {
      result['Pelayanan Tambahan']!.add('Kesehatan Ibu dan Anak');
    }
    if (RegExp(r'\b(aesthetic|cosmetic)\b').hasMatch(normalizedSpecialtyText)) {
      result['Pelayanan Tambahan']!.add('Layanan Estetika Medis');
    }

    return result;
  }

  static Map<String, Set<String>> availableAdvancedFilterOptions(
    List<Map<String, dynamic>> facilities,
  ) {
    final collected = <String, Set<String>>{
      for (final group in advancedFilterGroupOrder) group: <String>{},
    };

    for (final facility in facilities) {
      final attributes = serviceFilterAttributes(facility);
      for (final group in advancedFilterGroupOrder) {
        collected[group]!.addAll(attributes[group] ?? const <String>{});
      }
    }

    return collected;
  }

  static bool matchesAdvancedServiceFilters(
    Map<String, dynamic> facility,
    Set<String> selectedAdvancedFilters,
  ) {
    if (selectedAdvancedFilters.isEmpty) return true;

    final attributes = serviceFilterAttributes(facility);
    for (final group in advancedFilterGroupOrder) {
      final selectedInGroup = selectedAdvancedFilters
          .where((key) => key.startsWith('$group::'))
          .map((key) => key.substring(group.length + 2))
          .toSet();
      if (selectedInGroup.isEmpty) continue;

      final facilityOptions = attributes[group] ?? const <String>{};
      if (!selectedInGroup.any(facilityOptions.contains)) return false;
    }
    return true;
  }

  static List<Map<String, dynamic>> filterFacilities(
    List<Map<String, dynamic>> facilities, {
    required String query,
    required String selectedFilter,
    required Set<String> selectedAdvancedFilters,
  }) {
    final normalizedQuery = query.trim().toLowerCase();

    return facilities.where((facility) {
      final searchableText = [
        facility['name'],
        facility['address'],
        facility['type'],
        facility['category'],
        facility['service'],
        facility['phone'],
        facility['operationalHours'],
        facility['specialties'],
        facility['medicalFacilities'],
        facility['additionalServices'],
        if (facility['osmTags'] is Map)
          (facility['osmTags'] as Map).values.join(' '),
      ].where((value) => value != null).join(' ').toLowerCase();

      final matchesSearch = searchableText.contains(normalizedQuery);
      final type = facility['type'].toString();
      var matchesFilter = true;

      switch (selectedFilter) {
        case 'Tipe A':
          matchesFilter =
              facility['category'] == 'Rumah Sakit' &&
              type.startsWith('Tipe A');
          break;
        case 'Tipe B':
          matchesFilter =
              facility['category'] == 'Rumah Sakit' &&
              type.startsWith('Tipe B');
          break;
        case 'Puskesmas':
          matchesFilter = facility['category'] == 'Puskesmas';
          break;
        case 'Klinik':
          matchesFilter = facility['category'] == 'Klinik';
          break;
        case 'Buka 24 Jam':
          matchesFilter = facility['open24Hours'] == true;
          break;
        case 'BPJS Aktif':
          matchesFilter = facility['bpjs'] == true;
          break;
      }

      final matchesAdvanced = matchesAdvancedServiceFilters(
        facility,
        selectedAdvancedFilters,
      );
      return matchesSearch && matchesFilter && matchesAdvanced;
    }).toList();
  }
}

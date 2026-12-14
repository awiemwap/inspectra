import 'package:flutter/material.dart';
import 'api.dart';
String tr(BuildContext c,String indonesia,String english) =>
    Localizations.localeOf(c).languageCode=='en'?english:indonesia;

String message(BuildContext c,Object error) {
  if(error is! ApiError) return tr(c,'Terjadi kesalahan perangkat. Coba lagi.','Device error. Try again.');
  final e=error;
  switch(e.code) {
    case 'biometric_required': return tr(c,'Buka sesi tersimpan menggunakan biometrik, atau lupakan sesi dan login dengan kata sandi.','Unlock the saved session with biometrics, or forget it and sign in with your password.');
    case 'push_firebase_init': return tr(c,'Firebase belum terpasang di APK. Periksa google-services.json dan plugin Gradle, lalu build ulang.','Firebase is not initialized. Check google-services.json and Gradle plugin, then rebuild.');
    case 'push_project_mismatch': return tr(c,'Project Firebase APK berbeda dengan backend.','Firebase project differs between APK and backend.');
    case 'push_backend_config': return tr(c,'Konfigurasi Firebase server belum valid. Jalankan inspectra:push:diagnose.','Server Firebase configuration is invalid. Run inspectra:push:diagnose.');
    case 'push_token_failed': return tr(c,'Token FCM gagal diperoleh. Periksa internet, Google Play Services, dan konfigurasi Firebase.','FCM token failed. Check connectivity, Google Play Services and Firebase configuration.');
    case 'push_test_failed': return tr(c,'FCM menolak uji kirim. Periksa project, IAM, dan akses server ke Google.','FCM rejected the test. Check project, IAM and server access to Google.');
    case 'push_not_registered': return tr(c,'Perangkat belum terdaftar. Aktifkan push terlebih dahulu.','Device is not registered. Enable push first.');
    case 'push_register_failed': return tr(c,'Pendaftaran token ke server gagal. Coba sinkronisasi lagi.','Token registration failed. Retry synchronization.');
    case 'offline_limit': return tr(c,'Batas paket offline tercapai. Sinkronkan atau batalkan paket yang belum digunakan.','Offline package limit reached. Sync or cancel unused packages.');
    case 'offline_expired': case 'offline_time_invalid': return tr(c,'Waktu paket, jam perangkat, atau durasi tidak valid. Bukti tetap tersimpan lokal.','Package time, device clock or duration is invalid. Evidence remains local.');
    case 'offline_template_unsupported': return tr(c,'Checklist ini memerlukan alur online (misalnya tanda tangan wajib atau terlalu banyak foto).','This checklist requires the online workflow (such as required signatures or too many photos).');
    case 'offline_qr_required': return tr(c,'Aset belum memiliki QR aktif.','The asset needs an active QR.');
    case 'offline_route_changed': case 'offline_task_changed': return tr(c,'Rute atau penugasan berubah. Hubungi supervisor; bukti tidak dihapus otomatis.','Route or assignment changed. Contact your supervisor; evidence is not automatically deleted.');
    case 'offline_storage_full': return tr(c,'Penyimpanan offline mencapai batas. Sinkronkan paket lain terlebih dahulu.','Offline storage limit reached. Sync another package first.');
    case 'push_permission': return tr(c,'Izinkan notifikasi melalui pengaturan Android.','Allow notifications in Android settings.');
    case 'push_unavailable': case 'push_disabled': return tr(c,'Push belum dapat digunakan. Periksa konfigurasi Firebase dan server.','Push is unavailable. Check Firebase and server configuration.');
    case 'patrol_denied': case 'patrol_unavailable': return tr(c,'Patroli tidak aktif atau paket/geofence/rute belum memenuhi syarat.','Patrol is disabled or plan/geofence/route is not eligible.');
    case 'patrol_too_fast': return tr(c,'Waktu minimum belum terpenuhi. Tunggu sesuai waktu server.','Minimum time not met. Wait according to server time.');
    case 'patrol_not_active': return tr(c,'Patroli tidak aktif atau durasinya habis.','Patrol is inactive or expired.');
    case 'patrol_wrong_checkpoint': return tr(c,'QR bukan checkpoint berikutnya. Ikuti urutan rute.','QR is not the next checkpoint. Follow route order.');
    case 'patrol_location_invalid': return tr(c,'GPS tidak valid, tidak baru, atau mock location terdeteksi.','Invalid, stale or mocked GPS location.');
    case 'patrol_outside_geofence': return tr(c,'Posisi belum berada dalam geofence atau akurasi buruk.','Outside geofence or poor location accuracy.');
    case 'patrol_challenge_expired': return tr(c,'Tantangan checkpoint kedaluwarsa. Pindai ulang.','Checkpoint challenge expired. Scan again.');
    case 'patrol_photo_required': return tr(c,'Foto kamera wajib.','Camera photo is required.');
    case 'patrol_photo_reused': return tr(c,'Foto yang sama sudah pernah digunakan. Ambil foto baru.','This exact photo was already used. Capture a new photo.');
    case 'patrol_incomplete': return tr(c,'Masih ada checkpoint yang belum tercatat.','Some checkpoints are not recorded yet.');

    case 'apar_backend_required': return tr(c,'Backend belum mendukung menu APAR. Administrator perlu memasang v0.15.2.','The backend does not support the extinguisher menu. Ask the administrator to deploy v0.15.2.');
    case 'apar_type_required': return tr(c,'Pilih satu hingga 25 jenis APAR.','Choose one to 25 extinguisher types.');
    case 'apar_wrong_type': return tr(c,'QR aset ini bukan jenis APAR yang Anda pilih.','This QR asset is not one of the selected extinguisher types.');
    case 'apar_filter_mismatch': return tr(c,'Server belum mendukung filter APAR yang benar. Perbarui backend.','The server did not apply the extinguisher filter. Upgrade the backend.');
    case 'asset_types_limit': return tr(c,'Jenis aset terlalu banyak untuk pemilih APAR. Hubungi administrator.','Too many asset types for the extinguisher selector. Contact the administrator.');
    case 'invalid_base': return tr(c,'Alamat API tidak valid. Gunakan HTTPS atau konfigurasi debug LAN.','Invalid API URL. Use HTTPS or LAN debug configuration.');
    case 'network': case 'timeout': return tr(c,'Koneksi terputus atau waktu habis. Periksa jaringan.','Network interrupted or timed out. Check your connection.');
    case 'redirect_blocked': return tr(c,'Redirect ditolak. Periksa alamat API.','Redirect blocked. Check API URL.');
    case 'tenant_selection_required': return tr(c,'Pilih organisasi yang akan digunakan.','Choose your organization.');
    case 'device_limit': return tr(c,'Batas perangkat tercapai. Hubungi administrator.','Device limit reached. Contact your administrator.');
    case 'invalid_credentials': return tr(c,'Email atau kata sandi tidak cocok.','Email or password is incorrect.');
    case 'api_access_denied': return tr(c,'Akun benar, tetapi tidak memiliki paket tenant dengan akses API aktif. Minta administrator memeriksa fitur api.external dan langganan.','Credentials accepted, but no tenant with active API access. Ask an administrator to check api.external and the subscription.');
    case 'tenant_access_denied': return tr(c,'Keanggotaan atau organisasi tidak aktif. Hubungi administrator.','Membership or organization is inactive. Contact an administrator.');
    case 'email_verification_required': return tr(c,'Verifikasi email di portal web sebelum masuk.','Verify your email in the web portal before signing in.');
    case 'https_required': return tr(c,'Server menolak HTTPS pada koneksi internal. Administrator perlu memeriksa konfigurasi reverse proxy.','Server rejected HTTPS on the internal connection. Ask the administrator to check the reverse proxy.');
    case 'session_verification_failed': return tr(c,'Login diterima tetapi verifikasi token gagal. Administrator perlu memeriksa penerusan header Authorization dan sesi API.','Login accepted but token verification failed. Ask the administrator to check Authorization forwarding and the API session.');
    case 'session_mismatch': return tr(c,'Identitas sesi berbeda. Masuk kembali.','Session identity mismatch. Sign in again.');
    case 'secure_storage_failed': return tr(c,'Penyimpanan sesi aman bermasalah. Periksa perangkat dan coba lagi.','Secure session storage failed. Check your device and retry.');
    case 'unexpected_public_me': return tr(c,'Endpoint identitas tidak memberikan respons autentikasi yang diharapkan. Hubungi administrator.','Identity endpoint did not enforce authentication as expected. Contact the administrator.');
    case 'invalid_response': return tr(c,'Respons server bukan JSON API yang valid. Periksa deployment, konfigurasi proxy atau Cloudflare.','Server did not return valid API JSON. Check deployment, proxy or Cloudflare configuration.');
    case 'api_disabled': return tr(c,'API belum diaktifkan. Hubungi administrator.','API is disabled. Contact your administrator.');
    case 'stale_revision': return tr(c,'Data berubah di server. Muat ulang dan periksa jawaban terbaru.','Server data changed. Reload and review the latest answers.');
    case 'operation_conflict': return tr(c,'Konflik operasi. Muat ulang status server.','Operation conflict. Reload server status.');
    case 'quota_exceeded': return tr(c,'Kuota paket tidak mencukupi.','Plan quota exceeded.');
    case 'invalid_qr': return tr(c,'QR tidak valid atau bukan milik server ini.','Invalid QR or wrong server.');
    case 'location_disabled': return tr(c,'Aktifkan layanan lokasi.','Enable location services.');
    case 'location_permission': return tr(c,'Izin lokasi diperlukan. Periksa pengaturan aplikasi.','Location permission required. Check app settings.');
    case 'image_invalid': return tr(c,'Foto tidak valid atau melebihi 5 MB.','Invalid image or larger than 5 MB.');
  }
  if(e.status==401) return tr(c,'Sesi tidak valid atau kredensial salah. Silakan masuk.','Invalid session or credentials. Sign in.');
  if(e.status==403) return tr(c,'Akses ditolak. Periksa peran, paket atau mulai ulang sesi inspeksi.','Access denied. Check role, plan or resume the inspection.');
  if(e.status==404) return tr(c,'Data tidak tersedia.','Record unavailable.');
  if(e.status==422) {
    // Do not show arbitrary server messages containing private input.
    final field=e.details.keys.where((s)=>s=='location'||s=='qr'||s.startsWith('answers.')||s=='answers'||s=='image').toList();
    if(field.contains('location')) return tr(c,'Lokasi ditolak server. Pastikan berada di lokasi aset dengan GPS akurat.','Location rejected. Be at the asset with accurate GPS.');
    if(field.contains('qr')) return tr(c,'QR ditolak server. Pindai label aset yang benar.','QR rejected. Scan the correct asset label.');
    return tr(c,'Data belum valid. Periksa seluruh jawaban wajib dan bukti.','Validation failed. Check required answers and evidence.');
  }
  if(e.status==429) return tr(c,'Terlalu banyak permintaan. Tunggu sebelum mencoba lagi.','Too many requests. Wait before retrying.');
  return tr(c,'Permintaan gagal (${e.status}). Periksa status server.','Request failed (${e.status}). Check server status.');
}
String statusText(BuildContext c,String v) => switch(v) {
  'pending'=>tr(c,'Menunggu','Pending'), 'in_progress'=>tr(c,'Berlangsung','In progress'),
  'submitted'=>tr(c,'Diajukan','Submitted'), 'completed'=>tr(c,'Selesai','Completed'),
  'cancelled'=>tr(c,'Dibatalkan','Cancelled'), 'low'=>tr(c,'Rendah','Low'),
  'medium'=>tr(c,'Sedang','Medium'), 'high'=>tr(c,'Tinggi','High'),
  'critical'=>tr(c,'Kritis','Critical'),
  'pass'=>tr(c,'Baik','Pass'), 'fail'=>tr(c,'Tidak baik','Fail'), 'na'=>tr(c,'Tidak berlaku','N/A'),
  'yes'=>tr(c,'Ya','Yes'), 'no'=>tr(c,'Tidak','No'), _=>v,
};

/// Display only allowlisted codes; never surface response details, tokens or raw server text.
String diagnosticCode(Object error) {
  if(error is! ApiError)return 'device_error';
  const allowed={'invalid_base','network','timeout','redirect_blocked','tenant_selection_required',
    'device_limit','api_disabled','invalid_credentials','api_access_denied','tenant_access_denied',
    'email_verification_required','https_required','session_verification_failed','session_mismatch',
    'secure_storage_failed','apar_backend_required','apar_type_required','apar_wrong_type','apar_filter_mismatch','asset_types_limit','unexpected_public_me','invalid_response','unauthenticated',
    'push_permission','push_unavailable','push_disabled','push_firebase_init','push_project_mismatch','push_backend_config','push_token_failed','push_register_failed','push_test_failed','push_not_registered','offline_limit','offline_expired','offline_time_invalid','offline_template_unsupported','offline_qr_required','offline_route_changed','offline_task_changed','offline_storage_full','validation_failed','rate_limited','not_found','server_error','request_failed','forbidden',
    'feature_or_lifecycle_denied','stale_revision','operation_conflict','quota_exceeded'};
  return '${error.status==0?'CLIENT':error.status} · ${allowed.contains(error.code)?error.code:'request_failed'}';
}

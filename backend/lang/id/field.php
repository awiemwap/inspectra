<?php
return [
    'title'=>'Patroli & aplikasi lapangan','patrol'=>'Patroli keselamatan','enable_patrol'=>'Aktifkan patroli untuk Inspector',
    'patrol_help'=>'Rute berurutan menggunakan QR aset aktif dan geofence. Waktu dan validasi ditentukan server; rute baru berlaku untuk patroli berikutnya.',
    'min_minutes'=>'Durasi minimum (menit)','max_minutes'=>'Batas durasi (menit)','gap'=>'Jeda antartitik minimum (detik)',
    'checkpoints'=>'Checkpoint berurutan','checkpoint_help'=>'Pilih maksimal 30 aset berbeda dari 1.000 aset QR aktif pertama. Setiap aset wajib memiliki geofence saat patroli diaktifkan.',
    'choose_asset'=>'Pilih aset','add'=>'Tambah checkpoint','remove'=>'Hapus','photo_policy'=>'Foto bukti',
    'photo_help'=>'Foto Android baru dibatasi 100.000 byte, diberi waktu UTC server dan dihitung terhadap kuota penyimpanan paket. Foto pemeriksaan yang belum disetujui tidak dihapus otomatis. Perubahan retensi berlaku pada foto baru.',
    'require_photo'=>'Wajib foto pada setiap checkpoint patroli','photo_days'=>'Retensi foto baru (hari)',
    'announcement'=>'Pengumuman berjalan Android','show_announcement'=>'Tampilkan pengumuman','announcement_help'=>'Maksimal 250 karakter, teks biasa, tanpa informasi rahasia. Tampil setelah aplikasi mengambil pengaturan terbaru.',
    'save'=>'Simpan pengaturan','saved'=>'Pengaturan lapangan tersimpan.','reload'=>'Muat ulang',
    'invalid_route'=>'Rute, geofence, durasi, atau hak paket tidak memenuhi syarat.','invalid_announcement'=>'Pengumuman kosong atau paket tidak mengizinkan aplikasi.',
    'invalid_photo'=>'Foto tidak valid atau melebihi 100 KB.','history'=>'Riwayat patroli','history_help'=>'50 patroli terakhir tenant; waktu UTC. Bukti tidak menjamin seluruh area telah diperiksa.',
    'checked'=>'Checkpoint tercatat','completed'=>'Selesai','expired'=>'Kedaluwarsa','cancelled'=>'Dibatalkan','active'=>'Berlangsung','detail'=>'Detail',
    'close'=>'Tutup detail','no_patrols'=>'Belum ada patroli.','no_checks'=>'Belum ada checkpoint tercatat.','distance'=>'Jarak','accuracy'=>'Akurasi','photo_deleted'=>'Foto telah dihapus sesuai retensi; hash dan catatan tetap ada.',
];

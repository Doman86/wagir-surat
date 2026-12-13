class User {
  User({
    required this.id,
    required this.name,
    required this.email,
    this.roleName,
    this.roleLabel,
    this.jabatan,
    this.bagian,
    this.permissions = const [],
  });

  final int id;
  final String name;
  final String email;
  final String? roleName;
  final String? roleLabel;
  final String? jabatan;
  final String? bagian;
  final List<String> permissions;

  factory User.fromJson(Map<String, dynamic> json) {
    final role = json['role'] as Map<String, dynamic>?;
    return User(
      id: json['id'] as int,
      name: json['name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      roleName: role?['name']?.toString(),
      roleLabel: role?['label']?.toString(),
      jabatan: json['jabatan']?.toString(),
      bagian: json['bagian']?.toString(),
      permissions: (json['permissions'] as List?)?.map((e) => e.toString()).toList() ?? const [],
    );
  }

  bool hasPermission(String permission) => permissions.contains(permission);

  Map<String, dynamic> toJson() => {
        'id': id,
        'name': name,
        'email': email,
        'role': roleName == null ? null : {'name': roleName, 'label': roleLabel},
        'jabatan': jabatan,
        'bagian': bagian,
        'permissions': permissions,
      };
}

class SuratMasuk {
  SuratMasuk({
    required this.id,
    required this.nomorAgenda,
    this.nomorSurat,
    required this.asalSurat,
    this.pengirim,
    this.tanggalSurat,
    this.tanggalDiterima,
    required this.perihal,
    this.isiRingkas,
    this.sifat = 'biasa',
    required this.status,
    required this.statusLabel,
    this.jumlahTugas,
    this.jumlahTugasSelesai,
    this.createdAt,
  });

  final int id;
  final String nomorAgenda;
  final String? nomorSurat;
  final String asalSurat;
  final String? pengirim;
  final String? tanggalSurat;
  final String? tanggalDiterima;
  final String perihal;
  final String? isiRingkas;
  final String sifat;
  final String status;
  final String statusLabel;
  final int? jumlahTugas;
  final int? jumlahTugasSelesai;
  final String? createdAt;

  factory SuratMasuk.fromJson(Map<String, dynamic> json) => SuratMasuk(
        id: json['id'] as int,
        nomorAgenda: json['nomor_agenda']?.toString() ?? '-',
        nomorSurat: json['nomor_surat']?.toString(),
        asalSurat: json['asal_surat']?.toString() ?? '-',
        pengirim: json['pengirim']?.toString(),
        tanggalSurat: json['tanggal_surat']?.toString(),
        tanggalDiterima: json['tanggal_diterima']?.toString(),
        perihal: json['perihal']?.toString() ?? '-',
        isiRingkas: json['isi_ringkas']?.toString(),
        sifat: json['sifat']?.toString() ?? 'biasa',
        status: json['status']?.toString() ?? '',
        statusLabel: json['status_label']?.toString() ?? '',
        jumlahTugas: json['jumlah_tugas'] as int?,
        jumlahTugasSelesai: json['jumlah_tugas_selesai'] as int?,
        createdAt: json['created_at']?.toString(),
      );
}

class Tugas {
  Tugas({
    required this.id,
    required this.suratMasukId,
    this.nomorAgenda,
    this.perihal,
    this.asalSurat,
    this.kasiName,
    this.instruksiKhusus,
    required this.status,
    required this.statusLabel,
    this.tenggat,
    this.hasil,
    this.instruksiCamat,
    this.instruksiSekcam,
    this.canConfirm = false,
    this.canWork = false,
    this.dokumen = const [],
  });

  final int id;
  final int suratMasukId;
  final String? nomorAgenda;
  final String? perihal;
  final String? asalSurat;
  final String? kasiName;
  final String? instruksiKhusus;
  final String status;
  final String statusLabel;
  final String? tenggat;
  final String? hasil;
  final String? instruksiCamat;
  final String? instruksiSekcam;
  final bool canConfirm;
  final bool canWork;
  final List<Dokumen> dokumen;

  factory Tugas.fromJson(Map<String, dynamic> json) => Tugas(
        id: json['id'] as int,
        suratMasukId: json['surat_masuk_id'] as int,
        nomorAgenda: json['nomor_agenda']?.toString(),
        perihal: json['perihal']?.toString(),
        asalSurat: json['asal_surat']?.toString(),
        kasiName: (json['kasi'] as Map<String, dynamic>?)?['name']?.toString(),
        instruksiKhusus: json['instruksi_khusus']?.toString(),
        status: json['status']?.toString() ?? '',
        statusLabel: json['status_label']?.toString() ?? '',
        tenggat: json['tenggat']?.toString(),
        hasil: json['hasil']?.toString(),
        instruksiCamat: json['instruksi_camat']?.toString(),
        instruksiSekcam: json['instruksi_sekcam']?.toString(),
        canConfirm: json['can_confirm'] == true,
        canWork: json['can_work'] == true,
        dokumen: (json['dokumen'] as List?)?.map((e) => Dokumen.fromJson(e as Map<String, dynamic>)).toList() ?? const [],
      );
}

class Dokumen {
  Dokumen({required this.id, required this.namaAsli, required this.downloadUrl, this.mime});

  final int id;
  final String namaAsli;
  final String downloadUrl;
  final String? mime;

  factory Dokumen.fromJson(Map<String, dynamic> json) => Dokumen(
        id: json['id'] as int,
        namaAsli: json['nama_asli']?.toString() ?? 'Dokumen',
        downloadUrl: json['download_url']?.toString() ?? '',
        mime: json['mime']?.toString(),
      );
}

class Notifikasi {
  Notifikasi({required this.id, required this.title, required this.body, required this.isRead, this.suratMasukId, this.createdAt});

  final int id;
  final String title;
  final String body;
  final bool isRead;
  final int? suratMasukId;
  final String? createdAt;

  factory Notifikasi.fromJson(Map<String, dynamic> json) => Notifikasi(
        id: json['id'] as int,
        title: json['title']?.toString() ?? '',
        body: json['body']?.toString() ?? '',
        isRead: json['is_read'] == true,
        suratMasukId: json['surat_masuk_id'] as int?,
        createdAt: json['created_at']?.toString(),
      );
}

class DisposisiTahapan {
  DisposisiTahapan({required this.tahap, required this.namaPengguna, required this.instruksi, this.metode, this.tenggat, this.tanggal});

  final String tahap;
  final String namaPengguna;
  final String instruksi;
  final String? metode;
  final String? tenggat;
  final String? tanggal;

  factory DisposisiTahapan.fromJson(Map<String, dynamic> json) => DisposisiTahapan(
        tahap: json['tahap']?.toString() ?? '',
        namaPengguna: json['nama_pengguna']?.toString() ?? '-',
        instruksi: json['instruksi']?.toString() ?? '',
        metode: json['metode']?.toString(),
        tenggat: json['tenggat']?.toString(),
        tanggal: (json['acted_at'] ?? json['created_at'])?.toString(),
      );
}

class SuratMasukDetail {
  SuratMasukDetail({
    required this.surat,
    this.isiRingkas,
    this.catatan,
    this.tahapan = const [],
    this.penerima = const [],
    this.tugasSaya,
    this.dokumen = const [],
    this.riwayat = const [],
    this.permissions = const {},
  });

  final SuratMasuk surat;
  final String? isiRingkas;
  final String? catatan;
  final List<DisposisiTahapan> tahapan;
  final List<Tugas> penerima;
  final Tugas? tugasSaya;
  final List<Dokumen> dokumen;
  final List<Map<String, dynamic>> riwayat;
  final Map<String, dynamic> permissions;

  bool get canForward => permissions['forward_to_camat'] == true;
  bool get canDisposisiCamat => permissions['disposisi_camat'] == true;
  bool get canDisposisiSekcam => permissions['disposisi_sekcam'] == true;
  bool get canRemind => permissions['remind'] == true;
  bool get canUpdate => permissions['update'] == true;

  factory SuratMasukDetail.fromJson(Map<String, dynamic> json) {
    final disposisi = json['disposisi'] as Map<String, dynamic>?;
    return SuratMasukDetail(
      surat: SuratMasuk.fromJson(json),
      isiRingkas: json['isi_ringkas']?.toString(),
      catatan: json['catatan']?.toString(),
      tahapan: (disposisi?['tahapan'] as List?)?.map((e) => DisposisiTahapan.fromJson(e as Map<String, dynamic>)).toList() ?? const [],
      penerima: (json['penerima'] as List?)?.map((e) => Tugas.fromJson(e as Map<String, dynamic>)).toList() ?? const [],
      tugasSaya: json['tugas_saya'] == null ? null : Tugas.fromJson(json['tugas_saya'] as Map<String, dynamic>),
      dokumen: (json['dokumen'] as List?)?.map((e) => Dokumen.fromJson(e as Map<String, dynamic>)).toList() ?? const [],
      riwayat: (json['riwayat'] as List?)?.map((e) => Map<String, dynamic>.from(e as Map)).toList() ?? const [],
      permissions: Map<String, dynamic>.from(json['permissions'] as Map? ?? {}),
    );
  }
}

class KasiOption {
  KasiOption({required this.id, required this.name, this.jabatan});

  final int id;
  final String name;
  final String? jabatan;

  factory KasiOption.fromJson(Map<String, dynamic> json) => KasiOption(
        id: json['id'] as int,
        name: json['name']?.toString() ?? '',
        jabatan: json['jabatan']?.toString(),
      );
}

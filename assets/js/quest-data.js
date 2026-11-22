/**
 * SIBACA Real-Life Adventure
 * Konfigurasi Lengkap 10 Level Petualangan Detektif di Lingkungan Sekolah
 * 
 * Setiap quest dirancang dengan struktur data modular yang siap diintegrasikan
 * dengan backend PHP Native & database MySQL pada tahap produksi.
 */

const QUEST_LEVELS_DATA = [
  {
    id: 1,
    levelNumber: 1,
    title: "Benda yang Hilang",
    location: "Ruang Kelas",
    description: "Ada satu benda kecil di kelas yang membantu kita merapikan tulisan pensil. Ayo baca petunjuknya dan temukan benda yang cocok di kelas!",
    learningObjective: "Menemukan ciri benda dari bacaan, lalu mencocokkannya dengan benda nyata di kelas.",
    difficulty: "Mudah",
    estimatedMinutes: 10,
    equipment: ["Buku catatan detektif", "Pensil"],
    clues: [
      {
        label: "Petunjuk 1 · Ukuran & Warna",
        text: "Benda ini kecil dan berwarna biru (atau dibungkus kertas biru)."
      },
      {
        label: "Petunjuk 2 · Kegunaan",
        text: "Digunakan untuk menghapus tulisan pensil di buku tulis."
      },
      {
        label: "Petunjuk 3 · Tempat Simpan",
        text: "Biasanya disimpan rapi di dalam kotak pensil atau di atas meja belajar."
      }
    ],
    tasks: [
      "Minta izin guru sebelum memeriksa area meja belajar di kelas.",
      "Cari benda kecil berwarna biru yang terbuat dari karet lentur.",
      "Pastikan benda itu bisa menghapus goresan pensil.",
      "Amati saja dengan matamu, jangan mengambil barang teman tanpa izin.",
      "Kembali ke layar SIBACA untuk mengisi Laporan Detektif."
    ],
    questions: {
      prompt: "Berdasarkan petunjuk teks dan pengamatanmu di kelas, benda apakah yang sedang dicari?",
      options: [
        { value: "A", text: "Penggaris plastik panjang 30 cm" },
        { value: "B", text: "Penghapus pensil karet berwarna biru" },
        { value: "C", text: "Gunting kertas berujung tumpul" },
        { value: "D", text: "Botol lem cair berwarna bening" }
      ],
      correctOption: "B",
      comprehensionPrompt: "Tuliskan 2 ciri benda dari teks petunjuk yang membuktikan benda itu penghapus:"
    },
    hints: [
      "Petunjuk Tambahan: Ingat kegunaannya! Benda ini dipakai untuk membersihkan tulisan pensil, bukan untuk mengukur atau menggunting.",
      "Petunjuk Tambahan: Bahannya dari karet lentur dan ukurannya kecil, pas digenggam tangan."
    ],
    rewardXP: 100,
    badge: {
      id: "badge_1",
      name: "Detektif Pemula: Mata Elang",
      icon: "bi-eye-fill",
      color: "#0284c7",
      description: "Berhasil menemukan ciri benda dari bacaan dan mencocokkannya di kelas."
    },
    passCriteria: "Memilih jawaban B (Penghapus) serta menuliskan hasil pengamatan dan ciri benda.",
    safetyNotes: "Berjalanlah pelan di kelas dan minta izin guru. Jangan berlari, memanjat kursi, atau mengambil barang teman tanpa izin."
  },

  {
    id: 2,
    levelNumber: 2,
    title: "Buku Misterius",
    location: "Perpustakaan",
    description: "Ada buku pengetahuan alam tentang air dan bumi di perpustakaan. Ayo temukan bukunya di rak sains dan catat 1 fakta menarik di dalamnya!",
    learningObjective: "Mencari buku pengetahuan nyata di rak perpustakaan memakai kata kunci judul.",
    difficulty: "Mudah",
    estimatedMinutes: 15,
    equipment: ["Kartu perpustakaan", "Buku catatan detektif"],
    clues: [
      {
        label: "Petunjuk 1 · Letak Rak",
        text: "Buku ada di rak buku pengetahuan alam / sains (nomor 500)."
      },
      {
        label: "Petunjuk 2 · Gambar Sampul",
        text: "Sampulnya berwarna biru atau hijau dengan gambar air, sungai, atau bumi."
      },
      {
        label: "Petunjuk 3 · Kata Judul",
        text: "Judul bukunya memuat kata 'Air', 'Bumi', atau 'Lingkungan'."
      }
    ],
    tasks: [
      "Masuk ke perpustakaan dengan tenang dan sapa petugas perpustakaan dengan sopan.",
      "Pergi ke rak buku pengetahuan alam atau sains dengan izin petugas.",
      "Cari buku bersampul air atau bumi tanpa menarik buku dengan kasar.",
      "Buka halaman depan, lalu catat judul dan 1 fakta penting yang kamu baca.",
      "Kembalikan buku ke tempat semula dengan rapi, lalu kembali ke layar."
    ],
    questions: {
      prompt: "Berdasarkan kategori buku di perpustakaan, buku ensiklopedia sains tentang air termasuk jenis bacaan apa?",
      options: [
        { value: "A", text: "Buku fiksi cerita dongeng khayalan" },
        { value: "B", text: "Buku komik lelucon fiktif" },
        { value: "C", text: "Buku nonfiksi faktual yang memuat ilmu pengetahuan nyata" },
        { value: "D", text: "Buku kumpulan dongeng putri duyung" }
      ],
      correctOption: "C",
      comprehensionPrompt: "Tuliskan judul buku pengetahuan yang kamu temukan dan 1 fakta penting di dalamnya:"
    },
    hints: [
      "Petunjuk Tambahan: Buku pengetahuan (nonfiksi) berisi fakta nyata dan ilmu pengetahuan, bukan cerita khayalan.",
      "Petunjuk Tambahan: Rak sains menyimpan buku tentang alam yang dilengkapi daftar isi dan fakta."
    ],
    rewardXP: 120,
    badge: {
      id: "badge_2",
      name: "Detektif Pustaka: Pemburu Kata",
      icon: "bi-book-half",
      color: "#10b981",
      description: "Berhasil menemukan buku pengetahuan di perpustakaan memakai kata kunci."
    },
    passCriteria: "Memilih jawaban C (Buku nonfiksi faktual) dan mencatat fakta dari buku yang dibaca.",
    safetyNotes: "Minta izin petugas perpustakaan, berbicara pelan, jangan berlari, dan jangan memanjat rak buku tinggi."
  },

  {
    id: 3,
    levelNumber: 3,
    title: "Petunjuk Arah",
    location: "Koridor",
    description: "Ikuti petunjuk jalan dari depan pintu kelas menuju papan mading sekolah. Baca poster yang ada di sana dan temukan pesan ajakannya!",
    learningObjective: "Membaca dan mengikuti petunjuk arah berurutan untuk menemukan pesan di papan mading.",
    difficulty: "Sedang",
    estimatedMinutes: 12,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Petunjuk 1 · Langkah Awal",
        text: "Berdiri di depan pintu kelas, lalu berjalan tertib di sisi kiri koridor."
      },
      {
        label: "Petunjuk 2 · Lokasi Mading",
        text: "Cari papan mading utama yang menempel di dinding tengah koridor."
      },
      {
        label: "Petunjuk 3 · Isi Poster",
        text: "Baca poster kebersihan atau gemar membaca, lalu catat kalimat ajakannya."
      }
    ],
    tasks: [
      "Minta izin guru sebelum keluar ke koridor sekolah.",
      "Berjalan tenang di sisi kiri koridor agar tidak bertabrakan.",
      "Temukan papan mading sekolah dan baca poster yang terpajang.",
      "Catat 1 kalimat ajakan yang tertulis di mading tanpa melepas posternya.",
      "Kembali ke kelas untuk mengisi Laporan Detektif."
    ],
    questions: {
      prompt: "Berdasarkan instruksi yang kamu ikuti, di manakah letak papan mading dan apa ciri kalimat slogan informasinya?",
      options: [
        { value: "A", text: "Di koridor utama dengan kalimat ajakan yang singkat, jelas, dan mengajak tertib" },
        { value: "B", text: "Tersembunyi di dalam gudang gelap yang terkunci rapat" },
        { value: "C", text: "Di atas genteng sekolah tanpa ada tulisan" },
        { value: "D", text: "Di kolam ikan belakang sekolah" }
      ],
      correctOption: "A",
      comprehensionPrompt: "Tuliskan kalimat ajakan atau pesan poster yang kamu baca langsung di papan mading:"
    },
    hints: [
      "Petunjuk Tambahan: Papan mading selalu dipasang di dinding koridor yang terang agar mudah dibaca semua siswa.",
      "Petunjuk Tambahan: Kalimat slogan berisi ajakan singkat supaya siswa melakukan kebiasaan baik."
    ],
    rewardXP: 140,
    badge: {
      id: "badge_3",
      name: "Navigasi Ulung Koridor",
      icon: "bi-compass-fill",
      color: "#8b5cf6",
      description: "Berhasil mengikuti petunjuk arah berurutan dan membaca pesan di mading."
    },
    passCriteria: "Memilih jawaban A dan menuliskan kalimat ajakan yang dilihat di papan mading.",
    safetyNotes: "Minta izin guru, berjalan pelan di sisi kiri koridor, dan jangan masuk ke gudang atau area terlarang."
  },

  {
    id: 4,
    levelNumber: 4,
    title: "Rahasia Taman",
    location: "Taman Sekolah",
    description: "Amati satu tanaman di taman sekolah dari jalan setapak. Cocokkan bentuk daun, warna bunga, dan papan namanya dengan bacaan!",
    learningObjective: "Membandingkan ciri tumbuhan pada teks bacaan dengan tanaman nyata di taman sekolah.",
    difficulty: "Sedang",
    estimatedMinutes: 15,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Petunjuk 1 · Ciri Daun",
        text: "Daunnya berwarna hijau segar dengan garis tulang daun yang jelas."
      },
      {
        label: "Petunjuk 2 · Papan Nama",
        text: "Di dekat pot atau tanahnya terdapat papan kecil bertuliskan nama tanaman."
      },
      {
        label: "Petunjuk 3 · Manfaat Tanaman",
        text: "Tanaman hijau membuat udara sekolah terasa sejuk karena menghasilkan oksigen."
      }
    ],
    tasks: [
      "Pergi ke taman sekolah bersama guru atau atas izin guru melalui jalan setapak.",
      "Pilih 1 tanaman yang memiliki papan nama jelas.",
      "Amati bentuk daun dan bunganya dari dekat tanpa memetik atau mencabutnya.",
      "Periksa apakah daunnya terasa tebal, tipis, halus, atau bergerigi saat dilihat.",
      "Catat nama tanaman dan kembali ke kelas."
    ],
    questions: {
      prompt: "Saat mengamati tanaman di taman sekolah, apa bukti nyata yang membenarkan teks bahwa tanaman tersebut merupakan makhluk hidup yang bermanfaat?",
      options: [
        { value: "A", text: "Terbuat dari bahan plastik buatan pabrik" },
        { value: "B", text: "Memiliki daun hijau segar berklorofil yang melakukan fotosintesis menghasilkan oksigen" },
        { value: "C", text: "Bisa berjalan mengelilingi tiang bendera sendiri" },
        { value: "D", text: "Tidak memerlukan air dan sinar matahari sama sekali" }
      ],
      correctOption: "B",
      comprehensionPrompt: "Tuliskan nama tanaman yang kamu amati beserta bentuk daunnya (misalnya rata atau bergerigi):"
    },
    hints: [
      "Petunjuk Tambahan: Tanaman hijau punya zat hijau daun (klorofil) untuk membuat makanan dengan bantuan cahaya matahari.",
      "Petunjuk Tambahan: Detektif yang baik cukup mengamati dengan mata dan catatan tanpa merusak tanaman."
    ],
    rewardXP: 160,
    badge: {
      id: "badge_4",
      name: "Sahabat Alam: Pengamat Teliti",
      icon: "bi-flower1",
      color: "#16a34a",
      description: "Berhasil mencocokkan ciri tumbuhan di bacaan dengan tanaman nyata di taman."
    },
    passCriteria: "Memilih jawaban B serta mencatat nama tanaman dan bentuk daunnya.",
    safetyNotes: "Berjalanlah di jalan setapak saja. Jangan memetik bunga/daun, jangan menginjak rumput berpagar, dan hindari tanaman berduri."
  },

  {
    id: 5,
    levelNumber: 5,
    title: "Pesan Rahasia Kantin",
    location: "Kantin",
    description: "Cari poster 'Isi Piringku' atau daftar makanan sehat di area depan kantin. Gabungkan info sayur, buah, dan lauk agar tubuh tetap kuat!",
    learningObjective: "Menggabungkan beberapa informasi makanan sehat dari poster untuk membuat kesimpulan.",
    difficulty: "Sedang",
    estimatedMinutes: 15,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Petunjuk 1 · Letak Poster",
        text: "Poster 'Isi Piringku' atau daftar menu sehat terpasang di dinding ruang makan kantin."
      },
      {
        label: "Petunjuk 2 · Sayur & Buah",
        text: "Sayur dan buah mengisi setengah (1/2) piring untuk memberi vitamin dan serat."
      },
      {
        label: "Petunjuk 3 · Nasi & Lauk",
        text: "Setengah piring lainnya berisi makanan pokok (nasi/jagung) dan lauk berprotein."
      }
    ],
    tasks: [
      "Minta izin guru untuk menuju area depan kantin pada jam yang diizinkan.",
      "Cari poster makanan bergizi seimbang atau papan menu sehat.",
      "Baca bagian porsi sayur, buah, makanan pokok, dan lauk.",
      "Pikirkan mengapa tubuh kita membutuhkan serat dari sayur dan buah setiap hari.",
      "Catat 3 contoh makanan sehat, lalu kembali ke layar."
    ],
    questions: {
      prompt: "Berdasarkan pedoman gizi seimbang di kantin sekolah, porsi sayur dan buah yang ideal adalah ...",
      options: [
        { value: "A", text: "Hanya 5% dari seluruh piring makan" },
        { value: "B", text: "Tidak perlu ada sayur sama sekali" },
        { value: "C", text: "Sekitar setengah (1/2) porsi piring makan bersama buah-buahan" },
        { value: "D", text: "Seluruh piring harus diisi saus dan garam berlebih" }
      ],
      correctOption: "C",
      comprehensionPrompt: "Sebutkan 3 jenis makanan sehat yang kamu lihat informasinya di area kantin:"
    },
    hints: [
      "Petunjuk Tambahan: Aturan 'Isi Piringku' menganjurkan porsi sayur dan buah sama banyaknya dengan nasi dan lauk.",
      "Petunjuk Tambahan: Vitamin dan serat dari sayur serta buah membantu tubuh tetap bugar dan tidak mudah sakit."
    ],
    rewardXP: 180,
    badge: {
      id: "badge_5",
      name: "Dekoder Rahasia Kantin",
      icon: "bi-cup-hot-fill",
      color: "#ea580c",
      description: "Berhasil membaca informasi poster gizi seimbang dan menyimpulkan makanan sehat."
    },
    passCriteria: "Memilih jawaban C dan menuliskan 3 contoh makanan sehat di kantin.",
    safetyNotes: "Amati di area makan kantin saja dengan izin guru. Jangan masuk ke dapur atau menyentuh kompor, panci panas, dan pisau."
  },

  {
    id: 6,
    levelNumber: 6,
    title: "Kasus Kotak P3K",
    location: "Ruang UKS",
    description: "Dengan izin guru atau petugas UKS, lihat daftar isi kotak P3K yang menempel di dinding. Kelompokkan alat untuk menutup dan membersihkan luka!",
    learningObjective: "Membedakan dan mengelompokkan alat pertolongan pertama pada luka dari daftar isi P3K.",
    difficulty: "Sedang",
    estimatedMinutes: 15,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Petunjuk 1 · Ciri Kotak",
        text: "Kotak berwarna putih dengan tanda palang merah atau hijau di dinding UKS."
      },
      {
        label: "Petunjuk 2 · Penutup Luka",
        text: "Di dalamnya ada kassa steril, plester luka, dan perban gulung."
      },
      {
        label: "Petunjuk 3 · Pembersih Luka",
        text: "Tersedia juga cairan pembersih luka (antiseptik) dan kapas bersih."
      }
    ],
    tasks: [
      "Ucapkan salam dan minta izin kepada guru atau petugas UKS.",
      "Baca daftar isi kotak P3K yang tertempel atau mintalah petugas menunjukkannya.",
      "Pilih nama alat yang dipakai untuk menutup luka luar.",
      "Catat 3 nama perlengkapan P3K yang kamu lihat.",
      "Ucapkan terima kasih dengan sopan, lalu kembali ke kelas."
    ],
    questions: {
      prompt: "Manakah di bawah ini yang merupakan perlengkapan standar pembalut luka pada kotak P3K UKS?",
      options: [
        { value: "A", text: "Selotip kertas dan lem kayu" },
        { value: "B", text: "Kassa steril, plester luka, dan perban elastis" },
        { value: "C", text: "Kuas lukis dan cat air" },
        { value: "D", text: "Penggaris besi dan pensil warna" }
      ],
      correctOption: "B",
      comprehensionPrompt: "Jelaskan dengan bahasamu sendiri mengapa kassa penutup luka harus bersih (steril) dan terbungkus rapat:"
    },
    hints: [
      "Petunjuk Tambahan: Alat pembalut luka dibuat khusus dan bersih supaya kuman tidak masuk ke kulit yang luka.",
      "Petunjuk Tambahan: Plester dan kassa bersih membantu melindungi luka agar cepat sembuh."
    ],
    rewardXP: 200,
    badge: {
      id: "badge_6",
      name: "Detektif Siaga Medis",
      icon: "bi-bandaid-fill",
      color: "#ef4444",
      description: "Berhasil mengenali dan mengelompokkan alat pertolongan pertama di ruang UKS."
    },
    passCriteria: "Memilih jawaban B dan menjelaskan alasan pentingnya memakai kassa yang bersih (steril).",
    safetyNotes: "Wajib ditemani guru atau petugas UKS! Jangan membuka lemari obat, meminum obat, atau menyentuh gunting dan alat medis tajam."
  },

  {
    id: 7,
    levelNumber: 7,
    title: "Jejak di Lapangan",
    location: "Lapangan",
    description: "Amati garis-garis di lapangan sekolah dari tepi lapangan yang teduh. Temukan urutan lintasan olahraga dari garis awal sampai garis finis!",
    learningObjective: "Mengurutkan bagian lapangan olahraga (awal, lintasan, dan akhir) agar kegiatan olahraga aman.",
    difficulty: "Menantang",
    estimatedMinutes: 20,
    equipment: ["Buku catatan detektif", "Topi jika terik"],
    clues: [
      {
        label: "Petunjuk 1 · Garis Awal",
        text: "Ada garis awal atau area tepi tempat siswa berbaris untuk pemanasan."
      },
      {
        label: "Petunjuk 2 · Garis Jalur",
        text: "Garis putih atau kuning di lantai lapangan memisahkan jalur gerak siswa."
      },
      {
        label: "Petunjuk 3 · Area Akhir",
        text: "Garis finis atau area teduh menjadi tempat berhenti dan beristirahat."
      }
    ],
    tasks: [
      "Minta izin guru dan berdirilah di tepi lapangan yang aman dan teduh.",
      "Amati garis putih atau kuning yang ada di lapangan sekolah.",
      "Catat 3 penanda penting yang kamu lihat (misalnya garis awal, jalur, atau gawang/ring).",
      "Pikirkan bagaimana garis itu membantu anak-anak bermain dengan tertib.",
      "Kembali ke kelas untuk menuliskan Laporan Detektif."
    ],
    questions: {
      prompt: "Mengapa garis batas lintasan di lapangan olahraga sekolah dibuat dengan warna kontras (putih/kuning)?",
      options: [
        { value: "A", text: "Agar terlihat jelas oleh pelari sehingga tertib pada jalurnya dan tidak bertabrakan" },
        { value: "B", text: "Hanya untuk dekorasi agar lapangan terlihat seperti pesta" },
        { value: "C", text: "Supaya burung tidak hinggap di rumput lapangan" },
        { value: "D", text: "Tidak memiliki fungsi apa pun bagi keselamatan" }
      ],
      correctOption: "A",
      comprehensionPrompt: "Tuliskan 3 penanda atau bagian lapangan olahraga yang kamu amati langsung:"
    },
    hints: [
      "Petunjuk Tambahan: Garis lapangan dibuat terang supaya siswa mudah melihat batas jalurnya saat berlari.",
      "Petunjuk Tambahan: Warna garis yang mencolok membantu menjaga keselamatan agar teman tidak saling bertabrakan."
    ],
    rewardXP: 220,
    badge: {
      id: "badge_7",
      name: "Pencari Jejak Tangkas",
      icon: "bi-trophy-fill",
      color: "#f59e0b",
      description: "Berhasil menyusun urutan area lapangan dan memahami fungsi garis batas keselamatan."
    },
    passCriteria: "Memilih jawaban A dan mencatat 3 penanda atau bagian di lapangan olahraga.",
    safetyNotes: "Tetap berdiri di pinggir lapangan yang teduh bila ada kelas lain berolahraga. Pakailah sepatu tertutup dan jangan berlari di tengah permainan."
  },

  {
    id: 8,
    levelNumber: 8,
    title: "Eksperimen Rahasia",
    location: "Laboratorium",
    description: "Masuk ke ruang IPA atau pojok sains bersama guru. Baca poster tata tertib keselamatan dan urutan langkah percobaan siklus air mini!",
    learningObjective: "Membaca urutan langkah percobaan sains dan memahami aturan keselamatan sebelum mencoba.",
    difficulty: "Menantang",
    estimatedMinutes: 20,
    equipment: ["Buku catatan detektif", "Didampingi Guru"],
    clues: [
      {
        label: "Petunjuk 1 · Poster Aturan",
        text: "Poster aturan di dinding mengingatkan: ikuti arahan guru dan jangan menyentuh alat atau cairan tanpa izin."
      },
      {
        label: "Petunjuk 2 · Langkah Percobaan",
        text: "Urutan gambar siklus air: 1. Siapkan mangkuk, 2. Isi air hangat oleh guru, 3. Tutup plastik, 4. Taruh es batu di atasnya."
      },
      {
        label: "Petunjuk 3 · Hal yang Terjadi",
        text: "Uap air naik lalu berubah menjadi titik-titik air di bawah plastik, seperti terjadinya awan dan hujan."
      }
    ],
    tasks: [
      "Masuk ruang IPA atau pojok sains HANYA bersama guru pendamping.",
      "Baca poster aturan keselamatan yang ada di dinding ruangan.",
      "Amati gambar atau bagan langkah percobaan sains yang dipajang guru.",
      "Catat 3 aturan keselamatan penting sebelum melakukan percobaan.",
      "Jangan menyentuh botol cairan atau gelas kaca, lalu kembali ke kelas."
    ],
    questions: {
      prompt: "Menurut teks prosedur keselamatan laboratorium IPA, apa yang wajib dilakukan sebelum memulai eksperimen?",
      options: [
        { value: "A", text: "Langsung mencampur semua bahan tanpa membaca instruksi" },
        { value: "B", text: "Makan dan minum sambil berlari di dalam ruangan" },
        { value: "C", text: "Menyalakan api pembakar tanpa izin guru" },
        { value: "D", text: "Mendengarkan instruksi guru, memakai pelindung, dan memeriksa alat yang akan digunakan" }
      ],
      correctOption: "D",
      comprehensionPrompt: "Tuliskan 3 aturan keselamatan saat belajar di ruang IPA atau pojok sains:"
    },
    hints: [
      "Petunjuk Tambahan: Sebelum memulai percobaan apa pun, keselamatan diri dan arahan guru adalah yang paling utama.",
      "Petunjuk Tambahan: Mengikuti langkah dari nomor 1 secara urut membuat percobaan berhasil dan aman."
    ],
    rewardXP: 250,
    badge: {
      id: "badge_8",
      name: "Detektif Sains Cilik",
      icon: "bi-radioactive",
      color: "#06b6d4",
      description: "Berhasil memahami urutan langkah percobaan sains dan aturan keselamatannya."
    },
    passCriteria: "Memilih jawaban D dan menuliskan 3 aturan keselamatan belajar sains.",
    safetyNotes: "WAJIB DIDAMPINGI GURU! Dilarang menyentuh alat kaca, menyalakan api/kompor, atau mencicipi cairan apa pun di ruang sains."
  },

  {
    id: 9,
    levelNumber: 9,
    title: "Arsip yang Terlupakan",
    location: "Arsip Sejarah",
    description: "Amati papan visi-misi atau prasasti peresmian sekolah di lobi bersama izin guru. Temukan catatan tahun atau tulisan resmi sekolah!",
    learningObjective: "Membedakan fakta dari catatan resmi sekolah dengan cerita yang belum pasti kebenarannya.",
    difficulty: "Tinggi",
    estimatedMinutes: 20,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Petunjuk 1 · Papan Peresmian",
        text: "Di lobi sekolah ada papan batu atau plakat yang mencatat tahun berdirinya gedung sekolah."
      },
      {
        label: "Petunjuk 2 · Papan Visi Sekolah",
        text: "Ada papan tulisan Visi & Misi yang berisi harapan baik bagi siswa sekolah."
      },
      {
        label: "Petunjuk 3 · Lemari Prestasi",
        text: "Di dekat lobi terdapat lemari piala dan piagam prestasi sekolah."
      }
    ],
    tasks: [
      "Minta izin guru, lalu berjalan tenang ke area lobi sekolah.",
      "Temukan papan visi-misi atau plakat peresmian sekolah.",
      "Catat 1 kalimat visi sekolah atau angka tahun penting yang tertulis resmi.",
      "Bandingkan: mengapa tulisan di plakat resmi lebih terpercaya daripada tebakan teman?",
      "Kembali ke kelas untuk menuliskan Laporan Detektif."
    ],
    questions: {
      prompt: "Informasi angka tahun yang terukir pada batu prasasti peresmian gedung sekolah termasuk ke dalam sumber informasi ...",
      options: [
        { value: "A", text: "Kabar burung yang belum tentu kebenarannya" },
        { value: "B", text: "Cerita khayalan karangan dongeng fiksi" },
        { value: "C", text: "Dokumen fakta primer autentik yang membuktikan sejarah resmi berdirinya sekolah" },
        { value: "D", text: "Opini pribadi seseorang yang bisa berubah-ubah" }
      ],
      correctOption: "C",
      comprehensionPrompt: "Tuliskan 1 kalimat visi sekolah atau tahun penting yang kamu baca pada papan resmi di lobi:"
    },
    hints: [
      "Petunjuk Tambahan: Papan peresmian dibuat dan ditandatangani secara resmi saat gedung dibuka, jadi isinya adalah bukti fakta nyata.",
      "Petunjuk Tambahan: Bukti resmi tertulis jauh lebih bisa dipercaya daripada kabar yang hanya katanya-katanya."
    ],
    rewardXP: 280,
    badge: {
      id: "badge_9",
      name: "Penyelidik Arsip Sejarah",
      icon: "bi-hourglass-split",
      color: "#d97706",
      description: "Berhasil memeriksa fakta nyata dari papan dan dokumen resmi di sekolah."
    },
    passCriteria: "Memilih jawaban C dan mencatat kalimat visi atau angka tahun dari papan resmi sekolah.",
    safetyNotes: "Minta izin guru saat ke lobi. Dilarang menyentuh kaca lemari piala atau mencoret papan sekolah."
  },

  {
    id: 10,
    levelNumber: 10,
    title: "Misteri Besar SIBACA",
    location: "Seluruh Titik Sekolah",
    description: "Misi terakhir! Lihat kembali catatanmu dari Level 1 sampai 9. Temukan rahasia mengapa membaca dan mengamati hal nyata membuat kita makin pintar!",
    learningObjective: "Menyimpulkan hubungan antara membaca bacaan dengan mengamati hal nyata di sekitar kita.",
    difficulty: "Master",
    estimatedMinutes: 25,
    equipment: ["Catatan Bukti Level 1-9", "Lencana Detektif"],
    clues: [
      {
        label: "Petunjuk 1 · Kekuatan Membaca",
        text: "Bacaan memberi kita petunjuk, aturan, dan pengetahuan baru sebelum bertindak."
      },
      {
        label: "Petunjuk 2 · Pengamatan Nyata",
        text: "Melihat langsung di lingkungan sekitar membantu kita membuktikan isi bacaan itu benar."
      },
      {
        label: "Petunjuk 3 · Kebiasaan Baik",
        text: "Menggabungkan membaca dan mengamati membuat kita menjadi pelajar yang teliti dan bijak."
      }
    ],
    tasks: [
      "Buka kembali tab Jurnal Bukti atau catatanmu dari Level 1 sampai 9.",
      "Pastikan 9 lencana detektif sebelumnya sudah terkumpul.",
      "Ingat lagi bagaimana cara membaca SQ3R membantumu memahami setiap petunjuk misi.",
      "Tulis kesimpulan paling penting dari seluruh petualangan membaca ini.",
      "Kirim laporan terakhir untuk meraih Piala Emas Master Detektif!"
    ],
    questions: {
      prompt: "Berdasarkan seluruh 10 misi penyelidikan di sekolah, apa kesimpulan utama tentang hubungan antara membaca teks informasi dan mengamati dunia nyata?",
      options: [
        { value: "A", text: "Membaca teks informasi memberi kita panduan ilmu, sedangkan pengamatan nyata membuktikan kebenaran fakta tersebut di kehidupan sehari-hari" },
        { value: "B", text: "Membaca hanya membuang-buang waktu dan tidak ada gunanya bagi dunia nyata" },
        { value: "C", text: "Dunia nyata tidak ada hubungannya dengan ilmu pengetahuan apa pun" },
        { value: "D", text: "Kita hanya boleh percaya pada cerita khayalan tanpa perlu membuktikan fakta" }
      ],
      correctOption: "A",
      comprehensionPrompt: "Tuliskan pesan atau pengalaman serumu: bagaimana menjadi detektif SIBACA membantumu lebih paham saat membaca?"
    },
    hints: [
      "Petunjuk Tambahan: Bacaan memberi tahu ilmunya, dan pengamatan langsung membuktikan kebenarannya di sekitar kita.",
      "Petunjuk Tambahan: Membaca dengan teliti dan membuktikannya membuat kita jadi anak yang hebat dan kritis."
    ],
    rewardXP: 350,
    badge: {
      id: "badge_10",
      name: "MASTER DETEKTIF SIBACA (Piala Emas)",
      icon: "bi-award-fill",
      color: "#eab308",
      description: "Gelar tertinggi: Berhasil menuntaskan seluruh 10 Misi Detektif Literasi di sekolah."
    },
    passCriteria: "Memilih jawaban A dan menuliskan pengalaman kesimpulan belajarmu.",
    safetyNotes: "Rayakan keberhasilanmu dengan tertib, ucapkan terima kasih kepada guru pendamping dan teman-temanmu!"
  }
];

// Attach coordinates onto map (10 locations across campus)
const LEVEL_COORDINATES = [
  { x: 18, y: 38 }, // 1. Kelas
  { x: 42, y: 22 }, // 2. Perpustakaan
  { x: 30, y: 55 }, // 3. Koridor
  { x: 58, y: 18 }, // 4. Taman
  { x: 78, y: 35 }, // 5. Kantin
  { x: 72, y: 76 }, // 6. UKS
  { x: 55, y: 56 }, // 7. Lapangan
  { x: 86, y: 64 }, // 8. Lab IPA
  { x: 38, y: 72 }, // 9. Arsip
  { x: 50, y: 44 }  // 10. Misteri Puncak
];

QUEST_LEVELS_DATA.forEach((lvl, idx) => {
  lvl.mapCoordinates = LEVEL_COORDINATES[idx];
});

if (typeof window !== 'undefined') {
  window.QUEST_LEVELS_DATA = QUEST_LEVELS_DATA;
}

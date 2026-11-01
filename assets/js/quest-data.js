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
    description: "Sebuah benda kecil penting untuk mengoreksi tulisan pensil sedang dicari di kelas. Temukan benda nyata yang sesuai dengan petunjuk deskriptif guru!",
    learningObjective: "Menemukan informasi tersurat berupa ciri fisik objek dan mencocokkannya dengan benda nyata.",
    difficulty: "Mudah",
    estimatedMinutes: 10,
    equipment: ["Buku catatan detektif", "Pensil"],
    clues: [
      {
        label: "Ukuran & Warna",
        text: "Benda itu kecil dan berwarna biru (atau berbungkus karton warna biru)."
      },
      {
        label: "Fungsi Utama",
        text: "Digunakan untuk menghapus tulisan atau goresan pensil di buku tulis."
      },
      {
        label: "Tempat Penyimpanan",
        text: "Biasanya disimpan rapi di dalam kotak alat tulis atau meja belajar."
      }
    ],
    tasks: [
      "Minta izin guru untuk memeriksa area perlengkapan belajar di kelas.",
      "Cari benda kecil berwarna biru yang terbuat dari bahan karet lentur.",
      "Periksa apakah benda tersebut berfungsi membersihkan goresan pensil.",
      "Amati ciri fisiknya tanpa mengambil milik orang lain tanpa izin.",
      "Kembali ke layar SIBACA untuk menuliskan Laporan Detektif!"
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
      comprehensionPrompt: "Sebutkan 2 ciri informasi tersurat yang tertulis pada teks petunjuk yang membuktikan bahwa benda itu adalah penghapus:"
    },
    hints: [
      "Petunjuk Tambahan: Perhatikan fungsi utamanya. Benda ini bukan untuk mengukur atau memotong, melainkan untuk membersihkan goresan pensil hitam.",
      "Petunjuk Tambahan: Terbuat dari bahan karet lentur atau vinyl yang fleksibel dan berukuran kecil pas di genggaman tangan."
    ],
    rewardXP: 100,
    badge: {
      id: "badge_1",
      name: "Detektif Pemula: Mata Elang",
      icon: "bi-eye-fill",
      color: "#0284c7",
      description: "Mampu menemukan informasi tersurat dan mencocokkan ciri fisik benda di kelas."
    },
    passCriteria: "Memilih opsi B (Penghapus) dan mencatat ciri fisik pengamatan serta kesimpulan tersurat.",
    safetyNotes: "Lakukan penyelidikan dengan tenang di dalam ruang kelas. Dilarang berlari, memanjat meja/kursi, atau mengambil barang milik teman lain tanpa izin."
  },

  {
    id: 2,
    levelNumber: 2,
    title: "Buku Misterius",
    location: "Perpustakaan",
    description: "Lacak buku nonfiksi bertema pelestarian alam dan air di rak ensiklopedia sains. Periksa judul dan temukan fakta ilmiah di dalamnya.",
    learningObjective: "Menemukan informasi relevan di rak sains berdasarkan kategori topik dan kata kunci indeks.",
    difficulty: "Mudah",
    estimatedMinutes: 15,
    equipment: ["Kartu perpustakaan", "Buku catatan detektif"],
    clues: [
      {
        label: "Lokasi Rak",
        text: "Berada di rak buku nonfiksi/sains (kategori 500 Ensiklopedia Pengetahuan Alam)."
      },
      {
        label: "Sampul & Ilustrasi",
        text: "Sampul bernuansa biru atau hijau dengan gambar tetesan air, sungai, atau planet bumi."
      },
      {
        label: "Kata Kunci Judul",
        text: "Judul memuat kata 'Air', 'Bumi', atau 'Konservasi Lingkungan'."
      }
    ],
    tasks: [
      "Masuk ke perpustakaan dengan tertib dan ucapkan salam kepada pustakawan secara berbisik.",
      "Cari rak ensiklopedia sains / pengetahuan alam.",
      "Temukan buku nonfiksi yang sesuai ciri dengan hati-hati.",
      "Buka halaman awal, catat judul dan 1 fakta ilmiah yang kamu temukan.",
      "Kembalikan buku ke rak semula dengan rapi dan kembali ke kelas!"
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
      comprehensionPrompt: "Tuliskan judul buku nonfiksi yang kamu temukan di perpustakaan dan 1 fakta penting di dalamnya:"
    },
    hints: [
      "Petunjuk Tambahan: Buku nonfiksi berisi fakta nyata dan ilmu pengetahuan, bukan cerita khayalan.",
      "Petunjuk Tambahan: Rak sains memuat buku dengan data terverifikasi dan daftar isi terstruktur."
    ],
    rewardXP: 120,
    badge: {
      id: "badge_2",
      name: "Detektif Pustaka: Pemburu Kata",
      icon: "bi-book-half",
      color: "#10b981",
      description: "Mampu menemukan informasi relevan menggunakan kategori rak dan kata kunci nonfiksi."
    },
    passCriteria: "Memilih opsi C (Buku nonfiksi faktual) dan mencatat fakta yang ditemukan di perpustakaan.",
    safetyNotes: "Jaga ketenangan di dalam perpustakaan, berbicara berbisik, dilarang berlari di lorong rak buku."
  },

  {
    id: 3,
    levelNumber: 3,
    title: "Petunjuk Arah",
    location: "Koridor",
    description: "Ikuti instruksi navigasi dari depan pintu kelas menuju papan mading utama koridor. Temukan pesan ajakan kebersihan dan literasi yang terpasang.",
    learningObjective: "Memahami dan mematuhi instruksi tertulis berurutan (navigasi spasial & tanda baca).",
    difficulty: "Sedang",
    estimatedMinutes: 12,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Langkah Navigasi 1",
        text: "Berdirilah di depan pintu kelas dan melangkah tertib di sebelah kiri koridor."
      },
      {
        label: "Langkah Navigasi 2",
        text: "Menuju papan mading utama yang terletak di dinding tengah koridor penghubung."
      },
      {
        label: "Langkah Navigasi 3",
        text: "Amati poster informasi yang dipajang dan catat kalimat slogan persuasi kebersihan/literasi."
      }
    ],
    tasks: [
      "Jalan tertib di koridor sekolah tanpa bersuara keras.",
      "Perhatikan rambu arah koridor dan nomor ruang kelas di sekitarmu.",
      "Temukan papan mading sekolah dan baca poster informasi.",
      "Catat kalimat slogan ajakan yang tertulis di mading.",
      "Kembali ke meja kelas untuk menyusun laporan!"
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
      comprehensionPrompt: "Tuliskan kalimat ajakan atau poster informasi yang kamu baca langsung pada mading koridor:"
    },
    hints: [
      "Petunjuk Tambahan: Mading sekolah selalu dipasang di dinding koridor terbuka agar mudah dibaca seluruh siswa.",
      "Petunjuk Tambahan: Kalimat slogan informasi bersifat mengajak pembaca melakukan hal positif bagi sekolah."
    ],
    rewardXP: 140,
    badge: {
      id: "badge_3",
      name: "Navigasi Ulung Koridor",
      icon: "bi-compass-fill",
      color: "#8b5cf6",
      description: "Mampu mematuhi instruksi tertulis berurutan dan membaca slogan informatif mading."
    },
    passCriteria: "Memilih opsi A dan mencatat slogan ajakan yang dibaca langsung di koridor mading.",
    safetyNotes: "Selalu berjalan di sebelah kiri koridor dan perhatikan teman atau guru yang sedang melintas."
  },

  {
    id: 4,
    levelNumber: 4,
    title: "Rahasia Taman",
    location: "Taman Sekolah",
    description: "Amati tanaman di taman sekolah tanpa memetiknya. Cocokkan bentuk tepi daun, warna mahkota bunga, dan label nama pot dengan teks deskripsi botani.",
    learningObjective: "Membandingkan deskripsi teks ilmiah dengan ciri fisik tumbuhan nyata secara teliti.",
    difficulty: "Sedang",
    estimatedMinutes: 15,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Morfologi Daun",
        text: "Daun berwarna hijau segar dengan pola tulang daun menyirip atau sejajar."
      },
      {
        label: "Label Botani",
        text: "Pot tanaman memiliki papan nama kayu atau label informasi nama tanaman."
      },
      {
        label: "Fungsi Ekologis",
        text: "Menghasilkan oksigen dan menyerap karbon dioksida di lingkungan sekolah."
      }
    ],
    tasks: [
      "Menuju taman sekolah melalui jalur jalan setapak paving.",
      "Pilih 1 tanaman di pot yang memiliki label nama yang jelas.",
      "Amati bentuk daun dan bunganya dengan teliti tanpa memetiknya.",
      "Bandingkan dengan deskripsi: apakah daunnya tebal atau tipis?",
      "Catat nama tanaman dan kembali ke website!"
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
      comprehensionPrompt: "Tuliskan nama tanaman yang kamu amati beserta bentuk tepi daunnya (rata / bergerigi / bergelombang):"
    },
    hints: [
      "Petunjuk Tambahan: Tanaman hijau memiliki zat klorofil untuk memasak makanan dengan bantuan sinar matahari.",
      "Petunjuk Tambahan: Mengamati tumbuhan dilakukan dengan melihat secara langsung tanpa merusak daunnya."
    ],
    rewardXP: 160,
    badge: {
      id: "badge_4",
      name: "Sahabat Alam: Pengamat Teliti",
      icon: "bi-flower1",
      color: "#16a34a",
      description: "Mampu membandingkan deskripsi teks morfologi tumbuhan dengan wujud fisik nyata di taman."
    },
    passCriteria: "Memilih opsi B dan mendeskripsikan nama tanaman serta bentuk daunnya.",
    safetyNotes: "Dilarang memetik daun atau bunga, menginjak rumput taman berpagar, atau menyentuh duri tajam."
  },

  {
    id: 5,
    levelNumber: 5,
    title: "Pesan Rahasia Kantin",
    location: "Kantin",
    description: "Temukan poster 'Isi Piringku' di area kantin sekolah. Gabungkan informasi komposisi sayur, buah, dan protein untuk memecahkan sandi pola hidup sehat.",
    learningObjective: "Menggabungkan informasi gizi seimbang dari beberapa sumber teks visual menjadi kesimpulan.",
    difficulty: "Sedang",
    estimatedMinutes: 15,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Lokasi Informasi",
        text: "Papan menu sehat atau poster 'Isi Piringku' di dinding area makan kantin."
      },
      {
        label: "Porsi Sayur & Buah",
        text: "Memenuhi setengah (1/2) dari piring makan sebagai sumber serat dan vitamin."
      },
      {
        label: "Porsi Pokok & Lauk",
        text: "Setengah bagian lainnya diisi makanan pokok berkarbohidrat dan lauk berprotein."
      }
    ],
    tasks: [
      "Pergi ke area kantin sekolah pada waktu yang diizinkan guru.",
      "Cari poster edukasi gizi seimbang atau daftar menu sehat.",
      "Baca porsi sayur, buah, dan lauk pauk yang dianjurkan.",
      "Gabungkan informasi: apa manfaat serat sayur bagi tubuh siswa?",
      "Catat jawabannya dan kembali ke ruang kelas!"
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
      comprehensionPrompt: "Sebutkan 3 jenis makanan sehat bergizi seimbang yang informasinya tertera di kantin sekolah:"
    },
    hints: [
      "Petunjuk Tambahan: Pedoman gizi nasional menekankan porsi sayur dan buah yang seimbang dengan karbohidrat.",
      "Petunjuk Tambahan: Serat dan vitamin dalam buah serta sayur menjaga daya tahan tubuh agar tidak mudah sakit."
    ],
    rewardXP: 180,
    badge: {
      id: "badge_5",
      name: "Dekoder Rahasia Kantin",
      icon: "bi-cup-hot-fill",
      color: "#ea580c",
      description: "Mampu menyatukan informasi teks visual tabel gizi menjadi kesimpulan pola hidup sehat."
    },
    passCriteria: "Memilih opsi C dan mencatat 3 jenis makanan bergizi.",
    safetyNotes: "Hanya lakukan pengamatan di area umum kantin. Jangan menyentuh peralatan memasak atau kompor panas."
  },

  {
    id: 6,
    levelNumber: 6,
    title: "Kasus Kotak P3K",
    location: "Ruang UKS",
    description: "Dengan izin guru atau petugas UKS, amati daftar inventaris kotak P3K dinding. Klasifikasikan perlengkapan penutup luka steril dan antiseptik.",
    learningObjective: "Mengklasifikasikan informasi perlengkapan medis darurat vs obat umum secara tepat.",
    difficulty: "Sedang",
    estimatedMinutes: 15,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Kotak Palang Merah",
        text: "Wadah putih berpalang merah yang terpasang di dinding yang mudah dijangkau."
      },
      {
        label: "Penutup Luka",
        text: "Kassa steril, plester luka berperekat, dan perban gulung elastis."
      },
      {
        label: "Pembersih Luka",
        text: "Cairan antiseptik povidone iodine dan kapas pembersih steril."
      }
    ],
    tasks: [
      "Ucapkan salam dan minta izin kepada petugas UKS / guru piket.",
      "Lihat daftar isi kotak P3K yang tertempel di dinding atau kartu inventaris.",
      "Kelompokkan mana yang termasuk bahan pembalut luka steril.",
      "Catat nama 3 benda pertolongan pertama pada luka luar.",
      "Tutup kembali pintu UKS dengan sopan dan kembali ke kelas!"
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
      comprehensionPrompt: "Jelaskan mengapa kassa untuk menutup luka harus selalu dalam kondisi 'steril' dan bersegel rapat:"
    },
    hints: [
      "Petunjuk Tambahan: Perlengkapan pembalut luka dirancang khusus agar tidak menempelkan kuman pada kulit yang terluka.",
      "Petunjuk Tambahan: Kassa steril dan plester adalah perlengkapan utama untuk mencegah infeksi kuman."
    ],
    rewardXP: 200,
    badge: {
      id: "badge_6",
      name: "Detektif Siaga Medis",
      icon: "bi-bandaid-fill",
      color: "#ef4444",
      description: "Mampu mengklasifikasikan data perlengkapan pertolongan pertama dengan akurat."
    },
    passCriteria: "Memilih opsi B dan menjelaskan alasan pentingnya kassa steril.",
    safetyNotes: "Dilarang membuka botol obat kimia cair, meminum obat apa pun, atau menyentuh jarum suntik/alat tajam."
  },

  {
    id: 7,
    levelNumber: 7,
    title: "Jejak di Lapangan",
    location: "Lapangan",
    description: "Amati garis lintasan dan nomor pos olahraga di tepi lapangan. Susun urutan logis dari garis awal pemanasan hingga garis finis yang aman.",
    learningObjective: "Mengorganisasi informasi spasial berurutan (titik start, lintasan, dan batas keselamatan).",
    difficulty: "Menantang",
    estimatedMinutes: 20,
    equipment: ["Buku catatan detektif", "Topi pelindung"],
    clues: [
      {
        label: "Garis Awal",
        text: "Garis putih bertuliskan 'START' atau area pinggir tempat baris pemanasan."
      },
      {
        label: "Marka Lintasan",
        text: "Garis batas putih atau marka pembatas jalur lari yang mengelilingi lapangan."
      },
      {
        label: "Garis Finis",
        text: "Titik akhir perlombaan yang dekat dengan area pendinginan dan tribun teduh."
      }
    ],
    tasks: [
      "Berdiri di tepi lapangan yang teduh dan amati tata letak lapangan.",
      "Cari garis batas lintasan olahraga (garis lari atau batas ring basket).",
      "Catat 3 penanda penting: Titik Start, Jalur Lintasan, dan Garis Finis.",
      "Perhatikan bagaimana marka tersebut disusun agar siswa bergerak tertib.",
      "Kembali ke ruang kelas untuk menyusun laporannya!"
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
      comprehensionPrompt: "Tuliskan 3 fasilitas atau marka penanda yang kamu amati secara nyata di area lapangan olahraga:"
    },
    hints: [
      "Petunjuk Tambahan: Garis lintasan olahraga dirancang untuk menjaga alur gerak pelari tetap aman dan teratur.",
      "Petunjuk Tambahan: Warna kontras membantu mata mengenali batas wilayah gerak dengan cepat."
    ],
    rewardXP: 220,
    badge: {
      id: "badge_7",
      name: "Pencari Jejak Tangkas",
      icon: "bi-trophy-fill",
      color: "#f59e0b",
      description: "Mampu menyusun urutan spasial dan kronologis dari pengamatan area luas lapangan."
    },
    passCriteria: "Memilih opsi A dan mencatat 3 fasilitas/marka di lapangan.",
    safetyNotes: "Tetap berada di tepi lapangan jika ada kelas lain yang sedang berolahraga bola. Gunakan alas kaki tertutup."
  },

  {
    id: 8,
    levelNumber: 8,
    title: "Eksperimen Rahasia",
    location: "Laboratorium",
    description: "Masuk ke laboratorium bersama guru pendamping. Baca bagan prosedur percobaan siklus air mini dan identifikasi tata tertib keselamatan kerja.",
    learningObjective: "Menganalisis teks prosedur ilmiah dan mematuhi tata tertib keselamatan kerja laboratorium.",
    difficulty: "Menantang",
    estimatedMinutes: 20,
    equipment: ["Buku catatan detektif", "Didampingi Guru"],
    clues: [
      {
        label: "Poster Tata Tertib",
        text: "Poster aturan keselamatan di dinding lab: selalu dengarkan petunjuk guru, gunakan celemek/jas lab, dan jangan mencicipi zat kimia."
      },
      {
        label: "Bagan Siklus Air",
        text: "Urutan percobaan: 1. Siapkan mangkuk kaca, 2. Tuang air hangat, 3. Tutup plastik wrap, 4. Taruh es batu di atas penutup."
      },
      {
        label: "Hasil Pengamatan",
        text: "Uap air hangat mengembun menjadi tetesan air di bawah plastik membuktikan kondensasi awan mini."
      }
    ],
    tasks: [
      "Masuk laboratorium IPA bersama guru pendamping dengan tertib.",
      "Baca poster 'Tata Tertib Keselamatan Laboratorium IPA'.",
      "Amati bagan eksperimen sains yang dipajang di dinding lab.",
      "Catat 4 langkah prosedur kerja ilmiah dengan runtut.",
      "Pastikan tidak ada alat kaca yang tersentuh, lalu kembali ke kelas!"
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
      comprehensionPrompt: "Tuliskan 3 aturan keselamatan kerja di laboratorium IPA yang kamu baca pada poster tata tertib:"
    },
    hints: [
      "Petunjuk Tambahan: Dalam teks prosedur ilmiah, keselamatan peneliti adalah prioritas nomor satu.",
      "Petunjuk Tambahan: Mengikuti urutan langkah dari nomor 1 secara runtut menjamin eksperimen berjalan aman dan berhasil."
    ],
    rewardXP: 250,
    badge: {
      id: "badge_8",
      name: "Detektif Sains Cilik",
      icon: "bi-radioactive",
      color: "#06b6d4",
      description: "Memahami teks prosedur ilmiah dan standar keselamatan laboratorium."
    },
    passCriteria: "Memilih opsi D dan menuliskan 3 aturan keselamatan lab.",
    safetyNotes: "WAJIB DIDAMPINGI GURU! Dilarang menyalakan keran gas, menyentuh tabung reaksi kimia, atau mencicipi cairan apa pun."
  },

  {
    id: 9,
    levelNumber: 9,
    title: "Arsip yang Terlupakan",
    location: "Arsip Sejarah",
    description: "Amati prasasti peresmian atau plakat visi sekolah di lobi/arsip. Verifikasi angka tahun dan nama tokoh yang menandatangani dokumen sejarah resmi.",
    learningObjective: "Mengevaluasi bukti sejarah autentik, membedakan fakta piagam dengan opini sekunder.",
    difficulty: "Tinggi",
    estimatedMinutes: 20,
    equipment: ["Buku catatan detektif"],
    clues: [
      {
        label: "Prasasti Marmer",
        text: "Batu marmer atau plakat logam yang memuat tanggal resmi berdirinya gedung sekolah."
      },
      {
        label: "Visi & Misi",
        text: "Papan teks resmi yang merumuskan cita-cita luhur kemajuan akademik dan budi pekerti siswa."
      },
      {
        label: "Arsip Prestasi",
        text: "Lemari piagam penghargaan yang menjadi bukti sejarah kemajuan sekolah dari masa ke masa."
      }
    ],
    tasks: [
      "Berjalan tenang menuju lobi utama atau dinding sejarah sekolah.",
      "Temukan prasasti peresmian atau piagam visi misi sekolah.",
      "Cari data fakta: angka tahun berdirinya sekolah dan nama tokoh pendiri.",
      "Bandingkan bukti piagam tertulis dengan cerita lisan teman.",
      "Kembali ke kelas untuk menganalisis temuanmu!"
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
      comprehensionPrompt: "Tuliskan salah satu kalimat visi sekolah atau tahun penting yang kamu baca pada piagam resmi sekolah:"
    },
    hints: [
      "Petunjuk Tambahan: Prasasti peresmian ditandatangani oleh pejabat resmi pada hari peristiwa berlangsung (fakta primer).",
      "Petunjuk Tambahan: Fakta primer memiliki tingkat keandalan tertinggi dalam penelitian sejarah."
    ],
    rewardXP: 280,
    badge: {
      id: "badge_9",
      name: "Penyelidik Arsip Sejarah",
      icon: "bi-hourglass-split",
      color: "#d97706",
      description: "Mampu memverifikasi fakta data historis dan dokumen autentik sekolah."
    },
    passCriteria: "Memilih opsi C dan mencatat visi atau tahun berdirinya sekolah.",
    safetyNotes: "Dilarang menyandarkan badan pada lemari kaca piala atau mencoret-coret prasasti sekolah."
  },

  {
    id: 10,
    levelNumber: 10,
    title: "Misteri Besar SIBACA",
    location: "Seluruh Titik Sekolah",
    description: "Misi puncak! Rangkum seluruh catatan penyelidikan dari Level 1 sampai 9. Pecahkan teka-teki sandi besar mengapa membaca adalah kunci kemajuan seluruh siswa.",
    learningObjective: "Menyintesis bukti dari seluruh level sebelumnya menjadi kesimpulan penalaran kritis tingkat tinggi.",
    difficulty: "Master",
    estimatedMinutes: 25,
    equipment: ["Seluruh Catatan Bukti Level 1-9", "Lencana Detektif Lengkap"],
    clues: [
      {
        label: "Kunci 1 (Membaca Teks)",
        text: "Teks informasi membukakan jendela fakta dunia yang belum pernah kita ketahui sebelumnya."
      },
      {
        label: "Kunci 2 (Observasi Nyata)",
        text: "Mengamati bukti langsung di lingkungan sekolah membuktikan kebenaran fakta empiris."
      },
      {
        label: "Kunci 3 (Sintesis & Berbagi)",
        text: "Menyimpulkan pengetahuan dan mempraktikkannya untuk kebaikan bersama."
      }
    ],
    tasks: [
      "Buka kembali buku catatan detektifmu dari Level 1 sampai Level 9.",
      "Periksa apakah seluruh 9 lencana petualanganmu telah berhasil dikumpulkan.",
      "Pikirkan: Bagaimana metode membaca SQ3R membantumu saat membaca petunjuk nyata di sekolah?",
      "Susun kesimpulan akhir kasus petualangan literasi SIBACA.",
      "Kirimkan laporan akhir untuk mengklaim Piala Emas Master Detektif!"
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
      comprehensionPrompt: "Tuliskan refleksi akhirmu: Bagaimana pengalaman menjadi detektif nyata di sekolah mengubah cara pandangmu saat membaca teks informasi?"
    },
    hints: [
      "Petunjuk Tambahan: Ilmu pengetahuan terhubung erat antara teks bacaan yang kita pelajari dan bukti nyata di alam sekitar.",
      "Petunjuk Tambahan: Membaca, Memahami, dan Menemukan (SIBACA) adalah satu kesatuan keterampilan pembelajar mandiri."
    ],
    rewardXP: 350,
    badge: {
      id: "badge_10",
      name: "MASTER DETEKTIF SIBACA (Piala Emas)",
      icon: "bi-award-fill",
      color: "#eab308",
      description: "Gelar tertinggi: Menyelesaikan seluruh 10 Misi Investigasi Nyata di Lingkungan Sekolah."
    },
    passCriteria: "Memilih opsi A dan menuliskan refleksi kesimpulan komprehensif.",
    safetyNotes: "Rayakan keberhasilan petualangan ini dengan bersyukur dan saling memberi apresiasi kepada guru dan teman sekelas."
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

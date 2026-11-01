import path from 'path';
import { defineConfig } from 'vite';

export default defineConfig({
  server: {
    port: 3000,
    host: '0.0.0.0',
    hmr: process.env.DISABLE_HMR !== 'true',
    watch: process.env.DISABLE_HMR === 'true' ? null : {},
  },
  build: {
    rollupOptions: {
      input: {
        main: path.resolve(__dirname, 'index.html'),
        materi: path.resolve(__dirname, 'materi.html'),
        detailMateri: path.resolve(__dirname, 'detail-materi.html'),
        sq3r: path.resolve(__dirname, 'sq3r.html'),
        aktivitasSq3r: path.resolve(__dirname, 'aktivitas-sq3r.html'),
        eLkpd: path.resolve(__dirname, 'e-lkpd.html'),
        detailLkpd: path.resolve(__dirname, 'detail-lkpd.html'),
        latihan: path.resolve(__dirname, 'latihan.html'),
        game: path.resolve(__dirname, 'game.html'),
        evaluasi: path.resolve(__dirname, 'evaluasi.html'),
        hasilEvaluasi: path.resolve(__dirname, 'hasil-evaluasi.html'),
        refleksi: path.resolve(__dirname, 'refleksi.html'),
        login: path.resolve(__dirname, 'login.html'),
        dashboard: path.resolve(__dirname, 'dashboard.html'),
      },
    },
  },
});

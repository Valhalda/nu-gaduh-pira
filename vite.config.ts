import fs from 'node:fs';
import path from 'node:path';
import { defineConfig, type Plugin } from 'vite';

const rootDir = import.meta.dirname;

function copyClassicAssetsPlugin(): Plugin {
  return {
    name: 'copy-classic-sibaca-assets',
    closeBundle() {
      const jsSrcDir = path.resolve(rootDir, 'assets/js');
      const jsDestDir = path.resolve(rootDir, 'dist/assets/js');
      if (fs.existsSync(jsSrcDir)) {
        fs.mkdirSync(jsDestDir, { recursive: true });
        fs.cpSync(jsSrcDir, jsDestDir, { recursive: true });
      }
    },
  };
}

export default defineConfig({
  plugins: [copyClassicAssetsPlugin()],
  server: {
    port: 3000,
    host: '0.0.0.0',
    allowedHosts: true,
    hmr: process.env.DISABLE_HMR !== 'true',
    watch: process.env.DISABLE_HMR === 'true' ? null : {},
  },
  preview: {
    port: 3000,
    host: '0.0.0.0',
    allowedHosts: true,
  },
  build: {
    rollupOptions: {
      input: {
        main: path.resolve(rootDir, 'index.html'),
        materi: path.resolve(rootDir, 'materi.html'),
        detailMateri: path.resolve(rootDir, 'detail-materi.html'),
        sq3r: path.resolve(rootDir, 'sq3r.html'),
        aktivitasSq3r: path.resolve(rootDir, 'aktivitas-sq3r.html'),
        eLkpd: path.resolve(rootDir, 'e-lkpd.html'),
        detailLkpd: path.resolve(rootDir, 'detail-lkpd.html'),
        latihan: path.resolve(rootDir, 'latihan.html'),
        game: path.resolve(rootDir, 'game.html'),
        evaluasi: path.resolve(rootDir, 'evaluasi.html'),
        hasilEvaluasi: path.resolve(rootDir, 'hasil-evaluasi.html'),
        refleksi: path.resolve(rootDir, 'refleksi.html'),
        login: path.resolve(rootDir, 'login.html'),
        dashboard: path.resolve(rootDir, 'dashboard.html'),
      },
    },
  },
});

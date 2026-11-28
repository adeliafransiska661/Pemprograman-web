(() => {
  'use strict';

  /* ===== 1. Toggle tema terang/gelap ===== */
  const akar = document.documentElement;
  const tombolTema = document.getElementById('tombol-tema');
  const sistemGelap = window.matchMedia('(prefers-color-scheme: dark)');

  const bacaTema = () => {
    try { return localStorage.getItem('tema'); } catch (e) { return null; }
  };
  const simpanTema = (tema) => {
    try { localStorage.setItem('tema', tema); } catch (e) { /* abaikan */ }
  };

  const terapkanTema = (tema) => {
    akar.dataset.tema = tema;
    if (tombolTema) {
      const gelap = tema === 'dark';
      tombolTema.setAttribute('aria-pressed', String(gelap));
      tombolTema.textContent = gelap ? 'Mode terang' : 'Mode gelap';
    }
  };

  terapkanTema(bacaTema() || (sistemGelap.matches ? 'dark' : 'light'));

  if (tombolTema) {
    tombolTema.addEventListener('click', () => {
      const berikut = akar.dataset.tema === 'dark' ? 'light' : 'dark';
      terapkanTema(berikut);
      simpanTema(berikut);
    });
  }

  /* ===== 2. Validasi form real-time ===== */
  const form = document.getElementById('form-barang');

  if (form) {
    const kodeTerpakai = (form.dataset.kodeAda || '')
      .split(',')
      .filter(Boolean);

    const kolom = Array.from(form.querySelectorAll('input[name], select[name]'))
      .filter((el) => el.type !== 'hidden');

    const namaKolom = {
      jumlah: 'Jumlah stok',
      minimum: 'Stok minimum',
      harga: 'Harga satuan',
    };

    const susunPesan = (el) => {
      const v = el.validity;
      if (v.customError) return el.validationMessage;
      if (v.valueMissing) {
        if (el.name === 'kategori') return 'Pilih salah satu kategori.';
        if (el.name === 'kode') return 'Kode wajib diisi.';
        if (el.name === 'nama') return 'Nama barang wajib diisi.';
        return (namaKolom[el.name] || 'Kolom ini') + ' wajib diisi.';
      }
      if (v.patternMismatch) return 'Format kode: tiga huruf, tanda hubung, tiga angka (contoh ELK-001).';
      if (v.tooShort) return 'Nama minimal 3 karakter.';
      if (v.tooLong) return 'Isian terlalu panjang.';
      if (v.badInput) return 'Masukkan angka yang valid.';
      if (v.rangeUnderflow) return (namaKolom[el.name] || 'Nilai') + ' tidak boleh negatif.';
      if (v.stepMismatch) return (namaKolom[el.name] || 'Nilai') + ' harus berupa bilangan bulat.';
      return el.validationMessage;
    };

    const periksa = (el) => {
      if (el.name === 'kode') {
        const nilai = el.value.trim().toUpperCase();
        el.setCustomValidity(
          nilai && kodeTerpakai.includes(nilai) ? 'Kode sudah dipakai barang lain.' : ''
        );
      }
      const pesan = document.getElementById('err-' + el.name);
      const sah = el.checkValidity();

      if (sah) {
        el.removeAttribute('aria-invalid');
        el.classList.toggle('valid', el.value.trim() !== '');
        if (pesan) pesan.textContent = '';
      } else {
        el.setAttribute('aria-invalid', 'true');
        el.classList.remove('valid');
        if (pesan) pesan.textContent = susunPesan(el);
      }
      return sah;
    };

    kolom.forEach((el) => {
      const sudahDisentuh = () => el.dataset.disentuh === '1';

      el.addEventListener('blur', () => {
        el.dataset.disentuh = '1';
        periksa(el);
      });

      el.addEventListener('input', () => {
        if (el.name === 'kode') {
          const posisi = el.selectionStart;
          el.value = el.value.toUpperCase();
          try { el.setSelectionRange(posisi, posisi); } catch (e) { /* abaikan */ }
        }
        if (sudahDisentuh() || el.hasAttribute('aria-invalid')) periksa(el);
      });

      el.addEventListener('change', () => {
        el.dataset.disentuh = '1';
        periksa(el);
      });
    });

    form.addEventListener('submit', (ev) => {
      let pertamaSalah = null;
      kolom.forEach((el) => {
        el.dataset.disentuh = '1';
        if (!periksa(el) && !pertamaSalah) pertamaSalah = el;
      });
      if (pertamaSalah) {
        ev.preventDefault();
        pertamaSalah.focus();
      }
    });
  }

  /* ===== 3. Pencarian cepat (manipulasi DOM) ===== */
  const kolomCari = document.getElementById('q');
  const daftar = document.getElementById('daftar-barang');
  const penghitung = document.getElementById('hitung');

  if (kolomCari && daftar && penghitung) {
    const item = Array.from(daftar.querySelectorAll(':scope > li'));
    const total = penghitung.textContent.match(/dari\s+(\d+)/);
    const totalSemua = total ? total[1] : String(item.length);

    kolomCari.addEventListener('input', () => {
      const kata = kolomCari.value.trim().toLowerCase();
      let terlihat = 0;
      item.forEach((li) => {
        const cocok = kata === '' || (li.dataset.teks || '').includes(kata);
        li.hidden = !cocok;
        if (cocok) terlihat += 1;
      });
      penghitung.textContent = 'Menampilkan ' + terlihat + ' dari ' + totalSemua + ' barang';
    });
  }

  /* ===== 4. Konfirmasi sebelum menghapus ===== */
  document.querySelectorAll('.form-hapus').forEach((formHapus) => {
    formHapus.addEventListener('submit', (ev) => {
      const nama = formHapus.querySelector('button')?.getAttribute('aria-label') || 'barang ini';
      if (!window.confirm(nama + '? Tindakan ini tidak bisa dibatalkan.')) {
        ev.preventDefault();
      }
    });
  });
})();

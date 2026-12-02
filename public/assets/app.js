/* ==========================================================================
   PSchool Client Runtime — Kompresi Media KB, Sinkronisasi Offline, PWA & FCM
   Tanpa dependensi eksternal berat agar muat instan di 4G & perangkat menengah
   ========================================================================== */
(function () {
  'use strict';

  const cfg = window.PSCHOOL || {};
  const ATT_QUEUE_KEY = 'ps_offline_att_queue';

  /* ---- 1. Simpan URL aktif & registrasi Service Worker ---- */
  try {
    if (!window.location.pathname.endsWith('/offline')) {
      sessionStorage.setItem('ps_last_url', window.location.href);
    }
  } catch (_) {}

  if ('serviceWorker' in navigator && cfg.swUrl) {
    window.addEventListener('load', () => {
      navigator.serviceWorker.register(cfg.swUrl).catch(() => {});
    });
  }

  /* ---- 2. Snackbar ringan (bukan untuk error kritis) ---- */
  let snackTimer = null;
  function showSnack(msg) {
    const el = document.getElementById('psSnackbar');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('is-visible');
    clearTimeout(snackTimer);
    snackTimer = setTimeout(() => el.classList.remove('is-visible'), 3600);
  }
  window.psSnack = showSnack;

  /* ---- 3. Pemantau Koneksi & Halaman Notifikasi Offline ---- */
  function syncOnlineState() {
    const online = navigator.onLine;
    document.body.classList.toggle('is-offline', !online);
    const label = document.getElementById('offlineBannerText');
    const q = readAttQueue();
    if (!online && label) {
      label.textContent = q.length > 0
        ? `Mode offline — ${q.length} absensi menunggu sinkronisasi otomatis.`
        : 'Mode offline — perubahan absensi tetap tersimpan di perangkat.';
    }
    if (online && q.length > 0) {
      flushAttendanceQueue();
    }
  }

  window.addEventListener('online', () => {
    syncOnlineState();
    showSnack('Koneksi kembali aktif.');
  });
  window.addEventListener('offline', syncOnlineState);

  // Bila pengguna mengetuk tautan navigasi saat tidak ada internet, arahkan halus ke halaman notifikasi offline.
  document.addEventListener('click', (e) => {
    if (navigator.onLine) return;
    const link = e.target.closest('a[href]');
    if (!link) return;
    const href = link.getAttribute('href') || '';
    if (href.startsWith('#') || href.startsWith('javascript:') || link.hasAttribute('download')) return;
    try {
      sessionStorage.setItem('ps_last_url', link.href);
    } catch (_) {}
    if (cfg.offlineUrl) {
      e.preventDefault();
      window.location.href = cfg.offlineUrl;
    }
  });

  /* ---- 4. Antrean Offline Absensi Guru (PRD US-1 & design.md §5) ---- */
  function readAttQueue() {
    try {
      const raw = localStorage.getItem(ATT_QUEUE_KEY);
      const parsed = raw ? JSON.parse(raw) : [];
      return Array.isArray(parsed) ? parsed : [];
    } catch (_) {
      return [];
    }
  }

  function writeAttQueue(items) {
    try {
      localStorage.setItem(ATT_QUEUE_KEY, JSON.stringify(items));
    } catch (_) {}
  }

  async function flushAttendanceQueue() {
    const queue = readAttQueue();
    if (queue.length === 0 || !cfg.attSaveUrl) return;
    const remaining = [];
    for (const item of queue) {
      try {
        const headers = { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (cfg.csrfHeader && cfg.csrfHash) headers[cfg.csrfHeader] = cfg.csrfHash;
        const res = await fetch(cfg.attSaveUrl, {
          method: 'POST',
          headers,
          body: JSON.stringify(item)
        });
        if (!res.ok) remaining.push(item);
      } catch (_) {
        remaining.push(item);
      }
    }
    writeAttQueue(remaining);
    if (remaining.length === 0) {
      showSnack('Absensi offline berhasil disinkronkan ke server.');
    }
  }

  const attForm = document.getElementById('attendanceForm');
  if (attForm) {
    // Tampilkan catatan opsional saat status bukan hadir.
    attForm.addEventListener('change', (e) => {
      if (e.target.name && e.target.name.startsWith('status[')) {
        const row = e.target.closest('.att-row');
        const noteWrap = row ? row.querySelector('[data-note-wrap]') : null;
        if (noteWrap) {
          noteWrap.style.display = e.target.value === 'present' ? 'none' : 'block';
        }
        updateAttSummary();
      }
    });

    function updateAttSummary() {
      const summaryEl = document.getElementById('attLiveSummary');
      if (!summaryEl) return;
      const checked = attForm.querySelectorAll('input[type="radio"]:checked');
      let present = 0;
      let other = 0;
      checked.forEach((r) => {
        if (r.value === 'present') present++;
        else other++;
      });
      summaryEl.textContent = `${present} hadir · ${other} izin/sakit/alpa`;
    }
    updateAttSummary();

    attForm.addEventListener('submit', (e) => {
      const tsField = attForm.querySelector('input[name="client_updated_at"]');
      const nowIso = new Date().toISOString();
      if (tsField) tsField.value = nowIso;

      if (navigator.onLine) return; // Kirim langsung ke server saat daring.

      e.preventDefault();
      const classId = attForm.querySelector('input[name="class_id"]').value;
      const date = attForm.querySelector('input[name="date"]').value;
      const records = [];
      attForm.querySelectorAll('[data-student-id]').forEach((row) => {
        const sid = row.getAttribute('data-student-id');
        const checked = row.querySelector('input[type="radio"]:checked');
        const noteInput = row.querySelector('input[type="text"]');
        if (sid && checked) {
          records.push({
            student_id: sid,
            status: checked.value,
            note: noteInput ? noteInput.value : '',
            client_updated_at: nowIso
          });
        }
      });

      const queue = readAttQueue().filter((x) => !(x.class_id === classId && x.date === date));
      queue.push({ class_id: classId, date, records });
      writeAttQueue(queue);
      syncOnlineState();
      showSnack('Disimpan di perangkat (offline). Akan dikirim otomatis saat sinyal aktif.');
    });
  }

  /* ---- 5. Lazy Fade-In Gambar & Lightbox Cepat ---- */
  function bindMediaImages(root) {
    (root || document).querySelectorAll('img.lazy-media').forEach((img) => {
      const done = () => {
        img.classList.add('is-loaded');
        const frame = img.closest('.media-frame');
        if (frame) frame.classList.remove('skeleton');
      };
      if (img.complete && img.naturalWidth > 0) done();
      else {
        img.addEventListener('load', done, { once: true });
        img.addEventListener('error', done, { once: true });
      }
    });
  }
  bindMediaImages(document);

  const lightbox = document.getElementById('psLightbox');
  const lightboxImg = document.getElementById('psLightboxImg');
  const blankGif = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
  document.addEventListener('click', (e) => {
    const trigger = e.target.closest('[data-full-src]');
    if (trigger && lightbox && lightboxImg) {
      e.preventDefault();
      const fullSrc = trigger.getAttribute('data-full-src') || trigger.getAttribute('src') || '';
      lightboxImg.onerror = () => {
        if (trigger.src && lightboxImg.src !== trigger.src) lightboxImg.src = trigger.src;
      };
      lightboxImg.src = fullSrc;
      lightboxImg.alt = trigger.getAttribute('alt') || 'Foto aktivitas';
      lightbox.classList.add('is-open');
    }
    if (lightbox && (e.target === lightbox || e.target.closest('[data-lightbox-close]'))) {
      lightbox.classList.remove('is-open');
      if (lightboxImg) lightboxImg.src = blankGif;
    }
  });

  /* ---- 6. Kompresi Foto WebP & Validasi KB Video Tanpa Lag ---- */
  const postForm = document.getElementById('feedPostForm');
  if (postForm) {
    const fileInput = document.getElementById('mediaInput');
    const previewList = document.getElementById('uploadPreviewList');
    const errorBox = document.getElementById('uploadErrorBox');
    const submitBtn = document.getElementById('postSubmitBtn');
    const progressWrap = document.getElementById('uploadProgressWrap');
    const progressFill = document.getElementById('uploadProgressFill');
    const progressText = document.getElementById('uploadProgressText');
    const classSelect = document.getElementById('postClassSelect');
    const ownerSchoolWrap = document.getElementById('ownerSchoolWrap');
    const visibilityWrap = document.getElementById('visibilityFieldWrap');
    const studentSelect = document.getElementById('studentSelect2');
    const existingRemoveChecks = postForm.querySelectorAll('[data-existing-media-remove]');

    const maxImgKb = Number(cfg.imageMaxKb || 600);
    const maxVidKb = Number(cfg.videoMaxKb || 15360);
    const maxVidSec = Number(cfg.videoMaxSeconds || 60);
    const maxDocKb = Number(cfg.docMaxKb || 2048);
    const maxFiles = Number(cfg.maxFilesPerPost || 10);

    let preparedItems = [];
    let s2Refresh = () => {};

    function countKeptExistingMedia() {
      let kept = 0;
      existingRemoveChecks.forEach((cb) => {
        const row = cb.closest('.existing-media-item');
        if (row) row.classList.toggle('is-removed', cb.checked);
        if (!cb.checked) kept++;
      });
      return kept;
    }

    existingRemoveChecks.forEach((cb) => {
      cb.addEventListener('change', () => {
        filterStudentsByClassAndMedia();
      });
    });

    // Komponen Select2 Multi-Select Pencarian Siswa (cepat, responsif mobile, tanpa dependensi eksternal)
    if (studentSelect) {
      studentSelect.style.display = 'none';
      const placeholder = studentSelect.getAttribute('data-placeholder') || 'Cari & pilih siswa...';
      const container = document.createElement('div');
      container.className = 's2-container';

      const control = document.createElement('div');
      control.className = 's2-control';

      const tagsHost = document.createElement('div');
      tagsHost.style.display = 'contents';

      const searchInput = document.createElement('input');
      searchInput.type = 'text';
      searchInput.className = 's2-search';
      searchInput.autocomplete = 'off';
      searchInput.placeholder = placeholder;

      const dropdown = document.createElement('div');
      dropdown.className = 's2-dropdown';
      dropdown.setAttribute('role', 'listbox');

      control.appendChild(tagsHost);
      control.appendChild(searchInput);
      container.appendChild(control);
      container.appendChild(dropdown);
      studentSelect.parentNode.insertBefore(container, studentSelect.nextSibling);

      function renderS2() {
        const query = searchInput.value.trim().toLowerCase();
        const options = Array.from(studentSelect.options);

        tagsHost.innerHTML = '';
        let selectedCount = 0;

        options.forEach((opt) => {
          if (!opt.selected || opt.hidden) return;
          selectedCount++;
          const tag = document.createElement('span');
          tag.className = 's2-tag';
          tag.innerHTML = `<span>${escapeHtml(opt.textContent.trim())}</span><button type="button" class="s2-tag-del" aria-label="Hapus ${escapeHtml(opt.textContent.trim())}">&times;</button>`;
          tag.querySelector('button').addEventListener('click', (ev) => {
            ev.stopPropagation();
            opt.selected = false;
            renderS2();
          });
          tagsHost.appendChild(tag);
        });

        searchInput.placeholder = selectedCount > 0 ? 'Tambah siswa...' : placeholder;

        dropdown.innerHTML = '';
        let visibleCount = 0;

        options.forEach((opt) => {
          if (opt.hidden) return;
          const label = opt.textContent.trim();
          if (query !== '' && !label.toLowerCase().includes(query)) return;
          visibleCount++;

          const item = document.createElement('div');
          const locked = opt.disabled;
          item.className = 's2-option' + (opt.selected ? ' is-selected' : '') + (locked ? ' is-locked' : '');
          item.setAttribute('role', 'option');
          item.setAttribute('aria-selected', opt.selected ? 'true' : 'false');
          item.innerHTML = `
            <span>${escapeHtml(label)}</span>
            <span style="font-size:0.75rem">${locked ? 'Tanpa izin foto' : (opt.selected ? 'Terpilih ✓' : '')}</span>
          `;
          item.addEventListener('mousedown', (ev) => {
            ev.preventDefault(); // Jaga fokus tetap di kotak pencarian agar bisa pilih banyak beruntun
            if (locked) return;
            opt.selected = !opt.selected;
            searchInput.value = '';
            renderS2();
          });
          dropdown.appendChild(item);
        });

        if (visibleCount === 0) {
          const empty = document.createElement('div');
          empty.className = 's2-empty';
          empty.textContent = query !== '' ? 'Siswa tidak ditemukan pada kelas ini.' : 'Belum ada siswa terdaftar di kelas ini.';
          dropdown.appendChild(empty);
        }
      }

      control.addEventListener('click', () => {
        container.classList.add('is-open');
        searchInput.focus();
      });
      searchInput.addEventListener('focus', () => {
        container.classList.add('is-open');
        renderS2();
      });
      searchInput.addEventListener('input', () => {
        container.classList.add('is-open');
        renderS2();
      });
      searchInput.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape') {
          container.classList.remove('is-open');
        } else if (ev.key === 'Backspace' && searchInput.value === '') {
          const selectedOpts = Array.from(studentSelect.options).filter((o) => o.selected && !o.hidden);
          if (selectedOpts.length > 0) {
            selectedOpts[selectedOpts.length - 1].selected = false;
            renderS2();
          }
        }
      });
      document.addEventListener('click', (ev) => {
        if (!container.contains(ev.target)) {
          container.classList.remove('is-open');
        }
      });

      const selectAllBtn = document.getElementById('s2SelectAllBtn');
      const clearAllBtn = document.getElementById('s2ClearAllBtn');
      if (selectAllBtn) {
        selectAllBtn.addEventListener('click', () => {
          Array.from(studentSelect.options).forEach((o) => {
            if (!o.hidden && !o.disabled) o.selected = true;
          });
          renderS2();
        });
      }
      if (clearAllBtn) {
        clearAllBtn.addEventListener('click', () => {
          Array.from(studentSelect.options).forEach((o) => { o.selected = false; });
          renderS2();
        });
      }

      s2Refresh = renderS2;
    }

    function filterStudentsByClassAndMedia() {
      const cid = classSelect ? classSelect.value : '';
      const hasMedia = (countKeptExistingMedia() + preparedItems.length) > 0;
      const tagBox = document.getElementById('studentTagSection');
      if (tagBox) tagBox.style.display = cid === '' ? 'none' : 'flex';
      if (visibilityWrap) visibilityWrap.style.display = cid === '' ? 'none' : 'flex';
      if (ownerSchoolWrap) ownerSchoolWrap.style.display = cid === '' ? 'flex' : 'none';

      if (studentSelect) {
        Array.from(studentSelect.options).forEach((opt) => {
          const sClass = opt.getAttribute('data-class-id');
          const consent = opt.getAttribute('data-photo-consent') === '1';
          const matchClass = cid !== '' && sClass === cid;
          opt.hidden = !matchClass;
          if (!matchClass) opt.selected = false;

          // Blokir penandaan anak tanpa photo_consent bila ada media (design.md §8).
          if (hasMedia && !consent) {
            opt.selected = false;
            opt.disabled = true;
          } else {
            opt.disabled = false;
          }
        });
        s2Refresh();
      }
    }

    if (classSelect) classSelect.addEventListener('change', filterStudentsByClassAndMedia);

    async function compressImageToWebp(file, limitKb) {
      const bitmap = await createImageBitmap(file);
      const maxDim = 1600;
      const scale = Math.min(1, maxDim / Math.max(bitmap.width, bitmap.height));
      const w = Math.max(1, Math.round(bitmap.width * scale));
      const h = Math.max(1, Math.round(bitmap.height * scale));
      const canvas = document.createElement('canvas');
      canvas.width = w;
      canvas.height = h;
      const ctx = canvas.getContext('2d');
      ctx.drawImage(bitmap, 0, 0, w, h);
      if (bitmap.close) bitmap.close();

      for (const quality of [0.82, 0.70, 0.58, 0.46]) {
        const blob = await new Promise((res) => canvas.toBlob(res, 'image/webp', quality));
        if (blob && blob.size <= limitKb * 1024) {
          return {
            file: new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp' }),
            poster: null,
            previewUrl: URL.createObjectURL(blob),
            width: w,
            height: h,
            durationMs: null,
            overLimit: false
          };
        }
      }
      const fallback = await new Promise((res) => canvas.toBlob(res, 'image/webp', 0.40));
      const finalFile = fallback
        ? new File([fallback], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp' })
        : file;
      return {
        file: finalFile,
        poster: null,
        previewUrl: URL.createObjectURL(finalFile),
        width: w,
        height: h,
        durationMs: null,
        overLimit: finalFile.size > limitKb * 1024
      };
    }

    function inspectAndPosterVideo(file, limitKb, limitSec) {
      return new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const video = document.createElement('video');
        video.preload = 'metadata';
        video.muted = true;
        video.playsInline = true;
        video.src = url;

        video.onerror = () => {
          URL.revokeObjectURL(url);
          reject(new Error(`Video "${file.name}" tidak dapat dibaca browser.`));
        };

        video.onloadedmetadata = () => {
          const durationSec = video.duration || 0;
          const w = video.videoWidth || 640;
          const h = video.videoHeight || 360;
          if (durationSec > limitSec) {
            URL.revokeObjectURL(url);
            reject(new Error(`Durasi video "${file.name}" (${Math.ceil(durationSec)} dtk) melebihi batas ${limitSec} detik.`));
            return;
          }
          video.currentTime = Math.min(0.4, Math.max(0, durationSec / 4));
        };

        video.onseeked = () => {
          const maxThumb = 640;
          const ratio = Math.min(1, maxThumb / Math.max(video.videoWidth || 640, video.videoHeight || 360));
          const cw = Math.max(1, Math.round((video.videoWidth || 640) * ratio));
          const ch = Math.max(1, Math.round((video.videoHeight || 360) * ratio));
          const canvas = document.createElement('canvas');
          canvas.width = cw;
          canvas.height = ch;
          canvas.getContext('2d').drawImage(video, 0, 0, cw, ch);
          canvas.toBlob((blob) => {
            const posterFile = blob ? new File([blob], 'poster.webp', { type: 'image/webp' }) : null;
            const previewUrl = blob ? URL.createObjectURL(blob) : '';
            const durationMs = Math.round((video.duration || 0) * 1000);
            const vw = video.videoWidth || cw;
            const vh = video.videoHeight || ch;
            URL.revokeObjectURL(url);
            resolve({
              file,
              poster: posterFile,
              previewUrl,
              width: vw,
              height: vh,
              durationMs,
              overLimit: file.size > limitKb * 1024
            });
          }, 'image/webp', 0.72);
        };
      });
    }

    function renderPrepared() {
      previewList.innerHTML = '';
      let anyOver = false;
      preparedItems.forEach((item, idx) => {
        const kb = Math.ceil(item.file.size / 1024);
        const isVideo = item.file.type.startsWith('video/');
        const isPdf = item.file.type === 'application/pdf';
        const capKb = isVideo ? maxVidKb : (isPdf ? maxDocKb : maxImgKb);
        const typeLabel = isVideo ? 'Video' : (isPdf ? 'Dokumen PDF' : 'Foto WebP terkompres');
        if (item.overLimit) anyOver = true;

        const row = document.createElement('div');
        row.className = 'upload-item' + (item.overLimit ? ' is-over' : '');
        row.innerHTML = `
          ${item.previewUrl ? `<img class="upload-thumb" src="${item.previewUrl}" alt="">` : ''}
          <div style="flex:1;min-width:0">
            <div style="font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${escapeHtml(item.file.name)}</div>
            <div style="font-size:0.75rem">${typeLabel} · <strong>${kb.toLocaleString('id-ID')} KB</strong> / maks. ${capKb.toLocaleString('id-ID')} KB</div>
          </div>
          <button type="button" class="btn btn-sm btn-secondary" data-remove-idx="${idx}">Hapus</button>
        `;
        previewList.appendChild(row);
      });
      if (submitBtn) submitBtn.disabled = anyOver;
      filterStudentsByClassAndMedia();
    }

    previewList.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-remove-idx]');
      if (!btn) return;
      const idx = Number(btn.getAttribute('data-remove-idx'));
      preparedItems.splice(idx, 1);
      renderPrepared();
    });

    if (fileInput) {
      fileInput.addEventListener('change', async () => {
        errorBox.style.display = 'none';
        errorBox.textContent = '';
        const chosen = Array.from(fileInput.files || []);
        fileInput.value = '';
        if (countKeptExistingMedia() + preparedItems.length + chosen.length > maxFiles) {
          errorBox.textContent = `Maksimal ${maxFiles} file dalam satu posting.`;
          errorBox.style.display = 'flex';
          return;
        }

        for (const f of chosen) {
          try {
            if (f.type.startsWith('image/')) {
              const res = await compressImageToWebp(f, maxImgKb);
              preparedItems.push(res);
            } else if (f.type.startsWith('video/')) {
              if (f.size > maxVidKb * 1024) {
                const actualKb = Math.ceil(f.size / 1024);
                throw new Error(`Video "${f.name}" berukuran ${actualKb.toLocaleString('id-ID')} KB, melebihi batas ${maxVidKb.toLocaleString('id-ID')} KB. Pangkas durasi/resolusi video terlebih dahulu.`);
              }
              const res = await inspectAndPosterVideo(f, maxVidKb, maxVidSec);
              preparedItems.push(res);
            } else if (f.type === 'application/pdf') {
              if (f.size > maxDocKb * 1024) {
                const actualKb = Math.ceil(f.size / 1024);
                throw new Error(`Dokumen PDF "${f.name}" (${actualKb.toLocaleString('id-ID')} KB) melebihi batas ${maxDocKb.toLocaleString('id-ID')} KB.`);
              }
              preparedItems.push({ file: f, poster: null, previewUrl: '', width: null, height: null, durationMs: null, overLimit: false });
            } else {
              throw new Error(`Format "${f.name}" belum didukung.`);
            }
          } catch (err) {
            errorBox.textContent = err.message || 'Gagal memproses file.';
            errorBox.style.display = 'flex';
          }
        }
        renderPrepared();
      });
    }

    postForm.addEventListener('submit', (e) => {
      e.preventDefault();
      if (!navigator.onLine) {
        errorBox.textContent = 'Tidak ada koneksi internet. Sambungkan perangkat sebelum mengunggah aktivitas.';
        errorBox.style.display = 'flex';
        return;
      }

      const fd = new FormData(postForm);
      fd.delete('media[]');
      preparedItems.forEach((item, i) => {
        fd.append('media[]', item.file, item.file.name);
        if (item.poster) fd.append(`posters[${i}]`, item.poster, `poster_${i}.webp`);
        if (item.width) fd.append(`meta[${i}][width]`, String(item.width));
        if (item.height) fd.append(`meta[${i}][height]`, String(item.height));
        if (item.durationMs) fd.append(`meta[${i}][duration_ms]`, String(item.durationMs));
      });

      submitBtn.disabled = true;
      errorBox.style.display = 'none';
      if (progressWrap) progressWrap.style.display = 'block';

      const xhr = new XMLHttpRequest();
      xhr.open('POST', postForm.action, true);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

      xhr.upload.onprogress = (ev) => {
        if (ev.lengthComputable && progressFill && progressText) {
          const pct = Math.round((ev.loaded / ev.total) * 100);
          progressFill.style.width = pct + '%';
          progressText.textContent = `Mengunggah ${pct}% (${Math.ceil(ev.loaded / 1024)} KB)...`;
        }
      };

      xhr.onload = () => {
        let json = null;
        try { json = JSON.parse(xhr.responseText); } catch (_) {}
        if (xhr.status >= 200 && xhr.status < 300 && json && json.ok) {
          window.location.href = json.redirect || cfg.feedUrl || './feed';
          return;
        }
        submitBtn.disabled = false;
        if (progressWrap) progressWrap.style.display = 'none';
        errorBox.textContent = (json && json.message) ? json.message : 'Unggahan gagal diproses. Coba lagi.';
        errorBox.style.display = 'flex';
      };

      xhr.onerror = () => {
        submitBtn.disabled = false;
        if (progressWrap) progressWrap.style.display = 'none';
        errorBox.textContent = 'Jaringan terputus saat mengunggah. Periksa sinyal lalu coba lagi.';
        errorBox.style.display = 'flex';
      };

      xhr.send(fd);
    });

    filterStudentsByClassAndMedia();
  }

  /* ---- 7. Konfirmasi Aksi Destruktif ---- */
  document.addEventListener('submit', (e) => {
    const msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
    }
  });

  /* ---- 8. Registrasi & Listener Push Notification FCM Web (Foreground + Background) ---- */
  const enablePushBtn = document.getElementById('enableFcmPushBtn');
  let fcmReadyPromise = null;

  async function initFcmWeb(interactive) {
    if (!('Notification' in window) || !('serviceWorker' in navigator)) {
      if (interactive) showSnack('Browser perangkat ini belum mendukung Web Push.');
      return null;
    }
    if (!cfg.fcmWeb || !cfg.fcmWeb.apiKey) {
      if (interactive) showSnack('Izin browser aktif. Isi kunci FCM Web di .env untuk menerima push jarak jauh.');
      return null;
    }

    let perm = Notification.permission;
    if (perm !== 'granted') {
      if (!interactive) return null;
      perm = await Notification.requestPermission();
      if (perm !== 'granted') {
        showSnack('Izin notifikasi belum diberikan pada pengaturan browser.');
        return null;
      }
    }

    if (!fcmReadyPromise) {
      fcmReadyPromise = (async () => {
        await loadScript('https://www.gstatic.com/firebasejs/10.14.1/firebase-app-compat.js');
        await loadScript('https://www.gstatic.com/firebasejs/10.14.1/firebase-messaging-compat.js');
        if (!window.firebase.apps || window.firebase.apps.length === 0) {
          window.firebase.initializeApp({
            apiKey: cfg.fcmWeb.apiKey,
            authDomain: cfg.fcmWeb.authDomain,
            projectId: cfg.fcmWeb.projectId,
            messagingSenderId: cfg.fcmWeb.senderId,
            appId: cfg.fcmWeb.appId
          });
        }
        // Hapus registrasi firebase-messaging-sw.js lama bila masih tersisa agar tidak bentrok dengan sw.js
        const regs = await navigator.serviceWorker.getRegistrations();
        for (const r of regs) {
          const scriptUrl = (r.active && r.active.scriptURL) || (r.installing && r.installing.scriptURL) || '';
          if (scriptUrl.includes('firebase-messaging-sw.js')) {
            await r.unregister().catch(() => {});
          }
        }

        // Gunakan satu Service Worker terpadu (sw.js) untuk offline + push FCM & paksa cek versi terbaru
        const regNew = await navigator.serviceWorker.register(cfg.swUrl);
        if (regNew && regNew.update) regNew.update().catch(() => {});
        const swReg = await navigator.serviceWorker.ready;
        const messaging = window.firebase.messaging();

        // Tampilkan notifikasi saat tab sedang terbuka di foreground
        messaging.onMessage((payload) => {
          const n = (payload && payload.notification) ? payload.notification : {};
          const title = n.title || 'Notifikasi Baru';
          const body = n.body || '';
          const link = (payload && payload.data && payload.data.link) ? payload.data.link : '';

          showPushBanner(title, body, link);
          if (Notification.permission === 'granted') {
            try {
              const notif = new Notification(title, {
                body: body,
                icon: (cfg.icon192Url || './assets/icons/icon-192.png')
              });
              if (link) {
                notif.onclick = () => {
                  window.focus();
                  window.location.href = link;
                  notif.close();
                };
              }
            } catch (_) {
              if (swReg && swReg.showNotification) {
                swReg.showNotification(title, { body: body, data: { link: link } }).catch(() => {});
              }
            }
          }
        });

        return { swReg, messaging };
      })().catch((err) => {
        fcmReadyPromise = null;
        throw err;
      });
    }

    const { swReg, messaging } = await fcmReadyPromise;
    // Paksa rotasi token sekali saat migrasi ke sw.js v3 agar tidak memakai token lama dari IndexedDB
    if (localStorage.getItem('ps_fcm_sw_ver') !== 'v3') {
      await messaging.deleteToken().catch(() => {});
      localStorage.removeItem('ps_web_fcm_token');
      sessionStorage.removeItem('ps_web_fcm_synced');
      localStorage.setItem('ps_fcm_sw_ver', 'v3');
    }
    const token = await messaging.getToken({
      vapidKey: cfg.fcmWeb.vapidKey,
      serviceWorkerRegistration: swReg
    });

    if (token) {
      const prev = localStorage.getItem('ps_web_fcm_token') || '';
      const synced = sessionStorage.getItem('ps_web_fcm_synced') || '';
      if (interactive || token !== prev || synced !== token) {
        const fd = new URLSearchParams({ fcm_token: token, platform: 'web' });
        if (cfg.csrfName && cfg.csrfHash) fd.set(cfg.csrfName, cfg.csrfHash);
        const res = await fetch(cfg.deviceRegisterUrl, {
          method: 'POST',
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
          body: fd
        });
        if (res.ok) {
          localStorage.setItem('ps_web_fcm_token', token);
          sessionStorage.setItem('ps_web_fcm_synced', token);
        }
      }
      if (enablePushBtn) {
        enablePushBtn.textContent = '✓ Notifikasi Push Aktif di Perangkat Ini';
      }
      if (interactive) {
        showSnack('Notifikasi push berhasil diaktifkan pada perangkat ini.');
      }
    }

    return token;
  }

  // Ekspos agar banner PWA Installer dapat langsung mengaktifkan FCM saat tombol Install diklik
  window.pschoolEnableFcm = initFcmWeb;

  if (enablePushBtn) {
    enablePushBtn.addEventListener('click', async () => {
      try {
        enablePushBtn.disabled = true;
        await initFcmWeb(true);
      } catch (_) {
        showSnack('Gagal mendaftarkan token FCM. Periksa konfigurasi Firebase.');
      } finally {
        enablePushBtn.disabled = false;
      }
    });
  }

  // Banner notifikasi push melayang di bagian ATAS layar (desktop & mobile safe-area)
  function showPushBanner(title, body, link) {
    const old = document.getElementById('psPushToast');
    if (old) old.remove();
    const box = document.createElement('div');
    box.id = 'psPushToast';
    box.setAttribute('role', 'status');
    box.setAttribute('aria-live', 'polite');
    box.style.cssText = 'position:fixed;top:calc(12px + env(safe-area-inset-top,0px));left:50%;transform:translateX(-50%);z-index:260;width:min(440px,calc(100vw - 24px));background:#FFFFFF;border:1px solid var(--primary-border,#CBD5E1);border-left:4px solid var(--primary-600,#2F6F6B);border-radius:10px;box-shadow:0 12px 32px rgba(15,23,42,.22);padding:12px 14px;display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-family:inherit';

    const content = document.createElement('div');
    content.style.cssText = 'flex:1;min-width:0';
    const h = document.createElement('div');
    h.style.cssText = 'font-weight:700;font-size:0.875rem;color:#0F172A;margin-bottom:2px';
    h.textContent = title || 'Notifikasi Baru';
    const p = document.createElement('div');
    p.style.cssText = 'font-size:0.8125rem;color:#475569;line-height:1.4';
    p.textContent = body || '';
    content.appendChild(h);
    if (body) content.appendChild(p);

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.textContent = '×';
    closeBtn.style.cssText = 'border:none;background:#F1F5F9;color:#475569;width:26px;height:26px;border-radius:6px;font-size:1rem;line-height:1;cursor:pointer;flex-shrink:0';
    closeBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      box.remove();
    });

    box.appendChild(content);
    box.appendChild(closeBtn);
    box.addEventListener('click', () => {
      box.remove();
      if (link) window.location.href = link;
    });
    document.body.appendChild(box);
    setTimeout(() => { if (box.parentNode) box.remove(); }, 8000);
  }

  // Terima broadcast langsung dari sw.js saat Push FCM tiba (tampil di atas layar)
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('message', (ev) => {
      const msg = ev && ev.data;
      if (!msg || msg.type !== 'PSCHOOL_PUSH') return;
      showPushBanner(msg.title || 'Notifikasi Baru', msg.body || '', msg.link || '');
    });
  }

  // Banner permintaan izin notifikasi FCM (muncul di browser & PWA bila izin masih 'default')
  function showFcmPermissionPrompt() {
    if (document.getElementById('psFcmPromptBar')) return;
    const bar = document.createElement('div');
    bar.id = 'psFcmPromptBar';
    bar.setAttribute('role', 'region');
    bar.setAttribute('aria-label', 'Aktifkan notifikasi');
    bar.style.cssText = 'position:fixed;top:calc(12px + env(safe-area-inset-top,0px));left:50%;transform:translateX(-50%);z-index:255;width:min(460px,calc(100vw - 24px));background:#FFFFFF;border:1px solid var(--primary-border,#CBD5E1);border-left:4px solid var(--primary-600,#2F6F6B);border-radius:10px;box-shadow:0 12px 32px rgba(15,23,42,.20);padding:12px 14px;display:flex;align-items:center;gap:10px;font-family:inherit';

    const info = document.createElement('div');
    info.style.cssText = 'flex:1;min-width:0';
    const title = document.createElement('div');
    title.style.cssText = 'font-weight:700;font-size:0.875rem;color:#0F172A;margin-bottom:2px';
    title.textContent = 'Aktifkan Notifikasi Push';
    const desc = document.createElement('div');
    desc.style.cssText = 'font-size:0.78rem;color:#475569;line-height:1.35';
    desc.textContent = 'Agar kabar aktivitas anak, izin/sakit, dan tagihan langsung masuk ke perangkat ini.';
    info.appendChild(title);
    info.appendChild(desc);

    const allowBtn = document.createElement('button');
    allowBtn.type = 'button';
    allowBtn.textContent = 'Izinkan';
    allowBtn.style.cssText = 'border:none;background:var(--primary-600,#2F6F6B);color:#FFFFFF;font-weight:700;font-size:0.8125rem;padding:8px 12px;border-radius:8px;cursor:pointer;white-space:nowrap;flex-shrink:0';
    allowBtn.addEventListener('click', async () => {
      allowBtn.disabled = true;
      allowBtn.textContent = 'Memproses...';
      try {
        await initFcmWeb(true);
        bar.remove();
      } catch (_) {
        allowBtn.disabled = false;
        allowBtn.textContent = 'Izinkan';
      }
    });

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Nanti saja');
    closeBtn.textContent = '×';
    closeBtn.style.cssText = 'border:none;background:#F1F5F9;color:#475569;width:28px;height:28px;border-radius:6px;font-size:1rem;line-height:1;cursor:pointer;flex-shrink:0';
    closeBtn.addEventListener('click', () => {
      sessionStorage.setItem('ps_fcm_prompt_dismissed', '1');
      bar.remove();
    });

    bar.appendChild(info);
    bar.appendChild(allowBtn);
    bar.appendChild(closeBtn);
    document.body.appendChild(bar);
  }

  // Aktifkan otomatis:
  // (1) Jika izin sudah 'granted' -> langsung sinkronisasi token FCM ke server.
  // (2) Jika izin masih 'default' -> tampilkan banner izin 1-klik + minta izin otomatis pada sentuhan pertama (browser & PWA).
  if (cfg.fcmWeb && cfg.fcmWeb.apiKey && 'Notification' in window) {
    if (Notification.permission === 'granted') {
      window.addEventListener('load', () => {
        initFcmWeb(false).catch(() => {});
      });
    } else if (Notification.permission === 'default') {
      if (!sessionStorage.getItem('ps_fcm_prompt_dismissed')) {
        window.addEventListener('load', () => {
          setTimeout(() => {
            if (Notification.permission === 'default') {
              showFcmPermissionPrompt();
            }
          }, 900);
        });
      }
      if (!localStorage.getItem('ps_fcm_auto_asked')) {
        const autoAskOnce = () => {
          if (Notification.permission !== 'default') return;
          localStorage.setItem('ps_fcm_auto_asked', '1');
          initFcmWeb(true).then(() => {
            const bar = document.getElementById('psFcmPromptBar');
            if (bar) bar.remove();
          }).catch(() => {});
        };
        window.addEventListener('pointerdown', autoAskOnce, { once: true, passive: true });
      }
    }
  }

  // Sertakan fcm_token saat logout agar perangkat tidak menerima notifikasi akun sebelumnya.
  document.querySelectorAll('form[data-logout-form]').forEach((f) => {
    f.addEventListener('submit', () => {
      const savedToken = localStorage.getItem('ps_web_fcm_token') || '';
      const hidden = f.querySelector('input[name="fcm_token"]');
      if (hidden && savedToken) hidden.value = savedToken;
    });
  });

  function loadScript(src) {
    return new Promise((resolve, reject) => {
      if (document.querySelector(`script[src="${src}"]`)) {
        resolve();
        return;
      }
      const s = document.createElement('script');
      s.src = src;
      s.onload = resolve;
      s.onerror = reject;
      document.head.appendChild(s);
    });
  }

  function escapeHtml(str) {
    return String(str).replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
  }

  /* ---- 9. Laci Navigasi Mobile & Tombol Back Sistem Android / Standalone PWA ---- */
  const navDrawer = document.getElementById('mobileNavDrawer');
  const navOpenBtns = document.querySelectorAll('[data-nav-open]');
  const navCloseBtns = document.querySelectorAll('[data-nav-close]');

  function setNavDrawer(open) {
    if (!navDrawer) return;
    document.body.classList.toggle('is-nav-open', open);
    navDrawer.setAttribute('aria-hidden', open ? 'false' : 'true');
    navOpenBtns.forEach((btn) => btn.setAttribute('aria-expanded', open ? 'true' : 'false'));
  }

  navOpenBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const next = !document.body.classList.contains('is-nav-open');
      setNavDrawer(next);
    });
  });
  navCloseBtns.forEach((btn) => {
    btn.addEventListener('click', () => setNavDrawer(false));
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.body.classList.contains('is-nav-open')) {
      setNavDrawer(false);
    }
  });

  const isStandalone = window.matchMedia && window.matchMedia('(display-mode: standalone)').matches;
  if (isStandalone && cfg.isRootScreen && window.history.length <= 2) {
    window.history.pushState({ psRootGuard: true }, '');
    let exitArmed = false;
    window.addEventListener('popstate', () => {
      if (document.body.classList.contains('is-nav-open')) {
        setNavDrawer(false);
        window.history.pushState({ psRootGuard: true }, '');
        return;
      }
      if (lightbox && lightbox.classList.contains('is-open')) {
        lightbox.classList.remove('is-open');
        window.history.pushState({ psRootGuard: true }, '');
        return;
      }
      if (!exitArmed) {
        exitArmed = true;
        showSnack('Tekan kembali sekali lagi untuk keluar dari aplikasi.');
        window.history.pushState({ psRootGuard: true }, '');
        setTimeout(() => { exitArmed = false; }, 2500);
      }
    });
  }

  syncOnlineState();
})();


// Toggle Love / Like AJAX pada kartu feed & halaman detail (termasuk kartu infinite scroll)
document.addEventListener('submit', function (e) {
  var form = e.target && e.target.closest ? e.target.closest('form.js-like-form') : null;
  if (!form) return;
  e.preventDefault();

  var btn    = form.querySelector('.js-like-btn');
  var postId = form.getAttribute('data-post-id');
  if (btn) btn.disabled = true;

  fetch(form.action, {
    method: 'POST',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
    body: new FormData(form)
  })
    .then(function (r) { return r.json(); })
    .then(function (json) {
      if (json && json.csrf) {
        document.querySelectorAll('input[name="' + (form.querySelector('input[type="hidden"]')?.name || '') + '"]').forEach(function (inp) {
          inp.value = json.csrf;
        });
      }
      if (json && json.ok) {
        if (btn) {
          btn.classList.toggle('is-liked', !!json.liked);
          btn.setAttribute('aria-pressed', json.liked ? 'true' : 'false');
          var svg = btn.querySelector('svg');
          if (svg) svg.setAttribute('fill', json.liked ? '#E11D48' : 'none');
          var pill = btn.closest('.fb-like-pill');
          if (pill) pill.classList.toggle('is-liked', !!json.liked);
        }
        document.querySelectorAll('.js-like-count[data-post-id="' + postId + '"]').forEach(function (el) {
          el.textContent = Number(json.like_count || 0).toLocaleString('id-ID');
        });
      }
    })
    .catch(function () {})
    .finally(function () {
      if (btn) btn.disabled = false;
    });
});


// Popup daftar orang yang menyukai (Love/Like) saat klik angka count
document.addEventListener('click', function (e) {
  var btn = e.target && e.target.closest ? e.target.closest('.js-likes-list-btn') : null;
  if (!btn) return;
  var url = btn.getAttribute('data-likes-url');
  if (!url) return;

  var old = document.getElementById('psLikesModal');
  if (old) old.remove();

  var modal = document.createElement('div');
  modal.id = 'psLikesModal';
  modal.className = 'fb-likes-backdrop';
  modal.innerHTML =
    '<div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-label="Disukai oleh">' +
      '<div class="fb-likes-head">' +
        '<span>Disukai oleh</span>' +
        '<button type="button" class="btn btn-sm btn-text" id="psLikesClose" aria-label="Tutup">&times;</button>' +
      '</div>' +
      '<div class="fb-likes-body" id="psLikesBody" style="font-size:0.875rem;color:var(--neutral-600)">Memuat daftar...</div>' +
    '</div>';
  document.body.appendChild(modal);

  var close = function () { modal.remove(); };
  modal.addEventListener('click', function (ev) { if (ev.target === modal) close(); });
  modal.querySelector('#psLikesClose').addEventListener('click', close);

  var esc = function (s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    });
  };

  fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
    .then(function (r) { return r.json(); })
    .then(function (json) {
      var body = modal.querySelector('#psLikesBody');
      if (!body) return;
      if (!json || !json.ok || !Array.isArray(json.likers) || json.likers.length === 0) {
        body.innerHTML = '<div style="text-align:center;padding:16px 0">Belum ada yang menyukai postingan ini.</div>';
        return;
      }
      body.innerHTML = json.likers.map(function (u) {
        return '<div class="row-between" style="gap:8px">' +
          '<div class="row" style="gap:8px;min-width:0">' +
            '<span class="avatar" style="width:32px;height:32px;font-size:0.75rem;flex-shrink:0">' + esc(u.initials) + '</span>' +
            '<div style="min-width:0">' +
              '<div style="font-weight:700;font-size:0.875rem;color:var(--neutral-900)">' + esc(u.name) + '</div>' +
              '<div style="font-size:0.75rem;color:var(--neutral-600)">' + esc(u.role_label) + ' · ' + esc(u.time_ago) + '</div>' +
            '</div>' +
          '</div>' +
          '<svg width="15" height="15" viewBox="0 0 24 24" fill="#E11D48" stroke="#E11D48" stroke-width="2" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>' +
        '</div>';
      }).join('');
    })
    .catch(function () {
      var body = modal.querySelector('#psLikesBody');
      if (body) body.textContent = 'Gagal memuat daftar penyuka.';
    });
});

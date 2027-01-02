<?php
use yii\helpers\Html;
use yii\helpers\Json;
/** @var array $config */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Panggil Pasien Poli - SIMGoS</title>
  <style>
    :root {
      --bg: #e8edf1;
      --card: #ffffff;
      --border: #cbd5e1;
      --text: #0f172a;
      --muted: #64748b;
      --primary: #0b6e61;
      --primary-dark: #09524a;
      --green: #15803d;
      --green-bg: #ecfdf5;
      --red: #b91c1c;
      --red-bg: #fef2f2;
      --amber: #b45309;
      --amber-bg: #fffbeb;
      --purple: #6d28d9;
      --slate: #475569;
    }
    * { box-sizing: border-box; font-family: "Segoe UI", system-ui, -apple-system, sans-serif; }
    body { margin: 0; background: var(--bg); color: var(--text); }
    .pill {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 3px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
    }
    .pill-mysql { background: #15803d; color: #fff; }
    .btn {
      border: none;
      border-radius: 4px;
      padding: 7px 12px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      transition: background-color 0.15s, border-color 0.15s;
    }
    .btn:disabled { opacity: 0.45; cursor: not-allowed; }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-primary:hover:not(:disabled) { background: var(--primary-dark); }
    .btn-green { background: var(--green); color: #fff; }
    .btn-green:hover:not(:disabled) { background: #166534; }
    .btn-amber { background: #f59e0b; color: #1e293b; }
    .btn-amber:hover:not(:disabled) { background: #d97706; color: #fff; }
    .btn-outline { background: #334155; color: #fff; }
    .btn-outline:hover:not(:disabled) { background: #475569; }
    .btn-light { background: #ffffff; color: #1e293b; border: 1px solid var(--border); }
    .btn-light:hover:not(:disabled) { background: #f1f5f9; }
    .btn-sm { padding: 5px 10px; font-size: 12px; }

    .container { width: 100%; max-width: 100%; margin: 0; padding: 12px 14px 24px; display: grid; gap: 12px; }
    .card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: 4px;
      overflow: hidden;
    }
    .card-header {
      background: #f8fafc;
      border-bottom: 1px solid var(--border);
      padding: 9px 14px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }
    .card-body { padding: 12px 14px; }
    .card-title {
      margin: 0;
      font-size: 14px;
      font-weight: 800;
      color: var(--text);
      text-transform: uppercase;
      letter-spacing: 0.3px;
    }
    .form-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 12px;
      align-items: end;
    }
    .field label { display: block; font-size: 12px; font-weight: 600; color: var(--muted); margin-bottom: 4px; }
    .field select, .field input[type="time"], .field input[type="text"] {
      width: 100%;
      padding: 7px 10px;
      border: 1px solid var(--border);
      border-radius: 4px;
      font-size: 13px;
      background: #fff;
      color: var(--text);
    }
    .field select:focus, .field input[type="time"]:focus, .field input[type="text"]:focus, #searchInput:focus, #tanggalFilter:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 2px rgba(11, 110, 97, 0.14);
    }

    .status-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
      gap: 8px;
      margin-top: 6px;
    }
    .status-btn {
      border: 1px solid var(--border);
      border-radius: 4px;
      padding: 8px 10px;
      background: #ffffff;
      color: #334155;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      text-align: center;
      transition: background-color 0.15s, border-color 0.15s, color 0.15s;
      display: flex;
      justify-content: center;
      align-items: center;
    }
    .status-btn:hover { background: #f8fafc; border-color: #94a3b8; }
    .status-btn.active[data-status="1"] { background: #475569; border-color: #334155; color: #ffffff; }
    .status-btn.active[data-status="2"] { background: #15803d; border-color: #166534; color: #ffffff; }
    .status-btn.active[data-status="3"] { background: #6d28d9; border-color: #5b21b6; color: #ffffff; }
    .status-btn.active[data-status="4"] { background: #b91c1c; border-color: #991b1b; color: #ffffff; }
    .status-btn.active[data-status="5"] { background: #c2410c; border-color: #9a3412; color: #ffffff; }

    .banner {
      margin-top: 12px;
      padding: 9px 12px;
      border-radius: 4px;
      border: 1px solid transparent;
      border-left: 4px solid transparent;
      font-size: 13px;
      font-weight: 600;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }
    .banner-danger { background: var(--red-bg); color: #991b1b; border-color: #fecaca; border-left-color: #b91c1c; }
    .banner-ok { background: var(--green-bg); color: #166534; border-color: #bbf7d0; border-left-color: #15803d; }
    .banner-warn { background: var(--amber-bg); color: #92400e; border-color: #fde68a; border-left-color: #d97706; }

    .now-calling {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 16px;
      background: #ffffff;
      color: var(--text);
      border: 1px solid var(--border);
      border-left: 5px solid var(--primary);
      border-radius: 4px;
      padding: 12px 16px;
    }
    .now-label {
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.6px;
      color: var(--muted);
      font-weight: 700;
    }
    .now-number {
      font-size: 26px;
      font-weight: 800;
      color: var(--primary);
      line-height: 1.2;
      font-variant-numeric: tabular-nums;
      margin-top: 2px;
    }
    .now-meta { font-size: 13px; color: #475569; margin-top: 2px; }

    .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; }
    .tabs { display: flex; gap: 6px; flex-wrap: wrap; }
    .tab-btn {
      padding: 6px 12px;
      border: 1px solid var(--border);
      background: #ffffff;
      color: #334155;
      border-radius: 4px;
      cursor: pointer;
      font-size: 12px;
      font-weight: 600;
    }
    .tab-btn:hover:not(.active) { background: #f8fafc; }
    .tab-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }

    .table-wrap { border: 1px solid var(--border); border-radius: 4px; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 9px 12px; border-bottom: 1px solid #e2e8f0; text-align: left; }
    th { background: #f1f5f9; color: #334155; font-weight: 700; font-size: 12px; text-transform: uppercase; border-bottom: 1px solid var(--border); }
    td:nth-child(1), td:nth-child(2) { font-variant-numeric: tabular-nums; }
    tbody tr:nth-child(even) td { background: #f8fafc; }
    tbody tr:hover td { background: #f0fdf9; }
    tbody tr:last-child td { border-bottom: none; }
    .badge { padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 700; display: inline-block; }
    .badge-wait { background: #fef3c7; color: #92400e; }
    .badge-done { background: #dcfce7; color: #166534; }
    .badge-calls { background: #e6f4f1; color: #0b6e61; margin-left: 4px; }

    .toast {
      position: fixed;
      right: 16px;
      bottom: 16px;
      max-width: 430px;
      padding: 12px 16px;
      border-radius: 4px;
      color: #fff;
      font-size: 13px;
      font-weight: 600;
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.2);
      z-index: 999;
      display: none;
    }
    .toast.show { display: block; }
    .toast.ok { background: #15803d; }
    .toast.err { background: #b91c1c; }
  </style>
</head>
<body>
  <main class="container">

    <section class="card">
      <div class="card-header">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <h2 class="card-title">Setting Dokter Poli</h2>
          <?php if (!$config['writes']): ?>
          <span class="pill pill-mysql">Hanya baca</span>
          <?php endif; ?>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <button type="button" class="btn btn-primary" id="openDisplay" disabled>Buka Display Poli &#8599;</button>
        </div>
      </div>

      <div class="card-body">
        <div class="form-grid">
          <div class="field">
            <label for="ruanganSelect">Pilih Poli</label>
            <select id="ruanganSelect"></select>
          </div>
          <div class="field">
            <label for="dokterSelect">Pilih Dokter</label>
            <select id="dokterSelect"></select>
          </div>
          <div class="field">
            <label for="jamMulai">Jam Mulai</label>
            <input type="time" id="jamMulai" />
          </div>
          <div class="field">
            <label for="jamSelesai">Jam Selesai</label>
            <input type="time" id="jamSelesai" />
          </div>
        </div>

        <div style="margin-top:12px;">
          <span style="font-size:12px;font-weight:600;color:#64748b;display:block;">Status Dokter:</span>
          <div class="status-grid" id="statusGrid">
            <button type="button" class="status-btn" data-status="1">1. Belum Hadir</button>
            <button type="button" class="status-btn" data-status="2">2. Sudah Hadir</button>
            <button type="button" class="status-btn" data-status="3">3. Sedang Ada Operasi</button>
            <button type="button" class="status-btn" data-status="4">4. Poli Selesai</button>
            <button type="button" class="status-btn" data-status="5">5. Dokter Cuti</button>
          </div>
        </div>

        <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;margin-top:12px;">
          <button class="btn btn-green" id="saveSetting" disabled>Simpan Setting</button>
        </div>

        <div id="settingBanner" class="banner banner-danger">
        </div>
      </div>
    </section>

    <section class="now-calling">
      <div>
        <div class="now-label">Panggilan Terakhir</div>
        <div id="nowNumber" class="now-number">-</div>
        <div id="nowPatient" class="now-meta">Belum ada panggilan di poli ini</div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button id="btnRecallActive" class="btn btn-light" disabled>Panggil Ulang</button>
        <button id="btnCallNext" class="btn btn-primary" disabled>Panggil Berikutnya &raquo;</button>
      </div>
    </section>

    <section class="card">
      <div class="card-header">
        <h2 class="card-title">Daftar Antrian Poli</h2>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <span style="font-size:12px;font-weight:600;color:#64748b;">Tanggal: <?= Html::encode($config['date']) ?></span>
          <button class="btn btn-light btn-sm" id="reload">Muat Ulang</button>
        </div>
      </div>

      <div class="card-body">
        <div class="toolbar">
          <div class="tabs">
            <button class="tab-btn active" data-filter="belum">Belum Dilayani (<span id="cntBelum">0</span>)</button>
            <button class="tab-btn" data-filter="selesai">Selesai Dilayani (<span id="cntSelesai">0</span>)</button>
            <button class="tab-btn" data-filter="semua">Semua (<span id="cntSemua">0</span>)</button>
          </div>
          <input type="text" id="searchInput" placeholder="Cari No. Antrian / RM / Nama..." style="max-width:260px;padding:7px 10px;border:1px solid #cbd5e1;border-radius:4px;font-size:13px;" />
        </div>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>No. Antrian</th>
                <th>No. RM</th>
                <th>Nama Pasien</th>
                <th>Status Pelayanan</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody id="queueBody">
              <tr><td colspan="5" style="text-align:center;color:#64748b;">Memuat data antrian...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>

  <div id="toast" role="status" class="toast"></div>

  <script>
    'use strict';
    const config = <?= Json::htmlEncode($config) ?>;
    const byId = id => document.getElementById(id);
    const room = byId('ruanganSelect'), doctor = byId('dokterSelect');
    const start = byId('jamMulai'), end = byId('jamSelesai');
    const statuses = document.querySelectorAll('.status-btn');
    const tabs = document.querySelectorAll('.tab-btn');
    let revision = 0, loading = false, writing = false, snapshot = null;
    let selectedStatus = 1, filter = 'belum', toastTimer;

    function notify(message, error = false) {
      const toast = byId('toast');
      toast.textContent = message;
      toast.className = 'toast show ' + (error ? 'err' : 'ok');
      clearTimeout(toastTimer);
      toastTimer = setTimeout(() => toast.className = 'toast', 4200);
    }

    async function api(action, query = {}, payload = null) {
      const url = new URL(config.apiUrl, location.href);
      url.searchParams.set('action', action);
      for (const [key, value] of Object.entries(query)) url.searchParams.set(key, value);
      const options = {cache: 'no-store', credentials: 'same-origin', headers: {Accept: 'application/json'}};
      if (payload) {
        options.method = 'POST';
        options.headers['Content-Type'] = 'application/json';
        options.headers['X-CSRF-Token'] = config.csrfToken;
        options.body = JSON.stringify(payload);
      }
      let response, result;
      try {
        response = await fetch(url, options);
        result = await response.json();
      } catch {
        throw new Error('Respons server tidak tersedia. Periksa koneksi dan sesi login Anda.');
      }
      if (!response.ok || !result?.success) throw new Error(result?.message || 'Permintaan gagal.');
      return result;
    }

    function chooseStatus(value) {
      selectedStatus = Number(value);
      statuses.forEach(button => {
        const active = Number(button.dataset.status) === selectedStatus;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', String(active));
      });
    }

    function setDoctors(schedules, preferred) {
      doctor.replaceChildren();
      for (const item of schedules) {
        if (String(item.ruangan_id) !== room.value) continue;
        doctor.add(new Option(`${item.dokter_nama} (${item.jam_mulai} - ${item.jam_selesai})`, item.id));
      }
      if (!doctor.length) doctor.add(new Option('-- Tidak ada jadwal HFIS --', ''));
      if (preferred) doctor.value = String(preferred);
      if (doctor.selectedIndex < 0) doctor.selectedIndex = 0;
    }

    const done = row => Number(row.KUNJUNGAN_STATUS) === 2;
    const pending = row => Number(row.PENDING) === 1;
    const eligible = row => row && Number(row.CALLABLE) === 1 && !done(row) && !pending(row);
    const recalled = () => snapshot?.queues.find(row => String(row.ID) === String(snapshot.latest_call?.ANTRIAN_RUANGAN));
    const editable = () => config.writes && !writing && !loading && snapshot?.schedule &&
      snapshot.roomId === room.value && String(snapshot.schedule.id) === doctor.value;
    const callable = () => editable() && Number(snapshot.setting?.status) === 2 && selectedStatus === 2;

    function controls() {
      room.disabled = writing || !room.length;
      doctor.disabled = writing || loading || !doctor.value;
      byId('reload').disabled = writing || loading;
      byId('openDisplay').disabled = loading || writing || !room.value;
      byId('searchInput').disabled = writing;
      tabs.forEach(button => button.disabled = writing);
      [start, end, byId('saveSetting'), ...statuses].forEach(el => el.disabled = !editable());
      byId('btnRecallActive').disabled = !callable() || !eligible(recalled());
      byId('btnCallNext').disabled = !callable() || !snapshot.queues.some(eligible);
      renderTable();
    }

    function append(parent, tag, text, css = '') {
      const node = document.createElement(tag);
      node.textContent = text;
      node.className = css;
      parent.append(node);
      return node;
    }

    function renderTable() {
      const body = byId('queueBody');
      body.replaceChildren();
      const term = byId('searchInput').value.trim().toLowerCase();
      for (const row of snapshot?.queues || []) {
        if (filter !== 'semua' && done(row) !== (filter === 'selesai')) continue;
        if (![row.NOMOR, row.NORM, row.NAMA].join(' ').toLowerCase().includes(term)) continue;
        const tr = body.insertRow();
        append(tr.insertCell(), 'strong', row.NOMOR);
        tr.insertCell().textContent = row.NORM;
        append(tr.insertCell(), 'strong', row.NAMA);
        const status = tr.insertCell(), count = Number(row.CALL_COUNT || 0);
        if (done(row)) {
          append(status, 'span', 'Selesai Dilayani', 'badge badge-done');
        } else {
          append(status, 'span', pending(row) ? 'Menunggu Panggilan' : 'Belum Dilayani', 'badge badge-wait');
          if (count) append(status, 'span', `Dipanggil ${count}x`, 'badge badge-calls');
        }
        const button = append(tr.insertCell(), 'button', count ? `Panggil Lagi (${count + 1}x)` : 'Panggil', 'btn btn-primary btn-sm');
        button.disabled = !callable() || !eligible(row);
        button.onclick = () => write('call_patient', row);
      }
      if (!body.rows.length) {
        const cell = body.insertRow().insertCell();
        cell.colSpan = 5;
        cell.style.textAlign = 'center';
        cell.textContent = loading ? 'Memuat data antrian...' : 'Tidak ada data pasien pada tab ini.';
      }
    }

    function render(message = '') {
      const {setting, schedule} = snapshot || {};
      start.value = (setting?.jam_mulai || schedule?.jam_mulai || '').slice(0, 5);
      end.value = (setting?.jam_selesai || schedule?.jam_selesai || '').slice(0, 5);
      chooseStatus(setting?.status || 1);
      const banner = byId('settingBanner');
      banner.className = 'banner banner-danger';
      banner.textContent = message || (schedule ? 'Belum setting hari ini. Pilih “2. Sudah Hadir” lalu simpan untuk mengaktifkan panggilan.' : 'Tidak ada jadwal HFIS.');
      if (setting) {
        const ready = Number(setting.status) === 2;
        banner.className = ready ? 'banner banner-ok' : 'banner banner-warn';
        banner.replaceChildren();
        append(banner, 'span', ready
          ? `SUDAH HADIR (SIAP PANGGIL): ${setting.dokter_nama} (${setting.jam_mulai} - ${setting.jam_selesai})`
          : `STATUS DOKTER: ${setting.status_label} (Panggilan ditahan)`);
        if (setting.updated_at) append(banner, 'span', `Disimpan: ${setting.updated_at}`);
      }
      renderSummary();
    }

    function renderSummary() {
      const {latest_call: latest, counts} = snapshot || {};
      byId('cntBelum').textContent = counts?.belum ?? 0;
      byId('cntSelesai').textContent = counts?.selesai ?? 0;
      byId('cntSemua').textContent = counts?.semua ?? 0;
      byId('nowNumber').textContent = latest ? `${latest.NAMA} (${latest.NOMOR})` : '-';
      byId('nowPatient').textContent = latest
        ? `RM: ${latest.NORM ?? '-'} • Panggilan ke-${latest.CALL_COUNT || 1}`
        : 'Belum ada panggilan di poli ini';
      controls();
    }

    async function load(hfis = '') {
      const request = ++revision;
      loading = true;
      snapshot = null;
      if (!hfis) doctor.replaceChildren();
      render('Memuat data...');
      let error = '';
      try {
        if (!room.value) {
          const {data} = await api('init');
          if (request !== revision) return;
          room.replaceChildren();
          data.ruangans.forEach(item => room.add(new Option(item.DESKRIPSI, item.ID)));
          if (!room.value) throw new Error('Tidak ada poli yang tersedia.');
          setDoctors(data.hfis_schedules, '');
          controls();
        }
        const roomId = room.value;
        const query = {ruangan_id: roomId};
        if (hfis) query.hfis_id = hfis;
        const {data} = await api('queue', query);
        if (request !== revision || room.value !== roomId) return;
        setDoctors(data.hfis_schedules, hfis || data.setting?.hfis_id);
        const schedule = data.hfis_schedules.find(item => String(item.id) === doctor.value && String(item.ruangan_id) === roomId);
        if (hfis && hfis !== doctor.value) throw new Error('Jadwal berubah. Muat ulang data poli.');
        const setting = schedule && String(data.setting?.hfis_id) === doctor.value ? data.setting : null;
        snapshot = {...data, roomId, schedule, setting};
      } catch (e) {
        if (request !== revision) return;
        error = e.message;
        notify(error, true);
      } finally {
        if (request === revision) {
          loading = false;
          render(error);
        }
      }
    }

    async function write(action, row = null) {
      if (!editable()) return;
      const {roomId, queues} = snapshot;
      const payload = {ruangan_id: roomId, hfis_id: doctor.value};
      if (action === 'save_setting') {
        if (!start.value || !end.value || start.value >= end.value || !start.checkValidity() || !end.checkValidity()) {
          notify('Isi jam mulai dan selesai dengan benar. Jam selesai harus setelah jam mulai.', true);
          return;
        }
        Object.assign(payload, {
          jam_mulai: start.value, jam_selesai: end.value, status: selectedStatus
        });
      } else {
        if (!callable()) return;
        if (action === 'call_patient') {
          if (!queues.includes(row) || !eligible(row)) return;
          payload.antrian_id = String(row.ID);
        }
      }
      writing = true;
      controls();
      try {
        const result = await api(action, {}, payload);
        notify(result.message || 'Berhasil.');
      } catch (e) {
        notify(e.message, true);
      } finally {
        // Refresh even after a lost response; never retry a call automatically.
        await load(payload.hfis_id);
        writing = false;
        controls();
      }
    }

    room.onchange = () => load();
    doctor.onchange = () => load(doctor.value);
    byId('reload').onclick = () => load(doctor.value);
    byId('searchInput').oninput = renderTable;
    statuses.forEach(button => button.onclick = () => {
      chooseStatus(button.dataset.status);
      controls();
    });
    tabs.forEach(button => button.onclick = () => {
      filter = button.dataset.filter;
      tabs.forEach(tab => tab.classList.toggle('active', tab === button));
      renderTable();
    });
    byId('saveSetting').onclick = () => write('save_setting');
    byId('btnCallNext').onclick = () => write('call_next');
    byId('btnRecallActive').onclick = () => write('call_patient', recalled());
    function workArea(screenInfo) {
      const coordinate = (value, fallback) => Number.isFinite(value) ? value : (fallback || 0);
      return {
        left: coordinate(screenInfo.availLeft, window.screenX),
        top: coordinate(screenInfo.availTop, window.screenY),
        width: screenInfo.availWidth > 0 ? screenInfo.availWidth : window.outerWidth || 1024,
        height: screenInfo.availHeight > 0 ? screenInfo.availHeight : window.outerHeight || 768
      };
    }

    async function displayArea(fallback) {
      if (typeof window.getScreenDetails !== 'function') return fallback;
      let timer;
      try {
        const details = await Promise.race([
          window.getScreenDetails(),
          new Promise(resolve => { timer = setTimeout(() => resolve(null), 5000); })
        ]);
        if (!details) return fallback;
        const current = details.currentScreen;
        const target = current?.isPrimary === false ? current :
          details.screens.find(item => item.isPrimary === false) || current;
        return target ? workArea(target) : fallback;
      } catch {
        return fallback; // Permission denied or unavailable in this embedding context.
      } finally {
        clearTimeout(timer);
      }
    }

    byId('openDisplay').onclick = async () => {
      if (loading || writing) return;
      const selected = snapshot?.schedule && snapshot.roomId === room.value &&
        String(snapshot.schedule.id) === doctor.value;
      const kode = selected ? String(snapshot.schedule.dokter_id ?? '').trim() : '';
      if (!kode) {
        notify('Pilih dokter dengan kode HFIS yang tersedia untuk membuka Display Poli.', true);
        return;
      }
      const url = new URL(config.displayUrl);
      url.searchParams.set('dokter', kode);
      // Open during the click, before waiting for window-management permission.
      const area = workArea(window.screen);
      const popup = window.open('about:blank', '_blank',
        `popup=yes,left=${area.left},top=${area.top},width=${area.width},height=${area.height},resizable=yes`);
      if (!popup) {
        notify('Izinkan popup untuk membuka Display Poli.', true);
        return;
      }
      popup.opener = null;
      popup.document.body.textContent = 'Menyiapkan Display Poli…';
      const {left, top, width, height} = await displayArea(area);
      if (popup.closed) return;
      try {
        popup.moveTo(left, top);
        popup.resizeTo(width, height);
        popup.moveTo(left, top);
      } catch {
        notify('Pindahkan jendela ke TV secara manual dengan Win + Shift + ← atau →.');
      }
      popup.location.replace(url.href);
    };
    // Refresh pending calls without replacing unsaved doctor settings.
    let refreshing = false;
    setInterval(async () => {
      if (document.hidden || refreshing || writing || loading || !snapshot?.queues.some(pending)) return;
      const current = snapshot;
      refreshing = true;
      try {
        const query = {ruangan_id: current.roomId};
        if (doctor.value) query.hfis_id = doctor.value;
        const {data} = await api('queue', query);
        if (snapshot !== current || writing) return;
        const {queues, latest_call, counts} = data;
        Object.assign(current, {queues, latest_call, counts});
        renderSummary();
      } catch (error) {
        if (snapshot === current && !writing) {
          snapshot = null;
          render(error.message);
        }
      } finally {
        refreshing = false;
      }
    }, 5000);
    load();
  </script>
</body>
</html>

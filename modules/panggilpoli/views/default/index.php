<?php

/** @var yii\web\View $this */
/** @var array|null $user */
/** @var array<int, array{ID:string, DESKRIPSI:string}> $ruangans */
/** @var bool $dbAvailable */
/** @var string|null $dbError */

use app\assets\PanggilPoliAsset;
use yii\helpers\Html;
use yii\helpers\Url;

PanggilPoliAsset::register($this);
$this->title = 'Panggil Pasien Poli';

$baseUrl = Url::to(['/panggil-poli']);
$baseUrlJson = json_encode($baseUrl, JSON_THROW_ON_ERROR);

$js = <<<JS
(function () {
  'use strict';

  var BASE_URL = {$baseUrlJson};
  var state = {
    ruangans: [], hfis_schedules: [], settings: {},
    queues: [], latest_call: null,
    filterTab: 'belum', selectedStatus: 1, currentSetting: null,
    ruanganId: '', hfisId: 0
  };

  function escapeHtml(str) {
    return String(str == null ? '' : str).replace(/[&<>"']/g, function (m) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
    });
  }

  var toastTimer = null;
  function showToast(msg, isError) {
    var el = document.getElementById('ppToast');
    el.textContent = msg;
    el.className = 'toast show ' + (isError ? 'bg-danger text-white' : 'bg-success text-white');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { el.className = 'toast'; }, 4200);
  }

  function api(action, method, body, query) {
    var url = new URL(BASE_URL + '/' + action, window.location.origin);
    if (query) Object.keys(query).forEach(function (k) {
      if (query[k] !== undefined && query[k] !== null && query[k] !== '') url.searchParams.set(k, query[k]);
    });
    var csrf = document.querySelector('meta[name="csrf-token"]');
    var opts = { method: method || 'GET', headers: { 'Accept': 'application/json' } };
    if (csrf) opts.headers['X-CSRF-Token'] = csrf.content;
    if (body) {
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(body);
    }
    return fetch(url, opts).then(function (res) {
      return res.json().then(function (data) {
        return { ok: res.ok && data.success !== false, data: data };
      });
    });
  }

  function setActiveStatus(status) {
    state.selectedStatus = parseInt(status, 10) || 1;
    document.querySelectorAll('#statusGrid [data-status]').forEach(function (btn) {
      var active = parseInt(btn.dataset.status, 10) === state.selectedStatus;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }

  function populateDoctors(rid, saved) {
    var docs = state.hfis_schedules.filter(function (s) { return String(s.ruangan_id) === String(rid); });
    var sel = document.getElementById('dokterSelect');
    if (!docs.length) {
      sel.innerHTML = '<option value="">-- Tidak ada jadwal HFIS --</option>';
      state.hfisId = 0;
      return;
    }
    sel.innerHTML = docs.map(function (d) {
      return '<option value="' + escapeHtml(d.dokter_id) + '" data-hfis-id="' + d.id + '" data-mulai="' + escapeHtml(d.jam_mulai) + '" data-selesai="' + escapeHtml(d.jam_selesai) + '">' +
        escapeHtml(d.dokter_nama) + ' (' + escapeHtml(d.jam_mulai) + ' - ' + escapeHtml(d.jam_selesai) + ')</option>';
    }).join('');
    if (saved && saved.hfis_id) {
      var match = Array.from(sel.options).find(function (o) { return String(o.dataset.hfisId) === String(saved.hfis_id); });
      if (match) sel.selectedIndex = match.index;
    }
    var opt = sel.options[sel.selectedIndex];
    state.hfisId = opt ? parseInt(opt.dataset.hfisId || '0', 10) : 0;
  }

  function updateSettingBanner(setting) {
    state.currentSetting = setting;
    var banner = document.getElementById('settingBanner');
    if (!setting) {
      banner.className = 'alert alert-danger alert-important mb-0';
      banner.innerHTML = '<div>Belum setting hari ini: pilih status <strong>2. Sudah Hadir</strong> agar tombol Panggil aktif.</div>';
    } else if (parseInt(setting.status, 10) === 2) {
      banner.className = 'alert alert-success alert-important mb-0';
      banner.innerHTML = '<div>Sudah hadir (siap panggil): <strong>' + escapeHtml(setting.dokter_nama) + '</strong> (' + escapeHtml(setting.jam_mulai) + ' - ' + escapeHtml(setting.jam_selesai) + ')</div>';
    } else {
      banner.className = 'alert alert-warning alert-important mb-0';
      banner.innerHTML = '<div>Status dokter: <strong>' + escapeHtml(setting.status_label) + '</strong> — panggilan ditahan sampai status <em>2. Sudah Hadir</em>.</div>';
    }
  }

  function renderNowCalling() {
    var numEl = document.getElementById('nowNumber');
    var patEl = document.getElementById('nowPatient');
    var btnRecall = document.getElementById('btnRecallActive');
    if (!state.latest_call) {
      numEl.textContent = '-';
      patEl.textContent = 'Belum ada panggilan di poli ini';
      btnRecall.disabled = true;
      return;
    }
    numEl.textContent = state.latest_call.NOMOR;
    patEl.textContent = 'Nama: ' + (state.latest_call.NAMA || '-') + ' • RM: ' + (state.latest_call.NORM || '-') + ' • ' + (state.latest_call.DOKTER_NAMA || '-') + ' • Panggilan ke-' + (state.latest_call.CALL_COUNT || 1);
    btnRecall.disabled = false;
  }

  function renderTable() {
    var tbody = document.getElementById('queueBody');
    var search = (document.getElementById('searchInput').value || '').toLowerCase();
    var rows = state.queues.filter(function (q) {
      return !search || (String(q.NOMOR) + ' ' + String(q.NORM) + ' ' + String(q.NAMA)).toLowerCase().includes(search);
    });
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="5" class="text-center text-secondary">Tidak ada data pasien pada tab ini.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map(function (q) {
      var isDone = parseInt(q.KUNJUNGAN_STATUS, 10) === 2;
      var callCount = parseInt(q.CALL_COUNT || 0, 10);
      var statusBadge = isDone
        ? '<span class="badge bg-success-lt">Selesai Dilayani</span>'
        : '<span class="badge bg-warning-lt">Belum Dilayani</span>' + (callCount > 0 ? ' <span class="badge bg-teal-lt">Dipanggil ' + callCount + 'x</span>' : '');
      var btn = isDone
        ? '<button class="btn btn-secondary btn-sm" disabled>Selesai</button>'
        : '<button class="btn btn-primary btn-sm" data-call="' + q.ID + '">' + (callCount > 0 ? 'Panggil Lagi (' + (callCount + 1) + 'x)' : 'Panggil') + '</button>';
      return '<tr><td class="fw-bold">' + escapeHtml(q.NOMOR) + '</td><td>' + escapeHtml(q.NORM) + '</td><td class="fw-semibold">' + escapeHtml(q.NAMA) + '</td><td>' + statusBadge + '</td><td>' + btn + '</td></tr>';
    }).join('');
  }

  async function loadQueue(syncStatus) {
    if (!state.ruanganId) return;
    var res = await api('queue', 'GET', null, {
      ruangan_id: state.ruanganId, hfis_id: state.hfisId, filter: state.filterTab
    });
    if (!res.ok) { showToast(res.data.message || 'Gagal memuat antrian', true); return; }
    var d = res.data.data || {};
    state.queues = d.queues || [];
    state.latest_call = d.latest_call || null;
    if (d.setting) {
      state.settings[state.ruanganId] = d.setting;
      if (syncStatus) {
        setActiveStatus(d.setting.status);
        document.getElementById('jamMulai').value = d.setting.jam_mulai;
        document.getElementById('jamSelesai').value = d.setting.jam_selesai;
      }
    }
    if (d.counts) {
      document.getElementById('cntBelum').textContent = d.counts.belum;
      document.getElementById('cntSelesai').textContent = d.counts.selesai;
      document.getElementById('cntSemua').textContent = d.counts.semua;
    }
    updateSettingBanner(d.setting);
    renderNowCalling();
    renderTable();
  }

  async function saveSetting() {
    var sel = document.getElementById('dokterSelect');
    var opt = sel.options[sel.selectedIndex];
    var res = await api('save-setting', 'POST', {
      hfis_id: state.hfisId,
      ruangan_id: state.ruanganId,
      dokter_id: opt ? opt.value : '',
      dokter_nama: opt ? opt.textContent : '',
      jam_mulai: document.getElementById('jamMulai').value,
      jam_selesai: document.getElementById('jamSelesai').value,
      status: state.selectedStatus
    });
    if (!res.ok) { showToast(res.data.message || 'Gagal menyimpan setting', true); return; }
    state.settings[state.ruanganId] = res.data.data;
    showToast(res.data.message || 'Setting disimpan');
    await loadQueue(true);
  }

  async function callPatient(antrianId) {
    var res = await api('call-patient', 'POST', {
      antrian_id: parseInt(antrianId, 10),
      ruangan_id: state.ruanganId,
      hfis_id: state.hfisId
    });
    if (!res.ok) { showToast(res.data.message || 'Gagal memanggil', true); return; }
    showToast(res.data.message || 'Pasien dipanggil');
    await loadQueue(false);
  }

  async function callNext() {
    var res = await api('call-next', 'POST', { ruangan_id: state.ruanganId, hfis_id: state.hfisId });
    if (!res.ok) { showToast(res.data.message || 'Gagal memanggil berikutnya', true); return; }
    showToast(res.data.message || 'Memanggil berikutnya');
    await loadQueue(false);
  }

  function recallActive() {
    if (state.latest_call) callPatient(state.latest_call.ANTRIAN_RUANGAN);
  }

  function onRuanganChange() {
    var sel = document.getElementById('ruanganSelect');
    state.ruanganId = sel.value;
    var saved = state.settings[state.ruanganId] || null;
    populateDoctors(state.ruanganId, saved);
    var docSel = document.getElementById('dokterSelect');
    var opt = docSel.options[docSel.selectedIndex];
    if (saved) {
      document.getElementById('jamMulai').value = saved.jam_mulai;
      document.getElementById('jamSelesai').value = saved.jam_selesai;
      setActiveStatus(saved.status);
    } else {
      if (opt && opt.dataset.mulai) document.getElementById('jamMulai').value = opt.dataset.mulai;
      if (opt && opt.dataset.selesai) document.getElementById('jamSelesai').value = opt.dataset.selesai;
      setActiveStatus(1);
    }
    loadQueue(true);
  }

  document.addEventListener('click', function (e) {
    var callBtn = e.target.closest('[data-call]');
    if (callBtn) { callPatient(callBtn.dataset.call); return; }
    var tab = e.target.closest('[data-filter]');
    if (tab) {
      document.querySelectorAll('[data-filter]').forEach(function (t) { t.classList.remove('active'); });
      tab.classList.add('active');
      state.filterTab = tab.dataset.filter;
      loadQueue(false);
      return;
    }
    var statusBtn = e.target.closest('#statusGrid [data-status]');
    if (statusBtn) { setActiveStatus(statusBtn.dataset.status); return; }
    var actionBtn = e.target.closest('[data-pp-action]');
    if (!actionBtn) return;
    e.preventDefault();
    var action = actionBtn.dataset.ppAction;
    if (action === 'save') saveSetting();
    else if (action === 'call-next') callNext();
    else if (action === 'recall') recallActive();
    else if (action === 'reload') loadQueue(false);
  });

  document.getElementById('ruanganSelect').addEventListener('change', onRuanganChange);
  document.getElementById('dokterSelect').addEventListener('change', function (e) {
    var opt = e.target.options[e.target.selectedIndex];
    state.hfisId = opt ? parseInt(opt.dataset.hfisId || '0', 10) : 0;
    if (opt && opt.dataset.mulai) document.getElementById('jamMulai').value = opt.dataset.mulai;
    if (opt && opt.dataset.selesai) document.getElementById('jamSelesai').value = opt.dataset.selesai;
    loadQueue(false);
  });
  document.getElementById('searchInput').addEventListener('input', renderTable);

  (async function initApp() {
    var res = await api('init', 'GET');
    if (!res.ok) { showToast(res.data.message || 'Gagal memuat data awal', true); return; }
    var d = res.data.data || {};
    state.ruangans = d.ruangans || [];
    state.hfis_schedules = d.hfis_schedules || [];
    state.settings = d.settings || {};
    var sel = document.getElementById('ruanganSelect');
    if (!state.ruangans.length) {
      sel.innerHTML = '<option value="">-- Tidak ada poli yang diizinkan --</option>';
      updateSettingBanner(null);
      return;
    }
    sel.innerHTML = state.ruangans.map(function (r) {
      return '<option value="' + escapeHtml(r.ID) + '">' + escapeHtml(r.DESKRIPSI) + '</option>';
    }).join('');
    onRuanganChange();
  })();
})();
JS;
$this->registerJs($js, \yii\web\View::POS_END);
?>
<div class="page">
    <div class="page-header d-print-none">
        <div class="container-xl">
            <div class="row g-2 align-items-center">
                <div class="col">
                    <div class="page-pretitle">Panggil Pasien</div>
                    <h1 class="page-title"><?= Html::encode($this->title) ?></h1>
                    <div class="text-secondary mt-1">
                        Login SIMGoS: <strong><?= Html::encode((string) ($user['NAME'] ?? '-')) ?></strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="page-body">
        <div class="container-xl">
            <div class="row row-deck row-cards">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Setting Dokter Poli</h3>
                        </div>
                        <?php if ($dbError !== null): ?>
                        <div class="card-body">
                            <div class="alert alert-danger alert-important mb-0">
                                <?= Html::encode($dbError) ?>
                            </div>
                        </div>
                        <?php endif ?>
                        <div class="card-body">
                            <div class="row g-3 mb-3">
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label" for="ruanganSelect">Pilih Poli</label>
                                    <select class="form-select" id="ruanganSelect"></select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label" for="dokterSelect">Pilih Dokter</label>
                                    <select class="form-select" id="dokterSelect"></select>
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label" for="jamMulai">Jam Mulai</label>
                                    <input type="time" class="form-control" id="jamMulai" />
                                </div>
                                <div class="col-lg-3 col-md-6">
                                    <label class="form-label" for="jamSelesai">Jam Selesai</label>
                                    <input type="time" class="form-control" id="jamSelesai" />
                                </div>
                            </div>
                            <label class="form-label d-block mb-2">Status Dokter</label>
                            <div class="row g-2 mb-3" id="statusGrid">
                                <div class="col-lg col-md-4 col-6">
                                    <button type="button" class="btn w-100 border" data-status="1">1. Belum Hadir</button>
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <button type="button" class="btn w-100 border" data-status="2">2. Sudah Hadir</button>
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <button type="button" class="btn w-100 border" data-status="3">3. Sedang Ada Operasi</button>
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <button type="button" class="btn w-100 border" data-status="4">4. Poli Selesai</button>
                                </div>
                                <div class="col-lg col-md-4 col-6">
                                    <button type="button" class="btn w-100 border" data-status="5">5. Dokter Cuti</button>
                                </div>
                            </div>
                            <div id="settingBanner" class="alert alert-secondary alert-important mb-3">
                                Memuat status setting poli...
                            </div>
                            <button type="button" class="btn btn-success" data-pp-action="save">Simpan Setting</button>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="card bg-primary-lt border-0">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <div>
                                    <div class="text-uppercase small fw-bold text-secondary">Panggilan Terakhir</div>
                                    <div id="nowNumber" class="display-5 fw-bold text-primary" style="font-variant-numeric: tabular-nums;">-</div>
                                    <div id="nowPatient" class="text-secondary">Belum ada panggilan di poli ini</div>
                                </div>
                                <div class="d-flex gap-2 flex-wrap">
                                    <button type="button" id="btnRecallActive" class="btn btn-light" data-pp-action="recall" disabled>Panggil Ulang</button>
                                    <button type="button" class="btn btn-primary" data-pp-action="call-next">Panggil Berikutnya &raquo;</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Daftar Antrian Poli</h3>
                            <div class="card-actions">
                                <div class="btn-group" role="group" aria-label="Filter antrian">
                                    <button type="button" class="btn btn-outline-secondary active" data-filter="belum">Belum (<span id="cntBelum">0</span>)</button>
                                    <button type="button" class="btn btn-outline-secondary" data-filter="selesai">Selesai (<span id="cntSelesai">0</span>)</button>
                                    <button type="button" class="btn btn-outline-secondary" data-filter="semua">Semua (<span id="cntSemua">0</span>)</button>
                                </div>
                            </div>
                        </div>
                        <div class="card-body py-2">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <input type="search" id="searchInput" class="form-control w-auto" placeholder="Cari No. Antrian / RM / Nama..." />
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-pp-action="reload">Muat Ulang</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-vcenter card-table">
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
                                        <tr><td colspan="5" class="text-center text-secondary">Memuat data antrian...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="toast position-fixed bottom-0 end-0 m-3" id="ppToast" role="alert" aria-live="polite"></div>

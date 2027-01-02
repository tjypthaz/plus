<?php
use yii\helpers\Json;
/** @var array $config */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Display Antrian Poli - RSUD R.A.A. Tjokronegoro</title>
  <style>
    * { box-sizing: border-box; font-family: "Segoe UI", system-ui, -apple-system, sans-serif; }
    body {
      margin: 0;
      background: #e8edf1;
      color: #1e293b;
      height: 100vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }
    header {
      background: #ffffff;
      color: #0f172a;
      padding: 10px 22px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 4px solid #0b6e61;
      flex-wrap: wrap;
      gap: 12px;
      flex-shrink: 0;
    }
    .brand {
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .brand-logo {
      height: 44px;
      width: auto;
      object-fit: contain;
      flex-shrink: 0;
    }
    .brand h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: 0.4px; color: #0f172a; line-height: 1.15; }
    .brand p { margin: 2px 0 0; font-size: 13px; font-weight: 600; color: #0b6e61; }
    .clock-box { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .clock {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .clock-date { font-size: 13px; font-weight: 600; color: #475569; }
    .clock-time {
      background: #0b6e61;
      color: #ffffff;
      padding: 6px 14px;
      border-radius: 4px;
      font-size: 22px;
      font-weight: 800;
      line-height: 1;
      font-variant-numeric: tabular-nums;
    }
    .btn {
      border: none;
      border-radius: 4px;
      padding: 8px 14px;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
    }
    .btn-sound { background: #15803d; color: #ffffff; }
    .btn-sound.muted { background: #dc2626; color: #ffffff; }
    .btn-test { background: #e2e8f0; color: #0f172a; border: 1px solid #cbd5e1; }

    main {
      flex: 1;
      padding: 14px 18px;
      display: grid;
      grid-template-columns: 0.9fr 1.35fr;
      gap: 14px;
      min-height: 0;
    }
    @media (max-width: 960px) {
      body { height: auto; overflow: auto; }
      main { grid-template-columns: 1fr; }
    }

    .left-col { display: flex; flex-direction: column; gap: 14px; min-height: 0; }
    .doctor-hero-card {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
    }
    .doc-panel-head {
      background: #0b6e61;
      color: #ffffff;
      padding: 10px 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
    }
    .doc-card-poli { margin: 0; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 1.2; }
    .doc-card-eyebrow {
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.8px;
      text-transform: uppercase;
      color: #ccebe6;
      white-space: nowrap;
    }
    .doc-panel-body {
      padding: 14px 16px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .doc-meta-row {
      display: flex;
      flex-direction: column;
      gap: 2px;
      padding-bottom: 8px;
      border-bottom: 1px solid #e2e8f0;
    }
    .doc-meta-label {
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      color: #64748b;
    }
    .doc-card-name { font-size: 22px; font-weight: 800; color: #0f172a; line-height: 1.25; }
    .doc-card-jam { font-size: 18px; font-weight: 600; color: #1e293b; font-variant-numeric: tabular-nums; }
    .status-banner-lg {
      width: 100%;
      padding: 11px 14px;
      border-radius: 4px;
      font-size: 18px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      display: flex;
      align-items: center;
      gap: 10px;
      border-left: 6px solid transparent;
    }
    .st-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      flex-shrink: 0;
    }
    .doc-card-ket {
      padding: 9px 12px;
      border-radius: 4px;
      background: #fffbeb;
      border: 1px solid #fde68a;
      border-left: 4px solid #d97706;
      color: #92400e;
      font-size: 15px;
      font-weight: 600;
      line-height: 1.35;
    }

    .hero-panel {
      flex: 1;
      background: #ffffff;
      border: 2px solid #0b6e61;
      border-radius: 4px;
      overflow: hidden;
      display: flex;
      flex-direction: column;
      min-height: 0;
    }
    .hero-bar {
      background: #0f4c45;
      color: #ffffff;
      padding: 9px 16px;
      font-size: 13px;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.8px;
      text-align: center;
      flex-shrink: 0;
    }
    .hero-body {
      flex: 1;
      padding: 16px 20px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      text-align: center;
      transition: background-color 0.2s ease;
    }
    .hero-panel.pulse .hero-body {
      background: #dcfce7;
      box-shadow: inset 0 0 0 3px #15803d;
    }
    .hero-number {
      font-size: 64px;
      font-weight: 900;
      color: #0b6e61;
      line-height: 1;
      padding: 6px 24px 12px;
      border-bottom: 2px solid #e2e8f0;
      margin-bottom: 12px;
      min-width: 160px;
      font-variant-numeric: tabular-nums;
    }
    .hero-pasien {
      font-size: 28px;
      font-weight: 800;
      color: #0f172a;
      margin-bottom: 6px;
      line-height: 1.2;
    }
    .hero-poli { font-size: 17px; font-weight: 700; color: #0b6e61; margin-bottom: 2px; }
    .hero-dokter { font-size: 14px; color: #475569; font-weight: 600; }
    .speech-status {
      margin-top: 12px;
      font-size: 12px;
      padding: 4px 12px;
      border-radius: 4px;
      background: #f1f5f9;
      color: #475569;
      border: 1px solid #cbd5e1;
    }

    .right-col { display: flex; flex-direction: column; gap: 14px; min-height: 0; }
    .poli-card {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      padding: 14px 16px;
      flex-shrink: 0;
    }
    .poli-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .poli-name { margin: 0; font-size: 20px; font-weight: 800; color: #0f172a; }
    .poli-doc { font-size: 17px; color: #1e293b; margin-top: 4px; font-weight: 700; }
    .poli-jam { font-size: 14px; color: #475569; margin-top: 3px; font-weight: 600; }

    .badge { padding: 6px 12px; border-radius: 3px; font-size: 13px; font-weight: 800; text-transform: uppercase; white-space: nowrap; border-left: 4px solid transparent; }
    .st-1 { background: #f1f5f9; border-left-color: #64748b; color: #334155; } /* 1: Belum Hadir */
    .st-1 .st-dot { background: #64748b; }
    .st-2 { background: #ecfdf5; border-left-color: #15803d; color: #14532d; } /* 2: Sudah Hadir */
    .st-2 .st-dot { background: #15803d; }
    .st-3 { background: #f5f3ff; border-left-color: #6d28d9; color: #4c1d95; } /* 3: Sedang Ada Operasi */
    .st-3 .st-dot { background: #6d28d9; }
    .st-4 { background: #fef2f2; border-left-color: #b91c1c; color: #7f1d1d; } /* 4: Poli Selesai */
    .st-4 .st-dot { background: #b91c1c; }
    .st-5 { background: #fff7ed; border-left-color: #c2410c; color: #7c2d12; } /* 5: Dokter Cuti */
    .st-5 .st-dot { background: #c2410c; }
    .st-0 { background: #f8fafc; border-left-color: #94a3b8; color: #475569; } /* Belum Setting */
    .st-0 .st-dot { background: #94a3b8; }

    .poli-ket {
      margin-top: 8px;
      padding: 8px 12px;
      border-radius: 4px;
      background: #fffbeb;
      border: 1px solid #fde68a;
      border-left: 4px solid #d97706;
      color: #92400e;
      font-size: 14px;
      font-weight: 600;
    }

    .farmasi-grid {
      flex: 1;
      display: grid;
      grid-template-columns: 1.15fr 0.85fr;
      gap: 14px;
      min-height: 0;
    }
    @media (max-width: 960px) {
      .farmasi-grid { grid-template-columns: 1fr; }
    }
    .list-panel {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 4px;
      display: flex;
      flex-direction: column;
      min-height: 0;
      overflow: hidden;
    }
    .panel-head {
      padding: 10px 14px;
      border-bottom: none;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-shrink: 0;
    }
    .panel-head.wait-head { background: #0b6e61; color: #ffffff; }
    .panel-head.done-head { background: #334155; color: #ffffff; }
    .panel-head h3 { margin: 0; font-size: 14px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; }
    .count-pill {
      padding: 2px 9px;
      border-radius: 3px;
      font-size: 13px;
      font-weight: 800;
      background: rgba(255, 255, 255, 0.2);
      color: #ffffff;
      font-variant-numeric: tabular-nums;
    }
    .table-col-head {
      display: grid;
      grid-template-columns: 74px 1fr;
      padding: 8px 14px;
      background: #f1f5f9;
      border-bottom: 1px solid #cbd5e1;
      font-size: 12px;
      font-weight: 800;
      color: #475569;
      text-transform: uppercase;
      letter-spacing: 0.4px;
      flex-shrink: 0;
    }
    .scroll-box {
      flex: 1;
      overflow-y: auto;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 0;
      scrollbar-width: thin;
      scrollbar-color: #cbd5e1 #f1f5f9;
    }
    .queue-row {
      display: grid;
      grid-template-columns: 74px 1fr;
      align-items: center;
      padding: 11px 14px;
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      border-radius: 0;
      flex-shrink: 0;
    }
    .queue-row:nth-child(even) { background: #f8fafc; }
    #waitingScrollBox .queue-row:first-child {
      background: #f0fdf9;
      border-left: 4px solid #0b6e61;
      padding-left: 10px;
    }
    .q-num { font-size: 18px; font-weight: 800; color: #0b6e61; font-variant-numeric: tabular-nums; }
    .queue-row.done .q-num { color: #475569; }
    .q-name {
      font-size: 16px;
      font-weight: 700;
      color: #0f172a;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .queue-row.done .q-name { color: #475569; font-weight: 600; }

    .multi-list {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 12px;
      min-height: 0;
      overflow: hidden;
    }
    .poli-card.multi-card {
      flex: 1 1 0;
      min-height: 0;
      display: flex;
      flex-direction: column;
      padding: 12px 16px;
    }
    .mini-scroll {
      flex: 1;
      min-height: 60px;
      overflow-y: auto;
      margin-top: 8px;
      border: 1px solid #e2e8f0;
      display: flex;
      flex-direction: column;
      gap: 0;
      scrollbar-width: thin;
      scrollbar-color: #cbd5e1 #f1f5f9;
    }

    footer.ticker-bar {
      background: #0f4c45;
      color: #ffffff;
      height: 36px;
      display: flex;
      align-items: center;
      overflow: hidden;
      flex-shrink: 0;
      font-size: 14px;
      font-weight: 600;
      border-top: 2px solid #0b6e61;
    }
    .ticker-track {
      display: inline-block;
      white-space: nowrap;
      padding-left: 100%;
      animation: ticker-scroll 32s linear infinite;
    }
    @keyframes ticker-scroll {
      0% { transform: translateX(0); }
      100% { transform: translateX(-100%); }
    }

    .audio-overlay {
      position: fixed;
      inset: 0;
      background: rgba(15, 23, 42, 0.65);
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 9999;
      padding: 20px;
    }
    .overlay-box {
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-top: 5px solid #0b6e61;
      border-radius: 6px;
      padding: 28px 32px;
      max-width: 480px;
      text-align: center;
      color: #0f172a;
      box-shadow: 0 12px 32px rgba(15, 23, 42, 0.2);
    }
    .overlay-box h2 { margin: 0 0 10px; font-size: 21px; color: #0f172a; }
    .overlay-box p { margin: 0 0 20px; font-size: 14px; color: #475569; line-height: 1.5; }
    .overlay-box .btn-sound { background: #0b6e61; color: #ffffff; }
    [hidden] { display:none !important; }
    #notice { color:#9f1239; font-weight:600; font-size:14px; }
    #speechStatus { color:#475569; }
    .overlay-box button { margin:5px; }
    .doc-card-name, .hero-pasien, .doc-card-ket { overflow-wrap:anywhere; }
  </style>
</head>
<body>
  <div id="audioOverlay" class="audio-overlay" hidden>
    <div class="overlay-box">
      <h2>Aktifkan suara panggilan?</h2>
      <p>Gunakan satu layar bersuara untuk tiap poli. Pastikan suara Bahasa Indonesia tersedia di perangkat ini.</p>
      <button id="enable" class="btn btn-sound">Aktifkan Suara</button>
      <button id="silent" class="btn btn-test">Tanpa Suara</button>
    </div>
  </div>
  <header>
    <div class="brand">
      <div>
        <h1>RSUD R.A.A. TJOKRONEGORO</h1>
        <p>Informasi Antrian Poliklinik Rawat Jalan</p>
      </div>
    </div>
    <div class="clock-box">
      <span role="status" id="notice"></span>
      <button id="sound" class="btn btn-sound muted" hidden>Aktifkan Suara</button>
      <button id="fullscreen" class="btn btn-test">Layar Penuh</button>
      <div class="clock">
        <div id="clockDate" class="clock-date">-</div>
        <div id="clockTime" class="clock-time">--:--:--</div>
      </div>
    </div>
  </header>

  <main>
    <div id="leftCol" class="left-col">
      <section id="doctorInfoSlot" class="doctor-hero-card" style="display:none;"></section>
      <section id="heroPanel" class="hero-panel">
        <div class="hero-bar">Panggilan Antrian</div>
        <div class="hero-body">
          <div id="heroNumber" class="hero-number">---</div>
          <div id="heroPasien" class="hero-pasien">Menunggu Panggilan</div>
          <div id="heroPoli" class="hero-poli">-</div>
          <div id="heroDokter" class="hero-dokter">Silakan perhatikan layar atau panggilan suara</div>
          <div id="speechStatus" class="speech-status" role="status"></div>
        </div>
      </section>
    </div>

    <div id="rightCol" class="right-col"></div>
  </main>

  <footer class="ticker-bar">
    <div class="ticker-track">Harap menunggu di ruang tunggu sesuai nomor antrian Anda &nbsp;&bull;&nbsp; RSUD R.A.A. Tjokronegoro — Melayani Dengan Sepenuh Hati</div>
  </footer>

  <script>
    'use strict';
    const cfg = <?= Json::htmlEncode($config) ?>;
    const el = id => document.getElementById(id);
    const text = (id, value) => { el(id).textContent = value; };
    const synth = window.speechSynthesis;
    const canSpeak = cfg.writes === true && !!synth && !!window.SpeechSynthesisUtterance;
    let enabled = false, stopped = false, busy = false, audio, cancelSpeech;
    let lastStructureKey = '', clockOffset = 7 * 3600000;
    function statusInfo(setting) {
      if (!setting) return { cls: 'st-0', label: 'Belum Setting' };
      const st = parseInt(setting.status, 10);
      if (st === 1) return { cls: 'st-1', label: 'Belum Hadir' };
      if (st === 2) return { cls: 'st-2', label: 'Sudah Hadir' };
      if (st === 3) return { cls: 'st-3', label: 'Sedang Ada Operasi' };
      if (st === 4) return { cls: 'st-4', label: 'Poli Selesai' };
      if (st === 5) return { cls: 'st-5', label: 'Dokter Cuti' };
      return { cls: 'st-0', label: 'Belum Setting' };
    }

    function hero(call) {
      text('heroNumber', call?.NOMOR ?? '---');
      text('heroPasien', call ? call.NAMA || '-' : 'Menunggu Panggilan');
      text('heroPoli', call?.RUANGAN_NAMA || '-');
      text('heroDokter', call?.DOKTER_NAMA || 'Silakan perhatikan layar atau panggilan suara');
    }

    function renderCards(cards) {
      const key = JSON.stringify(cards);
      if (lastStructureKey === key) return;
      const card = cards[0];
      const doctor = el('doctorInfoSlot');
      doctor.style.display = card ? 'flex' : 'none';
      if (!card) {
        text('rightCol', 'Jadwal poli belum tersedia.');
        lastStructureKey = key;
        return;
      }
      const s = card.setting;
      const status = statusInfo(s);
      doctor.innerHTML = `
        <div class="doc-panel-head">
          <h2 class="doc-card-poli" id="room"></h2><span class="doc-card-eyebrow">Jadwal Poli</span>
        </div>
        <div class="doc-panel-body">
          <div class="doc-meta-row"><span class="doc-meta-label">Dokter Penanggung Jawab</span><div class="doc-card-name" id="doctor"></div></div>
          <div class="doc-meta-row" style="border-bottom:none;padding-bottom:0"><span class="doc-meta-label">Jam Praktek</span><div class="doc-card-jam" id="hours"></div></div>
          <div id="status" class="status-banner-lg"><span class="st-dot"></span><span id="label"></span></div>
          <div class="doc-card-ket" id="notes" hidden></div>
        </div>`;
      text('room', card.ruangan_nama);
      text('doctor', s?.dokter_nama || 'Dokter belum diatur hari ini');
      text('hours', s ? `${s.jam_mulai} - ${s.jam_selesai}` : 'Jadwal belum diatur hari ini');
      el('status').classList.add(status.cls);
      text('label', s?.status_label || status.label);
      if (s?.keterangan) {
        el('notes').hidden = false;
        text('notes', 'Info: ' + s.keterangan);
      }
      const grid = document.createElement('div');
      grid.className = 'farmasi-grid';
      for (const done of [false, true]) {
        const rows = (done ? card.selesai_dilayani : card.belum_dilayani) || [];
        const panel = document.createElement('section');
        panel.className = 'list-panel';
        panel.innerHTML = `<div class="panel-head"><h3></h3><span class="count-pill"></span></div>
          <div class="table-col-head"><span>No.</span><span>Nama Pasien</span></div>
          <div class="scroll-box auto-scroll-target"></div>`;
        panel.firstElementChild.classList.add(done ? 'done-head' : 'wait-head');
        panel.querySelector('h3').textContent = done ? 'Selesai Dilayani' : 'Belum Dilayani';
        panel.querySelector('.count-pill').textContent = (done ? card.selesai_count : card.belum_count) ?? rows.length;
        const list = panel.lastElementChild;
        list.id = done ? 'doneScrollBox' : 'waitingScrollBox';
        for (const item of rows) {
          const row = document.createElement('div');
          row.className = done ? 'queue-row done' : 'queue-row';
          row.innerHTML = '<span class="q-num"></span><span class="q-name"></span>';
          row.firstElementChild.textContent = item.NOMOR;
          row.lastElementChild.textContent = item.NAMA || '-';
          list.appendChild(row);
        }
        if (!rows.length) list.textContent = done ? 'Belum ada pasien selesai dilayani.' : 'Tidak ada antrian.';
        list.dataset.position = el(list.id)?.scrollTop || 0;
        grid.appendChild(panel);
      }
      el('rightCol').replaceChildren(grid);
      grid.querySelectorAll('.scroll-box').forEach(list => { list.scrollTop = Number(list.dataset.position); });
      lastStructureKey = key;
    }
    setInterval(() => {
      document.querySelectorAll('.auto-scroll-target').forEach(el => {
        const st = el._scrollState || (el._scrollState = { phase: 'top_pause', ticks: 35, hovered: false });
        if (st.hovered) return;
        if (el.scrollHeight <= el.clientHeight + 4) return;

        if (st.phase === 'top_pause') {
          if (st.ticks > 0) {
            st.ticks--;
          } else {
            st.phase = 'scrolling';
          }
          return;
        }

        if (st.phase === 'bottom_pause') {
          if (st.ticks > 0) {
            st.ticks--;
          } else {
            el.scrollTop = 0;
            st.phase = 'top_pause';
            st.ticks = 35;
          }
          return;
        }

        const atBottom = el.scrollTop + el.clientHeight >= el.scrollHeight - 2;
        if (atBottom) {
          st.phase = 'bottom_pause';
          st.ticks = 45;
        } else {
          el.scrollTop += 1;
        }
      });
    }, 45);
    function playChime() {
      try {
        const ctx = audio;
        const now = ctx.currentTime;
        [523.25, 659.25].forEach((freq, idx) => {
          const osc = ctx.createOscillator();
          const gain = ctx.createGain();
          osc.type = 'sine';
          osc.frequency.setValueAtTime(freq, now + idx * 0.16);
          gain.gain.setValueAtTime(0.18, now + idx * 0.16);
          gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.16 + 0.35);
          osc.connect(gain);
          gain.connect(ctx.destination);
          osc.start(now + idx * 0.16);
          osc.stop(now + idx * 0.16 + 0.36);
        });
      } catch (e) {}
    }

    function setAudio(on) {
      enabled = canSpeak && on && !stopped;
      el('audioOverlay').hidden = true;
      el('sound').classList.toggle('muted', !enabled);
      text('sound', enabled ? 'Matikan Suara' : 'Aktifkan Suara');
      text('speechStatus', enabled ? 'Suara aktif' : 'Suara nonaktif');
      if (!enabled) {
        cancelSpeech?.();
        return;
      }
      synth.resume();
      try {
        if (!audio) audio = new (window.AudioContext || window.webkitAudioContext)();
        audio.resume().catch(() => {});
      } catch (_) { /* Suara panggilan tetap tersedia tanpa bel. */ }
    }
    el('sound').hidden = el('audioOverlay').hidden = !canSpeak;
    el('enable').onclick = () => setAudio(true);
    el('silent').onclick = () => setAudio(false);
    el('sound').onclick = () => setAudio(!enabled);
    if (!canSpeak) text('speechStatus', cfg.writes ? 'Suara tidak didukung perangkat ini.' : 'Mode hanya baca');
    el('fullscreen').hidden = !document.fullscreenEnabled;
    el('fullscreen').onclick = async () => {
      try {
        if (document.fullscreenElement) await document.exitFullscreen();
        else await document.documentElement.requestFullscreen();
      } catch (_) { text('notice', 'Layar penuh tidak tersedia.'); }
    };
    document.onfullscreenchange = () => text('fullscreen', document.fullscreenElement ? 'Keluar Layar Penuh' : 'Layar Penuh');

    function expire() {
      stopped = true;
      setAudio(false);
      el('sound').hidden = true;
      el('rightCol').replaceChildren();
      el('doctorInfoSlot').replaceChildren();
      hero(null);
      text('notice', 'Sesi berakhir atau akses ditolak. Masuk kembali lalu muat ulang layar.');
    }

    async function request(action, id) {
      const url = new URL(cfg.apiUrl, location.href);
      url.searchParams.set('action', action);
      const controller = new AbortController();
      const options = {mode:'same-origin', credentials:'same-origin', cache:'no-store', signal:controller.signal,
        headers:{Accept:'application/json', 'X-Requested-With':'XMLHttpRequest'}};
      if (action === 'mark_called') {
        if (!cfg.writes || stopped) throw new Error('Read only');
        options.method = 'POST';
        options.headers['Content-Type'] = 'application/json';
        options.headers['X-CSRF-Token'] = cfg.csrfToken;
        options.body = JSON.stringify({ruangan_id:String(cfg.room), panggilan_id:id});
      } else {
        url.searchParams.set('ruangan_id', String(cfg.room));
      }
      const timer = setTimeout(() => controller.abort(), 8000);
      try {
        const res = await fetch(url, options);
        if (res.redirected || [401,403,419].includes(res.status) || (res.ok && !res.headers.get('content-type')?.includes('json'))) {
          expire();
          throw new Error('Session');
        }
        const json = await res.json();
        if (!res.ok || !json.success || stopped) throw new Error('API');
        return json.data;
      } finally { clearTimeout(timer); }
    }

    function speak(call) {
      const poli = String(call.RUANGAN_NAMA || '').replace(/^poli\s+/i, '').trim();
      const patient = call.NAMA || call.NOMOR;
      if (!patient || !poli) return Promise.resolve(false);
      const speech = new SpeechSynthesisUtterance(`Pasien atas nama ${patient}, silakan menuju ke poli ${poli}.`);
      speech.lang = 'id-ID';
      speech.rate = 0.9;
      const voice = synth.getVoices().find(v => v.localService && /^id([-_]|$)/i.test(v.lang));
      if (!voice) {
        setAudio(false);
        text('speechStatus', 'Pasang suara lokal bahasa Indonesia, lalu aktifkan suara kembali.');
        return Promise.resolve(false);
      }
      speech.voice = voice;
      return new Promise(resolve => {
        let finished = false;
        function finish(success) {
          if (finished) return;
          finished = true;
          clearTimeout(timeout);
          cancelSpeech = null;
          speech.onend = speech.onerror = null;
          if (!success) synth.cancel();
          resolve(success);
        }
        const timeout = setTimeout(() => finish(false), 25000);
        cancelSpeech = () => finish(false);
        speech.onend = () => finish(true);
        speech.onerror = () => finish(false);
        try { synth.speak(speech); } catch (_) { finish(false); }
      });
    }

    // Store only call IDs and timing, never patient details. A failed POST retries without replay.
    const memory = new Map();
    const roomKey = 'plus:panggilpoli:' + cfg.room;
    function state(key) {
      try { return JSON.parse(localStorage.getItem(key)) || memory.get(key) || {}; }
      catch (_) { return memory.get(key) || {}; }
    }
    function remember(key, value) {
      memory.set(key, value);
      try { localStorage.setItem(key, JSON.stringify(value)); } catch (_) { /* memory fallback */ }
    }
    const delay = ms => new Promise(resolve => setTimeout(resolve, ms));
    async function processCall(call, key) {
      const prior = state(key);
      if (!enabled || stopped || prior.next > Date.now()) return;
      if (!prior.spoken) {
        hero(call);
        el('heroPanel').classList.add('pulse');
        text('speechStatus', 'Memanggil pasien');
        playChime();
        await delay(520);
        if (!enabled || stopped) return;
        if (!await speak(call)) {
          if (!enabled || stopped) return;
          const failures = (prior.failures || 0) + 1;
          remember(key, {failures, next:Date.now() + 10000});
          if (failures >= 2) setAudio(false);
          text('speechStatus', enabled ? 'Suara gagal. Mencoba kembali…' : 'Periksa suara perangkat, lalu aktifkan kembali.');
          return;
        }
        remember(key, {spoken:true});
      }
      if (stopped) return;
      try {
        await request('mark_called', String(call.ID));
        remember(key, {spoken:true, next:Date.now() + 60000});
        if (enabled) text('speechStatus', 'Suara aktif');
      } catch (_) {
        const backoff = Math.min(60000, (prior.backoff || 2500) * 2);
        remember(key, {spoken:true, backoff, next:Date.now() + backoff});
        if (!stopped) text('speechStatus', 'Konfirmasi tertunda. Mencoba kembali tanpa mengulang suara.');
      }
    }

    async function announce(call, date) {
      busy = true;
      const key = `${roomKey}:${date}:${call.ID}`;
      try {
        if (navigator.locks) {
          await navigator.locks.request(roomKey, {ifAvailable:true}, lock => lock && processCall(call, key));
        } else {
          // Best-effort lease for browsers without Web Locks, including HTTP intranets.
          const lease = roomKey + ':lease';
          if (state(lease).next > Date.now()) return;
          const owner = Math.random().toString(36);
          remember(lease, {owner, next:Date.now() + 40000});
          await delay(100);
          if (state(lease).owner !== owner) return;
          try { await processCall(call, key); }
          finally { if (state(lease).owner === owner) remember(lease, {}); }
        }
      } catch (_) {
        setAudio(false);
        if (!stopped) text('speechStatus', 'Periksa perangkat lalu aktifkan suara kembali.');
      } finally {
        busy = false;
        el('heroPanel').classList.remove('pulse');
      }
    }

    function clock() {
      text('clockTime', new Date(Date.now() + clockOffset).toISOString().slice(11,19));
    }
    text('clockDate', cfg.date);
    let retry = 2500;
    async function poll() {
      try {
        const data = await request('display_poll');
        if (stopped) return;
        if (!Array.isArray(data.ruangan_cards) || !Array.isArray(data.pending_calls)) throw new Error('Invalid data');
        renderCards(data.ruangan_cards);
        text('notice', '');
        text('clockDate', data.tanggal || cfg.date);
        if (/^\d{2}:\d{2}:\d{2}$/.test(data.server_time)) {
          clockOffset = Date.parse('1970-01-01T' + data.server_time + 'Z') - Date.now();
          clock();
        }
        if (!busy) {
          hero(data.hero_call);
          const call = data.pending_calls[0];
          if (enabled && call?.ID && String(call.RUANGAN ?? cfg.room) === String(cfg.room)) {
            announce(call, data.tanggal || cfg.date);
          }
        }
        retry = 2500;
      } catch (_) {
        if (!stopped) text('notice', 'Koneksi terganggu. Data belum diperbarui.');
        retry = Math.min(15000, retry * 2);
      } finally {
        if (!stopped) setTimeout(poll, retry);
      }
    }
    setInterval(clock, 1000);
    poll();
  </script>
</body>
</html>

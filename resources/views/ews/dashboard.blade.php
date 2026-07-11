<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>IoT Dashboard - EWS Banjir</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-annotation@2.2.1"></script>

    <script src="https://www.gstatic.com/firebasejs/9.22.1/firebase-app-compat.js"></script>
    <script src="https://www.gstatic.com/firebasejs/9.22.1/firebase-database-compat.js"></script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; overflow: hidden; }

        /* SIDEBAR STYLING */
        .sidebar { width: 260px; height: 100vh; background-color: #111827; color: #9ca3af; display: flex; flex-direction: column; transition: all 0.3s; }
        .sidebar-header { padding: 24px 20px; font-size: 20px; font-weight: 700; color: #ffffff; }
        .nav-link { color: #9ca3af; padding: 12px 20px; font-weight: 500; display: flex; align-items: center; gap: 12px; border-radius: 8px; margin: 4px 12px; cursor: pointer; }
        .nav-link:hover { color: #ffffff; background-color: #1f2937; }
        .nav-link.active { background-color: #2563eb; color: #ffffff; }

        /* MAIN CONTENT STYLING */
        .main-content { flex-grow: 1; height: 100vh; overflow-y: auto; padding: 20px 30px; display: flex; flex-direction: column; }
        .iot-card { background-color: #ffffff; border-radius: 16px; padding: 20px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); border: none; height: 100%; display: flex; flex-direction: column; }
        .card-title-custom { font-size: 16px; font-weight: 600; color: #374151; margin-bottom: 8px; }
        .card-value { font-size: 42px; font-weight: 700; color: #111827; line-height: 1.2; display: flex; align-items: center; gap: 10px; }
        .mini-chart-container { height: 60px; width: 100%; margin-top: auto; }
        .main-chart-container { height: 350px; width: 100%; margin-top: 15px; }

        /* TOPBAR & FOOTER */
        .topbar { display: flex; justify-content: flex-end; padding-bottom: 20px; }
        .search-icon { font-size: 20px; color: #6b7280; cursor: pointer; }
        .status-footer { margin-top: auto; padding-top: 20px; display: flex; justify-content: space-between; font-size: 14px; color: #6b7280; font-weight: 500; }
        .status-indicator { display: flex; align-items: center; gap: 6px; color: #111827; font-weight: 600; }
        .dot-green { height: 10px; width: 10px; background-color: #10b981; border-radius: 50%; display: inline-block; box-shadow: 0 0 8px rgba(16, 185, 129, 0.5); }
    </style>
</head>
<body>

    <div class="d-flex w-100">
        <aside class="sidebar">
            <div class="sidebar-header">IoT Dashboard</div>
            <nav class="nav flex-column mt-2">
                <a class="nav-link active" id="menuDashboard" onclick="switchMenu('dashboard')"><i class="bi bi-house-door"></i> Dashboard</a>
                
                <a class="nav-link" data-bs-toggle="modal" data-bs-target="#historyModal"><i class="bi bi-database"></i> Riwayat Data Tabel</a>
                <a class="nav-link text-success" data-bs-toggle="modal" data-bs-target="#downloadModal"><i class="bi bi-download"></i> Unduh Laporan</a>
                
                <a class="nav-link" id="menuGrafik" onclick="switchMenu('grafik')"><i class="bi bi-graph-up"></i> Grafik Detail</a>
            </nav>
            
            <div class="mt-auto p-3 text-center opacity-50" style="font-size: 11px;">
                &copy; {{ date('Y') }} Moch. Fadholi<br>EWS Banjir Desa Sitiarjo
            </div>
        </aside>

        <main class="main-content">
            <div class="topbar"><i class="bi bi-search search-icon"></i></div>

            <div id="sectionDashboard" class="d-flex flex-column flex-grow-1">
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="iot-card">
                            <div class="card-title-custom">Tinggi Permukaan Air</div>
                            <div class="card-value">
                                <span id="waterValText">0.0</span> <span style="font-size: 20px; color: #6b7280; font-weight: 500;">cm</span>
                                <span id="statusBadge" class="badge bg-secondary ms-auto" style="font-size: 12px; padding: 6px 12px; border-radius: 20px;">MEMUAT...</span>
                            </div>
                            <div class="mini-chart-container"><canvas id="miniWaterChart"></canvas></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="iot-card">
                            <div class="card-title-custom">Kelembapan Udara</div>
                            <div class="card-value">
                                <span id="humidityValText">0.0</span> <span style="font-size: 20px; color: #6b7280; font-weight: 500;">%</span>
                                <span id="rainBadge" class="badge bg-secondary ms-auto" style="font-size: 12px; padding: 6px 12px; border-radius: 20px;"><i class="bi bi-cloud"></i> Menunggu...</span>
                            </div>
                            <div class="mini-chart-container"><canvas id="miniHumidityChart"></canvas></div>
                        </div>
                    </div>
                </div>
                <div class="row g-4 flex-grow-1">
                    <div class="col-12">
                        <div class="iot-card">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <div class="card-title-custom mb-0">Grafik Ketinggian Air (Real-Time)</div>
                                <button class="btn btn-sm btn-success rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#downloadModal"><i class="bi bi-download me-1"></i> Unduh Semua Data</button>
                            </div>
                            <div class="main-chart-container"><canvas id="mainWaterChart"></canvas></div>
                        </div>
                    </div>
                </div>
            </div>

            <div id="sectionGrafik" class="d-none flex-column flex-grow-1">
                <h4 class="text-dark fw-bold mb-3">Analisis Grafik Detail</h4>
                
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                    <div class="card-body">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-secondary">Mulai Tanggal:</label>
                                <input type="date" id="grafikStartDate" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-secondary">Sampai Tanggal:</label>
                                <input type="date" id="grafikEndDate" class="form-control">
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button class="btn btn-primary fw-bold w-100" style="background-color: #2563eb;" onclick="loadDetailGrafik()">
                                    <i class="bi bi-funnel-fill me-1"></i> Terapkan Filter
                                </button>
                                <button class="btn btn-secondary fw-bold w-100" onclick="resetDetailGrafik()">
                                    <i class="bi bi-arrow-clockwise me-1"></i> Reset
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="grafikLoading" class="text-center my-4 d-none">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="mt-2 text-primary fw-bold">Memproses Data Grafik...</div>
                </div>

                <div id="grafikContainer" class="row g-4 flex-grow-1 pb-4">
                    <div class="col-12">
                        <div class="iot-card">
                            <div class="card-title-custom">Tren Ketinggian Air Historis (cm)</div>
                            <div class="main-chart-container" style="height: 300px;"><canvas id="detailWaterChart"></canvas></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="iot-card">
                            <div class="card-title-custom">Tren Kelembapan Udara Historis (%)</div>
                            <div class="main-chart-container" style="height: 300px;"><canvas id="detailHumidityChart"></canvas></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="status-footer">
                <div id="lastUpdateText">Terakhir update: Menunggu data...</div>
                <div class="status-indicator">
                    <span class="dot-green" id="onlineIndicator"></span> <span id="onlineText">Connecting...</span>
                </div>
            </div>
        </main>
    </div>

    <div class="modal fade" id="downloadModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 16px;">
                <div class="modal-header text-white" style="background-color: #10b981;">
                    <h5 class="modal-title fw-bold"><i class="bi bi-cloud-arrow-down-fill me-2"></i>Unduh Laporan Data</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <p class="text-muted small mb-3">Tentukan rentang tanggal data yang ingin Anda unduh. Kosongkan kedua kolom jika Anda ingin mengunduh <strong>seluruh data</strong>.</p>
                    <div class="row g-3 mb-4">
                        <div class="col-6"><label class="form-label fw-bold text-secondary small">Dari Tanggal:</label><input type="date" id="dlStartDate" class="form-control"></div>
                        <div class="col-6"><label class="form-label fw-bold text-secondary small">Sampai Tanggal:</label><input type="date" id="dlEndDate" class="form-control"></div>
                    </div>
                    <div id="dlStatusArea" class="text-center mb-3 d-none"><div class="spinner-border text-success spinner-border-sm"></div><span class="ms-2 text-success fw-bold small">Sedang memproses data...</span></div>
                    <div class="d-flex justify-content-center gap-2">
                        <button class="btn btn-outline-success fw-bold" onclick="exportDataFiltered('csv')"><i class="bi bi-filetype-csv me-1"></i> CSV</button>
                        <button class="btn btn-outline-success fw-bold" onclick="exportDataFiltered('excel')"><i class="bi bi-file-earmark-excel me-1"></i> Excel</button>
                        <button class="btn btn-outline-danger fw-bold" onclick="exportDataFiltered('pdf')"><i class="bi bi-file-earmark-pdf me-1"></i> PDF</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="historyModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content" style="border-radius: 16px;">
                <div class="modal-header text-white" style="background-color: #111827;">
                    <h5 class="modal-title fw-bold"><i class="bi bi-server me-2"></i>Riwayat Data Keseluruhan (Firebase)</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body bg-light">
                    <div class="card mb-3 border-0 shadow-sm" style="border-radius: 12px;">
                        <div class="card-body py-3 px-3">
                            <div class="row g-2 align-items-center">
                                <div class="col-auto fw-bold text-secondary"><i class="bi bi-funnel-fill"></i> Filter:</div>
                                <div class="col-md-3"><input type="date" id="filterDate" class="form-control"></div>
                                <div class="col-auto text-muted small fw-bold">ATAU</div>
                                <div class="col-md-3"><input type="month" id="filterMonth" class="form-control"></div>
                                <div class="col-md-3 d-flex gap-2">
                                    <button class="btn btn-primary w-100 fw-bold" id="btnFilterHistory" style="background-color: #2563eb; border: none;"><i class="bi bi-search"></i> Cari</button>
                                    <button class="btn btn-secondary w-100 fw-bold" id="btnResetHistory"><i class="bi bi-arrow-clockwise"></i> Reset</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive bg-white rounded-3 shadow-sm border">
                        <table class="table table-hover align-middle text-center mb-0">
                            <thead style="background-color: #f3f4f6; color: #374151;">
                                <tr><th class="py-3">Waktu</th><th class="py-3">Ketinggian Air (cm)</th><th class="py-3">Kelembapan (%)</th><th class="py-3">Status Hujan</th><th class="py-3">Keputusan (EWS)</th></tr>
                            </thead>
                            <tbody id="historyTableBody"><tr><td colspan="5" class="py-4 text-muted">Memuat data...</td></tr></tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-secondary fw-bold rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        Chart.register(window['chartjs-plugin-annotation']);
        
        function createGradient(ctx, colorStart, colorEnd) {
            let gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, colorStart); gradient.addColorStop(1, colorEnd); return gradient;
        }

        // ========================================================
        // 0. FUNGSI TRANSISI HALAMAN (SPA)
        // ========================================================
        function switchMenu(menuName) {
            // Reset Sidebar Active
            document.getElementById('menuDashboard').classList.remove('active');
            document.getElementById('menuGrafik').classList.remove('active');
            
            // Sembunyikan semua section
            document.getElementById('sectionDashboard').classList.add('d-none');
            document.getElementById('sectionDashboard').classList.remove('d-flex');
            
            document.getElementById('sectionGrafik').classList.add('d-none');
            document.getElementById('sectionGrafik').classList.remove('d-flex');

            if(menuName === 'dashboard') {
                document.getElementById('menuDashboard').classList.add('active');
                document.getElementById('sectionDashboard').classList.remove('d-none');
                document.getElementById('sectionDashboard').classList.add('d-flex');
            } 
            else if(menuName === 'grafik') {
                document.getElementById('menuGrafik').classList.add('active');
                document.getElementById('sectionGrafik').classList.remove('d-none');
                document.getElementById('sectionGrafik').classList.add('d-flex');
                
                // Otomatis muat grafik detail (default tanpa filter = semua data / 100 terakhir)
                resetDetailGrafik();
            }
        }

        // ========================================================
        // 1. INISIALISASI GRAFIK DASHBOARD UTAMA
        // ========================================================
        const MAX_DATA_POINTS = 30; 
        let chartTimeLabels = []; let chartHumidityData = []; let chartWaterData = [];
        const miniChartOpt = { responsive: true, maintainAspectRatio: false, animation: { duration: 0 }, plugins: { legend: { display: false }, tooltip: { enabled: false } }, scales: { x: { display: false }, y: { display: false, min: 0 } }, elements: { point: { radius: 0 } } };

        const ctxMiniWater = document.getElementById('miniWaterChart').getContext('2d');
        const miniWaterChart = new Chart(ctxMiniWater, { type: 'line', data: { labels: chartTimeLabels, datasets: [{ data: chartWaterData, borderColor: '#2563eb', backgroundColor: createGradient(ctxMiniWater, 'rgba(37, 99, 235, 0.4)', 'rgba(37, 99, 235, 0.0)'), borderWidth: 2, fill: true, tension: 0.4 }] }, options: miniChartOpt });

        const ctxMiniHum = document.getElementById('miniHumidityChart').getContext('2d');
        const miniHumChart = new Chart(ctxMiniHum, { type: 'line', data: { labels: chartTimeLabels, datasets: [{ data: chartHumidityData, borderColor: '#2563eb', backgroundColor: createGradient(ctxMiniHum, 'rgba(37, 99, 235, 0.4)', 'rgba(37, 99, 235, 0.0)'), borderWidth: 2, fill: true, tension: 0.4 }] }, options: miniChartOpt });

        const ctxMainWater = document.getElementById('mainWaterChart').getContext('2d');
        const mainWaterChart = new Chart(ctxMainWater, {
            type: 'line',
            data: { labels: chartTimeLabels, datasets: [{ label: 'Tinggi Air (cm)', data: chartWaterData, borderColor: '#2563eb', backgroundColor: createGradient(ctxMainWater, 'rgba(37, 99, 235, 0.3)', 'rgba(37, 99, 235, 0.0)'), borderWidth: 2, fill: true, pointRadius: 3, tension: 0.4 }] },
            options: { responsive: true, maintainAspectRatio: false, animation: { duration: 0 }, plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 150, grid: { color: '#e5e7eb', drawBorder: false } }, x: { grid: { display: false }, ticks: { maxRotation: 45, minRotation: 45, color: '#6b7280' } } } }
        });

        // ========================================================
        // 2. INISIALISASI GRAFIK DETAIL (HISTORI)
        // ========================================================
        const ctxDetailWater = document.getElementById('detailWaterChart').getContext('2d');
        const detailWaterChart = new Chart(ctxDetailWater, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Tinggi Air Historis', data: [], borderColor: '#ef4444', backgroundColor: createGradient(ctxDetailWater, 'rgba(239, 68, 68, 0.3)', 'rgba(239, 68, 68, 0.0)'), borderWidth: 2, fill: true, pointRadius: 2, tension: 0.2 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { min: 0, max: 150 }, x: { grid: { display: false } } } }
        });

        const ctxDetailHum = document.getElementById('detailHumidityChart').getContext('2d');
        const detailHumChart = new Chart(ctxDetailHum, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Kelembapan Historis', data: [], borderColor: '#10b981', backgroundColor: createGradient(ctxDetailHum, 'rgba(16, 185, 129, 0.3)', 'rgba(16, 185, 129, 0.0)'), borderWidth: 2, fill: true, pointRadius: 2, tension: 0.2 }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { min: 0, max: 100 }, x: { grid: { display: false } } } }
        });

        // ========================================================
        // 3. INTEGRASI FIREBASE & PEMBARUAN DATA REALTIME
        // ========================================================
        const firebaseConfig = { apiKey: "AIzaSyAF-LmJGRWTuNqAio5cl2-lCGjr-S2t7DA", databaseURL: "https://pendeteksi-banjir-c7c73-default-rtdb.asia-southeast1.firebasedatabase.app/", projectId: "pendeteksi-banjir-c7c73" };
        if (!firebase.apps.length) { firebase.initializeApp(firebaseConfig); }
        const database = firebase.database();

        let onlineInd = document.getElementById('onlineIndicator'); let onlineTxt = document.getElementById('onlineText');
        firebase.database().ref('.info/connected').on('value', function(snapshot) {
            if (snapshot.val() === true) { onlineInd.style.backgroundColor = '#10b981'; onlineInd.style.boxShadow = '0 0 8px rgba(16, 185, 129, 0.5)'; onlineTxt.innerText = 'Online'; } 
            else { onlineInd.style.backgroundColor = '#ef4444'; onlineInd.style.boxShadow = '0 0 8px rgba(239, 68, 68, 0.5)'; onlineTxt.innerText = 'Offline'; }
        });

        database.ref('realtime_state/').on('value', (snapshot) => {
            const data = snapshot.val();
            if(data) {
                let nilaiAir = data.water_level || 0; let isRaining = data.rain; let nilaiKelembapan = data.humidity || 0; let statusEWS = data.status || "AMAN";
                let updateTime = data.timestamp_iso || new Date().toISOString(); let pd = new Date(updateTime);
                let labelJam = ("0"+pd.getHours()).slice(-2) + ":" + ("0"+pd.getMinutes()).slice(-2) + ":" + ("0"+pd.getSeconds()).slice(-2);

                document.getElementById('lastUpdateText').innerText = "Terakhir update: " + labelJam;
                document.getElementById('waterValText').innerText = nilaiAir.toFixed(1);
                document.getElementById('humidityValText').innerText = nilaiKelembapan.toFixed(1);

                let badgeEl = document.getElementById('statusBadge'); badgeEl.innerText = statusEWS; badgeEl.className = "badge ms-auto"; 
                if(statusEWS === "BAHAYA") badgeEl.classList.add("bg-danger"); else if(statusEWS === "SIAGA") badgeEl.classList.add("bg-warning", "text-dark"); else if(statusEWS === "WASPADA") badgeEl.classList.add("bg-info", "text-dark"); else badgeEl.classList.add("bg-success");

                let rainEl = document.getElementById('rainBadge');
                if(isRaining) { rainEl.innerHTML = '<i class="bi bi-cloud-rain-heavy-fill"></i> Hujan Terdeteksi'; rainEl.className = "badge bg-primary ms-auto"; } 
                else { rainEl.innerHTML = '<i class="bi bi-sun-fill"></i> Cerah / Mendung'; rainEl.className = "badge bg-secondary ms-auto"; }
                
                chartTimeLabels.push(labelJam); chartHumidityData.push(nilaiKelembapan); chartWaterData.push(nilaiAir);
                if (chartTimeLabels.length > MAX_DATA_POINTS) { chartTimeLabels.shift(); chartHumidityData.shift(); chartWaterData.shift(); }

                miniWaterChart.update(); miniHumChart.update(); mainWaterChart.update();
            }
        });

        // ========================================================
        // 4. FUNGSI LOGIKA GRAFIK DETAIL (FETCH FIREBASE)
        // ========================================================
        function loadDetailGrafik() {
            let sDate = document.getElementById('grafikStartDate').value;
            let eDate = document.getElementById('grafikEndDate').value;
            let queryRef;

            if (sDate && eDate) {
                if (sDate > eDate) { alert("Tanggal mulai tidak boleh melebihi tanggal akhir!"); return; }
                queryRef = database.ref('sensor_data').orderByChild('timestamp_iso').startAt(sDate + 'T00:00:00').endAt(eDate + 'T23:59:59');
            } else {
                // Jika tidak ada filter, ambil 100 data terakhir agar grafik tidak macet
                queryRef = database.ref('sensor_data').orderByChild('timestamp').limitToLast(100);
            }

            document.getElementById('grafikLoading').classList.remove('d-none');
            document.getElementById('grafikContainer').classList.add('d-none');

            queryRef.once('value').then((snapshot) => {
                let lbl = []; let wtr = []; let hum = [];
                if(snapshot.exists()) {
                    snapshot.forEach((child) => {
                        let d = child.val();
                        let timeStr = d.timestamp_iso ? d.timestamp_iso.replace('T', ' ').substring(0, 16) : '-'; // YYYY-MM-DD HH:MM
                        lbl.push(timeStr);
                        wtr.push(d.water_level !== undefined ? d.water_level : 0);
                        hum.push(d.humidity !== undefined ? d.humidity : 0);
                    });
                }
                
                detailWaterChart.data.labels = lbl; detailWaterChart.data.datasets[0].data = wtr; detailWaterChart.update();
                detailHumChart.data.labels = lbl; detailHumChart.data.datasets[0].data = hum; detailHumChart.update();

                document.getElementById('grafikLoading').classList.add('d-none');
                document.getElementById('grafikContainer').classList.remove('d-none');
            }).catch(e => { alert("Error memuat grafik: " + e.message); document.getElementById('grafikLoading').classList.add('d-none'); });
        }

        function resetDetailGrafik() {
            document.getElementById('grafikStartDate').value = '';
            document.getElementById('grafikEndDate').value = '';
            loadDetailGrafik();
        }

        // ========================================================
        // 5. FUNGSI LAINNYA (TABEL RIWAYAT & UNDUH)
        // ========================================================
        async function exportDataFiltered(format) {
            let startDate = document.getElementById('dlStartDate').value; let endDate = document.getElementById('dlEndDate').value; let queryRef;
            if (startDate && endDate) { if (startDate > endDate) { alert("Tanggal salah!"); return; } queryRef = database.ref('sensor_data').orderByChild('timestamp_iso').startAt(startDate + 'T00:00:00').endAt(endDate + 'T23:59:59'); } 
            else if ((startDate && !endDate) || (!startDate && endDate)) { alert("Isi kedua tanggal."); return; } 
            else { queryRef = database.ref('sensor_data').orderByChild('timestamp'); }

            document.getElementById('dlStatusArea').classList.remove('d-none');
            try {
                const snapshot = await queryRef.once('value');
                if (!snapshot.exists()) { document.getElementById('dlStatusArea').classList.add('d-none'); alert("Tidak ada data."); return; }
                let exportArr = [];
                snapshot.forEach((child) => {
                    let d = child.val();
                    exportArr.push([d.timestamp_iso?d.timestamp_iso.replace('T',' ').substring(0,19):'-', d.water_level?d.water_level.toFixed(1):'0', d.humidity?d.humidity.toFixed(1):'0', d.rain?'YA':'TIDAK', d.status]);
                });
                let filename = "Laporan_EWS_" + (startDate ? `${startDate}_sd_${endDate}` : "Semua_Data") + "_" + new Date().getTime();
                let head = [["Waktu", "Ketinggian Air (cm)", "Kelembapan (%)", "Status Hujan", "Status EWS"]];

                if (format === 'csv') { let csvContent = head[0].join(",") + "\n"; exportArr.forEach(row => { csvContent += row.join(",") + "\n"; }); const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' }); const link = document.createElement("a"); link.href = URL.createObjectURL(blob); link.download = filename + ".csv"; document.body.appendChild(link); link.click(); document.body.removeChild(link); } 
                else if (format === 'excel') { const wb = XLSX.utils.book_new(); const ws = XLSX.utils.aoa_to_sheet([...head, ...exportArr]); ws['!cols'] = [{wch: 22}, {wch: 20}, {wch: 18}, {wch: 15}, {wch: 15}]; XLSX.utils.book_append_sheet(wb, ws, "Data EWS"); XLSX.writeFile(wb, filename + ".xlsx"); } 
                else if (format === 'pdf') { const { jsPDF } = window.jspdf; const doc = new jsPDF(); doc.setFontSize(16); doc.text("Laporan Keseluruhan Sensor", 14, 15); doc.setFontSize(10); doc.text("Diunduh: " + new Date().toLocaleString('id-ID'), 14, 22); doc.autoTable({ startY: 28, head: head, body: exportArr, theme: 'striped', headStyles: { fillColor: [16, 185, 129] } }); doc.save(filename + ".pdf"); }
                
                document.getElementById('dlStatusArea').classList.add('d-none'); bootstrap.Modal.getInstance(document.getElementById('downloadModal')).hide();
            } catch (error) { document.getElementById('dlStatusArea').classList.add('d-none'); alert("Gagal mengambil data dari server: " + error.message); }
        }

        const historyModal = document.getElementById('historyModal'); const filterDate = document.getElementById('filterDate'); const filterMonth = document.getElementById('filterMonth'); const tbody = document.getElementById('historyTableBody');
        filterDate.addEventListener('change', () => { if(filterDate.value) filterMonth.value = ''; }); filterMonth.addEventListener('change', () => { if(filterMonth.value) filterDate.value = ''; });
        function fetchHistoryData(queryRef) {
            tbody.innerHTML = '<tr><td colspan="5" class="py-4"><div class="spinner-border text-primary spinner-border-sm me-2"></div> Memuat data...</td></tr>';
            queryRef.once('value').then((snapshot) => {
                tbody.innerHTML = ''; 
                if(snapshot.exists()) {
                    let rows = ''; let dataArr = []; snapshot.forEach((child) => { dataArr.push(child.val()); }); dataArr.reverse(); 
                    dataArr.forEach((data) => {
                        let badgeStatus = 'bg-secondary'; if(data.status === 'AMAN') badgeStatus = 'bg-success'; else if(data.status === 'WASPADA') badgeStatus = 'bg-info text-dark'; else if(data.status === 'SIAGA') badgeStatus = 'bg-warning text-dark'; else if(data.status === 'BAHAYA') badgeStatus = 'bg-danger';
                        rows += `<tr><td class="text-muted fw-medium">${data.timestamp_iso?data.timestamp_iso.replace('T',' ').substring(0,19):'-'}</td><td><strong class="text-dark">${data.water_level?data.water_level.toFixed(1):'0'}</strong></td><td>${data.humidity?data.humidity.toFixed(1):'0'}</td><td>${data.rain?'<span class="badge bg-primary px-3 rounded-pill">YA</span>':'<span class="badge bg-secondary px-3 rounded-pill">TIDAK</span>'}</td><td><span class="badge ${badgeStatus} px-3 rounded-pill">${data.status}</span></td></tr>`;
                    }); tbody.innerHTML = rows;
                } else { tbody.innerHTML = '<tr><td colspan="5" class="py-4 text-muted fw-bold">Tidak ada data yang ditemukan.</td></tr>'; }
            }).catch((error) => { tbody.innerHTML = `<tr><td colspan="5" class="py-4 text-danger fw-bold">Error: ${error.message}</td></tr>`; });
        }
        historyModal.addEventListener('show.bs.modal', () => { filterDate.value = ''; filterMonth.value = ''; fetchHistoryData(database.ref('sensor_data').orderByChild('timestamp').limitToLast(50)); });
        document.getElementById('btnFilterHistory').addEventListener('click', () => { let sDate = filterDate.value, sMonth = filterMonth.value; if (sDate) fetchHistoryData(database.ref('sensor_data').orderByChild('timestamp_iso').startAt(sDate).endAt(sDate + '\uf8ff')); else if (sMonth) fetchHistoryData(database.ref('sensor_data').orderByChild('timestamp_iso').startAt(sMonth).endAt(sMonth + '\uf8ff')); else alert("Pilih Tanggal/Bulan!"); });
        document.getElementById('btnResetHistory').addEventListener('click', () => { filterDate.value = ''; filterMonth.value = ''; fetchHistoryData(database.ref('sensor_data').orderByChild('timestamp').limitToLast(50)); });
    </script>
</body>
</html>
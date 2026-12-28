<?php
require_once __DIR__ . '/../methods/admin_init.php';

$availableYears = getFinancialReportYears($conn);
$currentYear = (int) date('Y');
$selectedYear = isset($_GET['year']) && ctype_digit((string) $_GET['year'])
    ? (int) $_GET['year']
    : $currentYear;

if (!in_array($selectedYear, $availableYears, true)) {
    $selectedYear = $availableYears[0] ?? $currentYear;
}

$report = getFinancialReportData($conn, $selectedYear);
$summary = $report['summary'];
$monthly = $report['monthly'];
$paymentMethods = $report['paymentMethods'];
$topProducts = $report['topProducts'];

// Export CSV if requested (must run before layout HTML output)
if (($_GET['export'] ?? '') === 'csv') {
    $filename = 'laporan-keuangan-bake-borneo-' . $selectedYear . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');
    // UTF-8 BOM for clean Excel compatibility
    fwrite($out, "\xEF\xBB\xBF");

    $writeCsvRow = static function (array $fields) use ($out): void {
        fputcsv($out, $fields, ',', '"', '');
    };

    $writeCsvRow(['Laporan Keuangan Bake Borneo - Tahun ' . $selectedYear]);
    $writeCsvRow(['Catatan: Hanya menghitung transaksi berstatus Lunas (Diproses) dan Selesai']);
    $writeCsvRow([]);
    $writeCsvRow([
        'Bulan',
        'Pembeli Website (Transaksi)',
        'Pendapatan Website (Rp)',
        'Pembeli Di Tempat (Transaksi)',
        'Pendapatan Di Tempat (Rp)',
        'Total Transaksi',
        'Total Pendapatan (Rp)',
    ]);

    foreach ($monthly as $row) {
        $writeCsvRow([
            $row['fullLabel'],
            $row['onlineCount'],
            $row['onlineRevenue'],
            $row['kasirCount'],
            $row['kasirRevenue'],
            $row['totalOrders'],
            $row['totalRevenue'],
        ]);
    }

    $writeCsvRow([
        'TOTAL TAHUN ' . $selectedYear,
        $summary['onlineCount'],
        $summary['onlineRevenue'],
        $summary['kasirCount'],
        $summary['kasirRevenue'],
        $summary['totalOrders'],
        $summary['totalRevenue'],
    ]);

    fclose($out);
    exit;
}

$totalRevenue = (int) $summary['totalRevenue'];
$onlineSharePct = $totalRevenue > 0 ? round(($summary['onlineRevenue'] / $totalRevenue) * 100, 1) : 0;
$kasirSharePct = $totalRevenue > 0 ? round(($summary['kasirRevenue'] / $totalRevenue) * 100, 1) : 0;

$totalOrders = (int) $summary['totalOrders'];
$onlineOrderPct = $totalOrders > 0 ? round(($summary['onlineCount'] / $totalOrders) * 100, 1) : 0;
$kasirOrderPct = $totalOrders > 0 ? round(($summary['kasirCount'] / $totalOrders) * 100, 1) : 0;

$yearOptionsHtml = '';
foreach ($availableYears as $yr) {
    $selectedAttr = ($yr === $selectedYear) ? ' selected' : '';
    $yearOptionsHtml .= '<option value="' . $yr . '"' . $selectedAttr . '>Tahun ' . $yr . '</option>';
}

$pageTitle = 'Laporan Keuangan';
$headingTitle = 'Laporan Keuangan & Pembeli';
$headingSubtitle = 'Ringkasan pendapatan bulanan serta perbandingan pembeli via website dan pembeli langsung di tempat.';
$activePage = 'reports';
$topbarRightHtml = '
    <form method="GET" action="admin_reports.php" class="report-year-form no-print">
        <select name="year" class="filter-select" aria-label="Pilih tahun laporan" onchange="this.form.submit()">
            ' . $yearOptionsHtml . '
        </select>
    </form>
    <a href="admin_reports.php?year=' . $selectedYear . '&export=csv" class="btn btn-outline no-print">
        <i class="fa-solid fa-file-csv"></i>
        <span>Export CSV</span>
    </a>
    <button type="button" class="btn btn-primary no-print" onclick="window.print()">
        <i class="fa-solid fa-print"></i>
        <span>Cetak Laporan</span>
    </button>
';

require __DIR__ . '/partials/layout_start.php';
?>

<div class="print-only-header">
    <h2>Bake Borneo — Laporan Keuangan Tahun <?= $selectedYear ?></h2>
    <p>Dicetak pada <?= date('d M Y, H:i') ?> • Hanya menghitung transaksi berstatus Lunas &amp; Selesai.</p>
</div>

<!-- KPI SUMMARY CARDS -->
<section class="stats-grid report-stats-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fa-solid fa-sack-dollar"></i>
        </div>
        <div class="stat-meta">
            <span>Total Pendapatan (<?= $selectedYear ?>)</span>
            <strong class="stat-value-currency">Rp<?= number_format($totalRevenue, 0, ',', '.') ?></strong>
            <small class="stat-subtext">
                <?php if ($summary['bestMonthTotal'] > 0): ?>
                    Tertinggi: <?= htmlspecialchars($summary['bestMonthLabel']) ?>
                <?php else: ?>
                    Belum ada transaksi lunas
                <?php endif; ?>
            </small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-online">
            <i class="fa-solid fa-globe"></i>
        </div>
        <div class="stat-meta">
            <span>Pembeli Website (Online)</span>
            <strong><?= number_format($summary['onlineCount'], 0, ',', '.') ?> <span class="stat-unit">trx</span></strong>
            <small class="stat-subtext">Rp<?= number_format($summary['onlineRevenue'], 0, ',', '.') ?> (<?= $onlineSharePct ?>%)</small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-kasir">
            <i class="fa-solid fa-store"></i>
        </div>
        <div class="stat-meta">
            <span>Pembeli Di Tempat (Kasir)</span>
            <strong><?= number_format($summary['kasirCount'], 0, ',', '.') ?> <span class="stat-unit">trx</span></strong>
            <small class="stat-subtext">Rp<?= number_format($summary['kasirRevenue'], 0, ',', '.') ?> (<?= $kasirSharePct ?>%)</small>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon stat-icon-orders">
            <i class="fa-solid fa-receipt"></i>
        </div>
        <div class="stat-meta">
            <span>Total Transaksi Lunas</span>
            <strong><?= number_format($totalOrders, 0, ',', '.') ?> <span class="stat-unit">trx</span></strong>
            <small class="stat-subtext">Rata-rata Rp<?= number_format($summary['avgOrderValue'], 0, ',', '.') ?> / trx</small>
        </div>
    </div>
</section>

<!-- PRIMARY CHARTS -->
<section class="report-charts-grid">
    <div class="panel report-chart-panel">
        <div class="panel-header">
            <div class="panel-title">
                <h2>Grafik Laporan Bulanan (<?= $selectedYear ?>)</h2>
                <p id="monthlyChartSubtitle">Perbandingan pendapatan bulanan pembeli website dan pembeli di tempat (Rp).</p>
            </div>
            <div class="chart-toggle-group no-print" role="tablist" aria-label="Pilih metrik grafik">
                <button type="button" class="pill-btn active" data-metric="revenue" aria-selected="true">
                    <i class="fa-solid fa-rupiah-sign"></i> Pendapatan
                </button>
                <button type="button" class="pill-btn" data-metric="count" aria-selected="false">
                    <i class="fa-solid fa-users"></i> Jumlah Pembeli
                </button>
            </div>
        </div>

        <div class="chart-container">
            <canvas id="monthlyReportChart" aria-label="Grafik laporan keuangan bulanan"></canvas>
        </div>
    </div>

    <div class="panel report-chart-panel">
        <div class="panel-header">
            <div class="panel-title">
                <h2>Sumber Pembeli</h2>
                <p id="sourceChartSubtitle">Proporsi pendapatan Website vs Di Tempat.</p>
            </div>
        </div>

        <div class="chart-container chart-container-sm">
            <?php if ($totalOrders > 0): ?>
                <canvas id="sourceComparisonChart" aria-label="Grafik perbandingan pembeli website dan di tempat"></canvas>
            <?php else: ?>
                <div class="chart-empty-state">
                    <i class="fa-solid fa-chart-pie"></i>
                    <strong>Belum ada data transaksi lunas</strong>
                    <span>Grafik akan muncul otomatis setelah ada pesanan berstatus Lunas atau Selesai pada tahun <?= $selectedYear ?>.</span>
                </div>
            <?php endif; ?>
        </div>

        <div class="source-breakdown-list">
            <div class="source-breakdown-item">
                <div class="source-label">
                    <span class="source-dot dot-online"></span>
                    <div>
                        <strong>Website (Online)</strong>
                        <small><?= number_format($summary['onlineCount'], 0, ',', '.') ?> transaksi (<?= $onlineOrderPct ?>%)</small>
                    </div>
                </div>
                <div class="source-value">
                    <strong>Rp<?= number_format($summary['onlineRevenue'], 0, ',', '.') ?></strong>
                    <small><?= $onlineSharePct ?>% omzet</small>
                </div>
            </div>

            <div class="source-breakdown-item">
                <div class="source-label">
                    <span class="source-dot dot-kasir"></span>
                    <div>
                        <strong>Di Tempat (Kasir)</strong>
                        <small><?= number_format($summary['kasirCount'], 0, ',', '.') ?> transaksi (<?= $kasirOrderPct ?>%)</small>
                    </div>
                </div>
                <div class="source-value">
                    <strong>Rp<?= number_format($summary['kasirRevenue'], 0, ',', '.') ?></strong>
                    <small><?= $kasirSharePct ?>% omzet</small>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECONDARY INSIGHTS -->
<section class="report-two-col">
    <div class="panel">
        <div class="panel-header">
            <div class="panel-title">
                <h3>Produk Terlaris (<?= $selectedYear ?>)</h3>
                <p>5 menu dengan jumlah terjual terbanyak dari transaksi lunas.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Produk</th>
                        <th class="text-right">Terjual</th>
                        <th class="text-right">Pendapatan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topProducts)): ?>
                        <tr>
                            <td colspan="4" class="empty-table-cell">
                                Belum ada data penjualan produk pada tahun <?= $selectedYear ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($topProducts as $idx => $prod): ?>
                            <tr>
                                <td><span class="rank-pill"><?= $idx + 1 ?></span></td>
                                <td><strong><?= htmlspecialchars($prod['product_name']) ?></strong></td>
                                <td class="text-right"><?= number_format($prod['total_qty'], 0, ',', '.') ?> pcs</td>
                                <td class="text-right" style="font-weight: 700; white-space: nowrap;">
                                    Rp<?= number_format($prod['total_revenue'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div class="panel-title">
                <h3>Metode Pembayaran &amp; Status</h3>
                <p>Distribusi metode bayar untuk transaksi yang sudah masuk.</p>
            </div>
        </div>

        <?php if (empty($paymentMethods)): ?>
            <div class="empty-inline-state">
                Belum ada transaksi lunas pada tahun <?= $selectedYear ?>.
            </div>
        <?php else: ?>
            <div class="payment-breakdown-list">
                <?php foreach ($paymentMethods as $pm): ?>
                    <?php
                    $pmLabel = getPaymentMethodLabel($pm['method']);
                    $pmPct = $totalRevenue > 0 ? round(($pm['revenue'] / $totalRevenue) * 100, 1) : 0;
                    ?>
                    <div class="payment-bar-item">
                        <div class="payment-bar-meta">
                            <span>
                                <strong><?= htmlspecialchars($pmLabel) ?></strong>
                                <small>(<?= number_format($pm['count'], 0, ',', '.') ?> trx)</small>
                            </span>
                            <strong>Rp<?= number_format($pm['revenue'], 0, ',', '.') ?></strong>
                        </div>
                        <div class="payment-bar-track">
                            <div class="payment-bar-fill" style="width: <?= min(100, max(2, $pmPct)) ?>%;"></div>
                        </div>
                        <small class="payment-bar-pct"><?= $pmPct ?>% dari total pendapatan</small>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="report-status-note">
            <div class="status-note-item">
                <span class="badge badge-warning">Menunggu Bayar / Verifikasi</span>
                <strong><?= number_format($summary['pendingCount'], 0, ',', '.') ?> trx</strong>
                <small>(Rp<?= number_format($summary['pendingRevenue'], 0, ',', '.') ?>)</small>
            </div>
            <div class="status-note-item">
                <span class="badge badge-danger">Ditolak / Dibatalkan</span>
                <strong><?= number_format($summary['failedCount'], 0, ',', '.') ?> trx</strong>
            </div>
            <a href="admin_orders.php" class="btn btn-outline btn-sm no-print">
                <i class="fa-solid fa-arrow-right"></i>
                <span>Kelola Transaksi</span>
            </a>
        </div>
    </div>
</section>

<!-- MONTHLY DETAIL TABLE -->
<section class="panel">
    <div class="panel-header">
        <div class="panel-title">
            <h2>Rincian Laporan Bulanan (<?= $selectedYear ?>)</h2>
            <p>Rekap jumlah transaksi dan pendapatan per bulan. Hanya menghitung transaksi berstatus <strong>Lunas</strong> &amp; <strong>Selesai</strong>.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="data-table report-detail-table">
            <thead>
                <tr>
                    <th>Bulan</th>
                    <th class="text-right">Website (trx)</th>
                    <th class="text-right">Pendapatan Website</th>
                    <th class="text-right">Di Tempat (trx)</th>
                    <th class="text-right">Pendapatan Di Tempat</th>
                    <th class="text-right">Total Transaksi</th>
                    <th class="text-right">Total Pendapatan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($monthly as $row): ?>
                    <tr class="<?= $row['totalOrders'] === 0 ? 'row-zero' : '' ?>">
                        <td><strong><?= htmlspecialchars($row['fullLabel']) ?></strong></td>
                        <td class="text-right"><?= number_format($row['onlineCount'], 0, ',', '.') ?></td>
                        <td class="text-right">Rp<?= number_format($row['onlineRevenue'], 0, ',', '.') ?></td>
                        <td class="text-right"><?= number_format($row['kasirCount'], 0, ',', '.') ?></td>
                        <td class="text-right">Rp<?= number_format($row['kasirRevenue'], 0, ',', '.') ?></td>
                        <td class="text-right"><strong><?= number_format($row['totalOrders'], 0, ',', '.') ?></strong></td>
                        <td class="text-right"><strong>Rp<?= number_format($row['totalRevenue'], 0, ',', '.') ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="report-table-total">
                    <td>Total Tahun <?= $selectedYear ?></td>
                    <td class="text-right"><?= number_format($summary['onlineCount'], 0, ',', '.') ?></td>
                    <td class="text-right">Rp<?= number_format($summary['onlineRevenue'], 0, ',', '.') ?></td>
                    <td class="text-right"><?= number_format($summary['kasirCount'], 0, ',', '.') ?></td>
                    <td class="text-right">Rp<?= number_format($summary['kasirRevenue'], 0, ',', '.') ?></td>
                    <td class="text-right"><?= number_format($summary['totalOrders'], 0, ',', '.') ?></td>
                    <td class="text-right">Rp<?= number_format($summary['totalRevenue'], 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
    const reportPayload = <?= json_encode([
        'monthly' => $monthly,
        'summary' => [
            'onlineRevenue' => (int) $summary['onlineRevenue'],
            'kasirRevenue'  => (int) $summary['kasirRevenue'],
            'onlineCount'   => (int) $summary['onlineCount'],
            'kasirCount'    => (int) $summary['kasirCount'],
        ],
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

    function formatRupiah(amount) {
        return 'Rp' + Number(amount || 0).toLocaleString('id-ID');
    }

    function formatCompactRupiah(amount) {
        const val = Number(amount || 0);
        if (val >= 1000000) {
            return 'Rp' + (val / 1000000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
        }
        if (val >= 1000) {
            return 'Rp' + (val / 1000).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
        }
        return 'Rp' + val.toLocaleString('id-ID');
    }

    if (typeof Chart !== 'undefined') {
        Chart.defaults.font.family = "'DM Sans', sans-serif";
        Chart.defaults.color = '#75675b';

        const monthLabels = reportPayload.monthly.map((m) => m.label);
        const monthlyCtx = document.getElementById('monthlyReportChart');
        const sourceCtx = document.getElementById('sourceComparisonChart');

        const colors = {
            online: '#9b6b43',
            onlineHover: '#79502f',
            kasir: '#493323',
            kasirHover: '#352417',
            totalLine: '#c98e4b',
            grid: '#efe5d8',
        };

        function getMonthlyDatasets(metric) {
            const isRevenue = metric === 'revenue';
            return [
                {
                    type: 'bar',
                    label: isRevenue ? 'Website (Online)' : 'Pembeli Website',
                    data: reportPayload.monthly.map((m) => isRevenue ? m.onlineRevenue : m.onlineCount),
                    backgroundColor: colors.online,
                    hoverBackgroundColor: colors.onlineHover,
                    borderRadius: 5,
                    borderSkipped: false,
                    maxBarThickness: 28,
                    order: 2,
                },
                {
                    type: 'bar',
                    label: isRevenue ? 'Di Tempat (Kasir)' : 'Pembeli Di Tempat',
                    data: reportPayload.monthly.map((m) => isRevenue ? m.kasirRevenue : m.kasirCount),
                    backgroundColor: colors.kasir,
                    hoverBackgroundColor: colors.kasirHover,
                    borderRadius: 5,
                    borderSkipped: false,
                    maxBarThickness: 28,
                    order: 2,
                },
                {
                    type: 'line',
                    label: isRevenue ? 'Total Pendapatan' : 'Total Pembeli',
                    data: reportPayload.monthly.map((m) => isRevenue ? m.totalRevenue : m.totalOrders),
                    borderColor: colors.totalLine,
                    backgroundColor: colors.totalLine,
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#fffdf9',
                    pointBorderColor: colors.totalLine,
                    pointBorderWidth: 2,
                    tension: 0.35,
                    fill: false,
                    order: 1,
                },
            ];
        }

        let currentMetric = 'revenue';

        const monthlyChart = new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: monthLabels,
                datasets: getMonthlyDatasets(currentMetric),
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'start',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 18,
                            color: '#493323',
                            font: { size: 12, weight: '600' },
                        },
                    },
                    tooltip: {
                        backgroundColor: '#493323',
                        titleColor: '#fffdf9',
                        bodyColor: '#f8f1e7',
                        padding: 12,
                        cornerRadius: 6,
                        callbacks: {
                            title(items) {
                                const idx = items[0] ? items[0].dataIndex : 0;
                                return reportPayload.monthly[idx]?.fullLabel || '';
                            },
                            label(ctx) {
                                const val = ctx.parsed.y || 0;
                                const formatted = currentMetric === 'revenue'
                                    ? formatRupiah(val)
                                    : val.toLocaleString('id-ID') + ' pembeli';
                                return ' ' + ctx.dataset.label + ': ' + formatted;
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#75675b', font: { size: 12, weight: '500' } },
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: colors.grid },
                        ticks: {
                            precision: 0,
                            color: '#75675b',
                            font: { size: 11 },
                            callback(val) {
                                return currentMetric === 'revenue'
                                    ? formatCompactRupiah(val)
                                    : Number(val).toLocaleString('id-ID');
                            },
                        },
                    },
                },
            },
        });

        let sourceChart = null;
        if (sourceCtx) {
            sourceChart = new Chart(sourceCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Website (Online)', 'Di Tempat (Kasir)'],
                    datasets: [{
                        data: [reportPayload.summary.onlineRevenue, reportPayload.summary.kasirRevenue],
                        backgroundColor: [colors.online, colors.kasir],
                        hoverBackgroundColor: [colors.onlineHover, colors.kasirHover],
                        borderColor: '#fffdf9',
                        borderWidth: 3,
                        hoverOffset: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '64%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#493323',
                            titleColor: '#fffdf9',
                            bodyColor: '#f8f1e7',
                            padding: 12,
                            cornerRadius: 6,
                            callbacks: {
                                label(ctx) {
                                    const dataArr = ctx.dataset.data || [];
                                    const total = dataArr.reduce((acc, v) => acc + Number(v || 0), 0);
                                    const val = Number(ctx.parsed || 0);
                                    const pct = total > 0 ? ((val / total) * 100).toFixed(1) : '0.0';
                                    const valueText = currentMetric === 'revenue'
                                        ? formatRupiah(val)
                                        : val.toLocaleString('id-ID') + ' pembeli';
                                    return ' ' + ctx.label + ': ' + valueText + ' (' + pct + '%)';
                                },
                            },
                        },
                    },
                },
            });
        }

        const toggleButtons = document.querySelectorAll('.chart-toggle-group .pill-btn');
        const monthlySubtitle = document.getElementById('monthlyChartSubtitle');
        const sourceSubtitle = document.getElementById('sourceChartSubtitle');

        toggleButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextMetric = btn.dataset.metric;
                if (nextMetric === currentMetric) return;
                currentMetric = nextMetric;

                toggleButtons.forEach((b) => {
                    const active = b.dataset.metric === currentMetric;
                    b.classList.toggle('active', active);
                    b.setAttribute('aria-selected', active ? 'true' : 'false');
                });

                monthlyChart.data.datasets = getMonthlyDatasets(currentMetric);
                monthlyChart.update();

                if (sourceChart) {
                    sourceChart.data.datasets[0].data = currentMetric === 'revenue'
                        ? [reportPayload.summary.onlineRevenue, reportPayload.summary.kasirRevenue]
                        : [reportPayload.summary.onlineCount, reportPayload.summary.kasirCount];
                    sourceChart.update();
                }

                if (currentMetric === 'revenue') {
                    monthlySubtitle.textContent = 'Perbandingan pendapatan bulanan pembeli website dan pembeli di tempat (Rp).';
                    sourceSubtitle.textContent = 'Proporsi pendapatan Website vs Di Tempat.';
                } else {
                    monthlySubtitle.textContent = 'Perbandingan jumlah transaksi pembeli website dan pembeli di tempat per bulan.';
                    sourceSubtitle.textContent = 'Proporsi jumlah pembeli Website vs Di Tempat.';
                }
            });
        });
    }
</script>

<?php require __DIR__ . '/partials/layout_end.php'; ?>

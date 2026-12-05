<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Kingdom;
use App\Models\Order;
use App\Models\Salary;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AuditExportService
{
    private const TZ = 'Asia/Jakarta';

    /**
     * Kumpulkan seluruh data audit (Operator & Admin) untuk tampilan panel admin & export CSV/Excel.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     logs: \Illuminate\Database\Eloquent\Collection<int, ActivityLog>,
     *     users: \Illuminate\Database\Eloquent\Collection<int, User>,
     *     userSummary: list<array<string, mixed>>,
     *     kdStats: Collection<int, \stdClass>,
     *     characters: Collection<int, \stdClass>,
     *     kingdoms: \Illuminate\Database\Eloquent\Collection<int, Kingdom>,
     *     salaries: \Illuminate\Database\Eloquent\Collection<int, Salary>,
     *     orders: \Illuminate\Database\Eloquent\Collection<int, Order>
     * }
     */
    public function collectAuditData(array $filters = []): array
    {
        $fromDate = ! empty($filters['from']) ? trim((string) $filters['from']) : null;
        $toDate = ! empty($filters['to']) ? trim((string) $filters['to']) : null;
        $actorFilter = ! empty($filters['actor']) && $filters['actor'] !== 'ALL' ? trim((string) $filters['actor']) : null;
        $categoryFilter = ! empty($filters['category']) && $filters['category'] !== 'ALL' ? trim((string) $filters['category']) : null;
        $onlyAnomaly = ! empty($filters['only_anomaly']);

        $fromUtc = null;
        $toUtc = null;
        if ($fromDate) {
            try {
                $fromUtc = Carbon::parse($fromDate, self::TZ)->startOfDay()->setTimezone(config('app.timezone', 'UTC'));
            } catch (\Throwable $e) {
            }
        }
        if ($toDate) {
            try {
                $toUtc = Carbon::parse($toDate, self::TZ)->endOfDay()->setTimezone(config('app.timezone', 'UTC'));
            } catch (\Throwable $e) {
            }
        }

        // 1. Log Aktivitas Kronologis
        $logQuery = ActivityLog::query()->orderByDesc('created_at')->orderByDesc('id');
        if ($fromUtc) {
            $logQuery->where('created_at', '>=', $fromUtc);
        }
        if ($toUtc) {
            $logQuery->where('created_at', '<=', $toUtc);
        }
        if ($actorFilter) {
            $logQuery->where(function ($q) use ($actorFilter) {
                $q->where('actor_name', $actorFilter)
                    ->orWhere('credited_worker', $actorFilter);
            });
        }
        if ($categoryFilter) {
            $logQuery->where('category', $categoryFilter);
        }
        if ($onlyAnomaly) {
            $logQuery->whereNotNull('anomaly_flag')->where('anomaly_flag', '!=', '');
        }
        $logs = $logQuery->get();

        // 2. Data master users (Operator + Admin) dari cache request-scoped
        $users = User::allCached();

        // 3. Raw DB KD stats & Characters (tanpa filter accessor agar sisa data admin pun terlihat!)
        $kdStats = DB::table('kd_farmer_stats')
            ->orderBy('kd_number')
            ->orderBy('worker_name')
            ->get();

        $characters = DB::table('characters')
            ->leftJoin('game_accounts', 'characters.game_account_id', '=', 'game_accounts.id')
            ->select(
                'characters.id',
                'characters.kd_number',
                'characters.ign',
                'characters.status',
                'characters.farm_count',
                'characters.farmer_stats',
                'characters.last_farmed_by',
                'characters.last_farmed_at',
                'game_accounts.email as account_email'
            )
            ->orderBy('characters.kd_number')
            ->orderBy('characters.id')
            ->get();

        // Hitung raw macul per worker dari characters.farmer_stats JSON
        $rawCharTotalsByWorker = [];
        foreach ($characters as $c) {
            $decoded = is_string($c->farmer_stats) ? json_decode($c->farmer_stats, true) : $c->farmer_stats;
            if (is_array($decoded)) {
                foreach ($decoded as $wName => $cnt) {
                    $rawCharTotalsByWorker[$wName] = ($rawCharTotalsByWorker[$wName] ?? 0) + (int) $cnt;
                }
            }
        }

        // 4. Gaji & Order & Kingdom
        $salaryQuery = Salary::query()->orderByDesc('date')->orderByDesc('id');
        if ($fromDate) {
            $salaryQuery->whereDate('date', '>=', $fromDate);
        }
        if ($toDate) {
            $salaryQuery->whereDate('date', '<=', $toDate);
        }
        if ($actorFilter) {
            $salaryQuery->where('worker_name', $actorFilter);
        }
        $salaries = $salaryQuery->get();

        $orderQuery = Order::query()->orderByDesc('created_at');
        if ($fromUtc) {
            $orderQuery->where('created_at', '>=', $fromUtc);
        }
        if ($toUtc) {
            $orderQuery->where('created_at', '<=', $toUtc);
        }
        $orders = $orderQuery->get();

        $kingdoms = Kingdom::orderBy('kd_number')->get();

        // 5. Bangun ringkasan semua orang (Operator & Admin)
        $allPersonNames = collect($users->pluck('name'))
            ->merge($logs->pluck('actor_name'))
            ->merge($logs->pluck('credited_worker')->filter())
            ->merge($kdStats->pluck('worker_name'))
            ->merge($salaries->pluck('worker_name'))
            ->merge(array_keys($rawCharTotalsByWorker))
            ->filter()
            ->unique()
            ->values();

        $usersByName = $users->keyBy('name');
        if (! $actorFilter && ! $categoryFilter && ! $onlyAnomaly) {
            $allLogsPeriod = $logs;
        } else {
            $logsForSummaryQuery = ActivityLog::query();
            if ($fromUtc) {
                $logsForSummaryQuery->where('created_at', '>=', $fromUtc);
            }
            if ($toUtc) {
                $logsForSummaryQuery->where('created_at', '<=', $toUtc);
            }
            $allLogsPeriod = $logsForSummaryQuery->get();
        }

        $userSummary = [];
        foreach ($allPersonNames as $person) {
            $userObj = $usersByName->get($person);
            $role = $userObj ? ($userObj->isAdmin() ? 'Admin' : 'Operator') : 'Historis / Non-User';

            $actorLogs = $allLogsPeriod->where('actor_name', $person);
            $panenCount = $actorLogs->whereIn('action', ['panen_char', 'panen_bulk_akun', 'panen_serentak_kd'])->count();
            $resetCdCount = $actorLogs->whereIn('action', ['get_ready_kd', 'get_ready_char', 'reset_cooldown_char'])->count();
            $adjustCount = $actorLogs->whereIn('action', ['adjust_kd_log', 'adjust_char_log', 'admin_adjust_char'])->count();
            $deleteCount = $actorLogs->filter(fn ($l) => str_starts_with((string) $l->action, 'hapus_'))->count();
            $anomalyCount = $actorLogs->filter(fn ($l) => ! empty($l->anomaly_flag))->count();
            $lastLog = $actorLogs->sortByDesc('id')->first();

            $kdStatSum = (int) $kdStats->where('worker_name', $person)->sum('farm_count');
            $rawCharSum = (int) ($rawCharTotalsByWorker[$person] ?? 0);
            $salarySum = (float) $salaries->where('worker_name', $person)->sum('amount');

            $userSummary[] = [
                'name' => $person,
                'role' => $role,
                'email' => $userObj ? $userObj->email : '-',
                'total_actions' => $actorLogs->count(),
                'panen_actions' => $panenCount,
                'reset_cd_actions' => $resetCdCount,
                'adjust_actions' => $adjustCount,
                'delete_actions' => $deleteCount,
                'anomaly_actions' => $anomalyCount,
                'kd_stat_total' => $kdStatSum,
                'char_stat_raw_total' => $rawCharSum,
                'salary_total' => $salarySum,
                'last_activity' => $lastLog ? $this->fmtWib($lastLog->created_at) : '-',
            ];
        }

        usort($userSummary, function ($a, $b) {
            $roleCmp = ($b['role'] === 'Admin') <=> ($a['role'] === 'Admin');
            if ($roleCmp !== 0) {
                return $roleCmp;
            }

            return [$b['total_actions'], $b['kd_stat_total']] <=> [$a['total_actions'], $a['kd_stat_total']];
        });

        return [
            'logs' => $logs,
            'users' => $users,
            'userSummary' => $userSummary,
            'kdStats' => $kdStats,
            'characters' => $characters,
            'kingdoms' => $kingdoms,
            'salaries' => $salaries,
            'orders' => $orders,
        ];
    }

    /**
     * Siapkan array dataset terstruktur untuk export CSV maupun multi-sheet Excel (.xlsx).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array{title: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>
     */
    public function buildDatasets(array $data): array
    {
        $logHeaders = [
            'ID Log', 'Waktu (WIB)', 'Pelaku Login', 'Role', 'Atas Nama (Worker)',
            'Kategori', 'Aksi', 'KD', 'Target', 'Ringkasan Aktivitas',
            'Detail Perubahan', 'Indikasi / Flag Anomali', 'IP Address',
        ];
        $logRows = [];
        foreach ($data['logs'] as $log) {
            $detailStr = '';
            if (! empty($log->details) && is_array($log->details)) {
                $parts = [];
                foreach ($log->details as $k => $v) {
                    $val = is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (is_bool($v) ? ($v ? 'Ya' : 'Tidak') : (string) $v);
                    $parts[] = "{$k}: {$val}";
                }
                $detailStr = implode(' | ', $parts);
            }
            $logRows[] = [
                (int) $log->id,
                $this->fmtWib($log->created_at),
                $log->actor_name,
                $log->actor_role,
                $log->credited_worker ?: '-',
                $log->category,
                $log->action,
                $log->kd_number !== null ? (int) $log->kd_number : '-',
                $log->target ?: '-',
                $log->summary,
                $detailStr ?: '-',
                $log->anomaly_flag ?: '-',
                $log->ip_address ?: '-',
            ];
        }

        $summaryHeaders = [
            'Nama', 'Role', 'Email Login', 'Total Aktivitas (Log)', 'Aksi Panen',
            'Reset Cooldown (Get Ready)', 'Adjust Manual (+/-)', 'Hapus Data',
            'Total Flag Anomali', 'Total Macul KD (DB)', 'Total Macul Char Raw (DB)',
            'Total Gaji (Rp)', 'Aktivitas Terakhir (WIB)',
        ];
        $summaryRows = array_map(fn ($u) => [
            $u['name'],
            $u['role'],
            $u['email'],
            (int) $u['total_actions'],
            (int) $u['panen_actions'],
            (int) $u['reset_cd_actions'],
            (int) $u['adjust_actions'],
            (int) $u['delete_actions'],
            (int) $u['anomaly_actions'],
            (int) $u['kd_stat_total'],
            (int) $u['char_stat_raw_total'],
            (float) $u['salary_total'],
            $u['last_activity'],
        ], $data['userSummary']);

        $kdStatHeaders = ['KD', 'Nama Pekerja / Operator', 'Jumlah Macul KD', 'Terakhir Macul (WIB)'];
        $kdStatRows = [];
        foreach ($data['kdStats'] as $s) {
            $kdStatRows[] = [
                (int) $s->kd_number,
                $s->worker_name,
                (int) $s->farm_count,
                $this->fmtWib($s->last_farmed_at),
            ];
        }

        $charHeaders = [
            'ID Char', 'KD', 'Email Akun', 'IGN Karakter', 'Status',
            'Total Macul Char', 'Rincian Per Operator (Raw DB)',
            'Terakhir Dimacul Oleh', 'Terakhir Dimacul (WIB)',
        ];
        $charRows = [];
        foreach ($data['characters'] as $c) {
            $decoded = is_string($c->farmer_stats) ? json_decode($c->farmer_stats, true) : $c->farmer_stats;
            $breakdown = '-';
            if (is_array($decoded) && ! empty($decoded)) {
                $items = [];
                foreach ($decoded as $k => $v) {
                    $items[] = "{$k}: {$v}x";
                }
                $breakdown = implode(', ', $items);
            }
            $charRows[] = [
                (int) $c->id,
                (int) $c->kd_number,
                $c->account_email ?: '-',
                $c->ign,
                $c->status ?: '-',
                (int) $c->farm_count,
                $breakdown,
                $c->last_farmed_by ?: '-',
                $this->fmtWib($c->last_farmed_at),
            ];
        }

        $kingdomHeaders = [
            'KD', 'Siklus Jeda (Jam)', 'Food (M)', 'Wood (M)', 'Stone (M)', 'Gold (M)',
            'Dikunci Oleh', 'Waktu Kunci (WIB)', 'Terakhir Dibalas Oleh', 'Waktu Balas (WIB)',
        ];
        $kingdomRows = [];
        foreach ($data['kingdoms'] as $k) {
            $kingdomRows[] = [
                (int) $k->kd_number,
                (float) ($k->cooldown_hours ?? 4),
                (float) $k->food,
                (float) $k->wood,
                (float) $k->stone,
                (float) $k->gold,
                $k->locked_by ?: '-',
                $this->fmtWib($k->locked_at),
                $k->replied_by ?: '-',
                $this->fmtWib($k->replied_at),
            ];
        }

        $salaryHeaders = ['ID', 'Tanggal', 'Operator', 'Nominal (Rp)', 'Catatan', 'Diinput Pada (WIB)'];
        $salaryRows = [];
        foreach ($data['salaries'] as $sal) {
            $salaryRows[] = [
                (int) $sal->id,
                $sal->date ? Carbon::parse($sal->date)->format('Y-m-d') : '-',
                $sal->worker_name,
                (float) $sal->amount,
                $sal->notes ?: '-',
                $this->fmtWib($sal->created_at),
            ];
        }

        $orderHeaders = [
            'ID', 'Waktu Order (WIB)', 'Pembeli', 'KD', 'Tipe RSS',
            'Diminta (M)', 'Kirim Kotor (M)', 'Pajak (%)', 'Tagihan (Rp)', 'Status',
        ];
        $orderRows = [];
        foreach ($data['orders'] as $o) {
            $orderRows[] = [
                (int) $o->id,
                $this->fmtWib($o->created_at),
                $o->buyer_name,
                (int) $o->kd_number,
                strtoupper((string) $o->rss_type),
                (float) $o->amount_requested,
                (float) $o->amount_to_send,
                (float) $o->tax_percentage,
                (float) $o->total_price,
                $o->status,
            ];
        }

        return [
            'activity' => ['title' => 'Log Aktivitas', 'headers' => $logHeaders, 'rows' => $logRows],
            'summary' => ['title' => 'Ringkasan Semua Orang', 'headers' => $summaryHeaders, 'rows' => $summaryRows],
            'kd_stats' => ['title' => 'Rekap Macul KD', 'headers' => $kdStatHeaders, 'rows' => $kdStatRows],
            'characters' => ['title' => 'Detail Karakter', 'headers' => $charHeaders, 'rows' => $charRows],
            'kingdoms' => ['title' => 'Stok & Status KD', 'headers' => $kingdomHeaders, 'rows' => $kingdomRows],
            'salaries' => ['title' => 'Catatan Gaji', 'headers' => $salaryHeaders, 'rows' => $salaryRows],
            'orders' => ['title' => 'Order Kas', 'headers' => $orderHeaders, 'rows' => $orderRows],
        ];
    }

    /**
     * Render dataset menjadi UTF-8 BOM CSV aman (terhindar dari CSV formula injection).
     *
     * @param  array<string, array{title: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $datasets
     */
    public function toCsv(array $datasets, string $datasetKey = 'activity'): string
    {
        $fp = fopen('php://temp', 'r+');
        if ($fp === false) {
            throw new \RuntimeException('Gagal membuka stream CSV sementara.');
        }
        fwrite($fp, "\xEF\xBB\xBF");

        if ($datasetKey === 'all') {
            $first = true;
            foreach ($datasets as $sheet) {
                if (! $first) {
                    fputcsv($fp, []);
                }
                $first = false;
                fputcsv($fp, ['=== '.strtoupper($sheet['title']).' ===']);
                fputcsv($fp, array_map([$this, 'sanitizeCsvCell'], $sheet['headers']));
                foreach ($sheet['rows'] as $row) {
                    fputcsv($fp, array_map([$this, 'sanitizeCsvCell'], $row));
                }
            }
        } else {
            $sheet = $datasets[$datasetKey] ?? $datasets['activity'];
            fputcsv($fp, array_map([$this, 'sanitizeCsvCell'], $sheet['headers']));
            foreach ($sheet['rows'] as $row) {
                fputcsv($fp, array_map([$this, 'sanitizeCsvCell'], $row));
            }
        }

        rewind($fp);
        $csv = stream_get_contents($fp) ?: '';
        fclose($fp);

        return $csv;
    }

    /**
     * Render seluruh datasets menjadi file Excel asli Multi-Sheet (.xlsx OOXML).
     *
     * @param  array<string, array{title: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $datasets
     */
    public function toXlsx(array $datasets): string
    {
        $sheets = array_values($datasets);
        $files = [];

        $sheetOverrides = '';
        $workbookSheets = '';
        $workbookRels = '';

        foreach ($sheets as $index => $sheet) {
            $sheetNum = $index + 1;
            $sheetName = $this->sanitizeSheetName($sheet['title']);
            $rId = 'rId'.$sheetNum;

            $sheetOverrides .= '<Override PartName="/xl/worksheets/sheet'.$sheetNum.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="'.$this->xmlEscape($sheetName).'" sheetId="'.$sheetNum.'" r:id="'.$rId.'"/>';
            $workbookRels .= '<Relationship Id="'.$rId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$sheetNum.'.xml"/>';

            $files['xl/worksheets/sheet'.$sheetNum.'.xml'] = $this->buildWorksheetXml($sheet['headers'], $sheet['rows']);
        }

        $stylesRId = 'rId'.(count($sheets) + 1);
        $workbookRels .= '<Relationship Id="'.$stylesRId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        $files['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$sheetOverrides
            .'</Types>';

        $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$workbookSheets.'</sheets>'
            .'</workbook>';

        $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$workbookRels
            .'</Relationships>';

        $files['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE9EFF7"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'</cellXfs>'
            .'</styleSheet>';

        return $this->packZip($files);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function buildWorksheetXml(array $headers, array $rows): string
    {
        $colCount = count($headers);
        $colWidths = array_map(fn ($h) => max(12, min(46, mb_strlen((string) $h) + 5)), $headers);

        foreach ($rows as $row) {
            for ($c = 0; $c < $colCount; $c++) {
                $len = mb_strlen((string) ($row[$c] ?? ''));
                if ($len + 4 > $colWidths[$c]) {
                    $colWidths[$c] = min(52, $len + 4);
                }
            }
        }

        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $w) {
            $n = $idx + 1;
            $colsXml .= '<col min="'.$n.'" max="'.$n.'" width="'.$w.'" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';
        $sheetData .= $this->buildXmlRow(1, $headers, true);
        $rowNum = 2;
        foreach ($rows as $row) {
            $sheetData .= $this->buildXmlRow($rowNum++, $row, false);
        }
        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .$colsXml
            .$sheetData
            .'</worksheet>';
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function buildXmlRow(int $rowNum, array $values, bool $isHeader): string
    {
        $xml = '<row r="'.$rowNum.'">';
        $styleAttr = $isHeader ? ' s="1"' : '';

        $colIdx = 0;
        foreach ($values as $val) {
            $ref = $this->colLetter($colIdx++).$rowNum;
            if (! $isHeader && (is_int($val) || is_float($val))) {
                $xml .= '<c r="'.$ref.'" t="n"><v>'.$val.'</v></c>';
            } else {
                $str = $this->xmlEscape((string) $val);
                $xml .= '<c r="'.$ref.'"'.$styleAttr.' t="inlineStr"><is><t>'.$str.'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)).$letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    private function sanitizeSheetName(string $name): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name);

        return mb_substr(trim($clean) ?: 'Sheet', 0, 31);
    }

    private function xmlEscape(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value) ?? $value;

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function sanitizeCsvCell(mixed $value): mixed
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        $str = (string) $value;
        if ($str !== '' && preg_match('/^[=+@\t\r]/', $str)) {
            return "'".$str;
        }

        return $str;
    }

    private function fmtWib(mixed $dt): string
    {
        if (! $dt) {
            return '-';
        }
        try {
            return Carbon::parse($dt)->setTimezone(self::TZ)->format('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            return (string) $dt;
        }
    }

    /**
     * Kemas ZIP (pakai ZipArchive jika tersedia, fallback ke pure-PHP deflate ZIP bila tidak ada ext-zip).
     *
     * @param  array<string, string>  $files
     */
    private function packZip(array $files): string
    {
        if (class_exists(\ZipArchive::class)) {
            $tmp = tempnam(sys_get_temp_dir(), 'rok_xlsx_');
            $zip = new \ZipArchive;
            if ($zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) === true) {
                foreach ($files as $path => $content) {
                    $zip->addFromString($path, $content);
                }
                $zip->close();
                $bin = file_get_contents($tmp) ?: '';
                @unlink($tmp);

                return $bin;
            }
            @unlink($tmp);
        }

        // Pure-PHP ZIP fallback
        $data = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($files as $name => $content) {
            $uncLen = strlen($content);
            $crc = crc32($content);
            $deflated = function_exists('gzdeflate') ? gzdeflate($content) : false;
            $compressed = is_string($deflated) ? $deflated : $content;
            $method = is_string($deflated) ? 8 : 0;
            $cLen = strlen($compressed);
            $nameLen = strlen($name);

            $localHeader = pack('VvvvvvVVVvv', 0x04034B50, 20, 0, $method, 0, 0, $crc, $cLen, $uncLen, $nameLen, 0).$name;
            $data .= $localHeader.$compressed;

            $centralDir .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, $method, 0, 0, $crc, $cLen, $uncLen, $nameLen, 0, 0, 0, 0, 32, $offset).$name;
            $offset = strlen($data);
            $count++;
        }

        $cdSize = strlen($centralDir);
        $eocd = pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, $cdSize, $offset, 0);

        return $data.$centralDir.$eocd;
    }
}

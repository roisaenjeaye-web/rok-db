<?php

namespace App\Services;

class RssCalculatorService
{
    public const RES_KEYS = ['food', 'wood', 'stone', 'gold'];

    /**
     * Evaluasi ekspresi matematika secara aman tanpa eval() (mendukung +, -, *, /, tanda kurung, koma desimal, & spasi).
     */
    public function parseMathExpression(?string $str): float
    {
        if ($str === null || trim($str) === '') {
            return 0.0;
        }

        $clean = trim($str);
        $clean = ltrim($clean, '= ');
        $clean = str_replace(',', '.', $clean);
        $clean = preg_replace('/m$/i', '', trim($clean));
        $clean = preg_replace('/\s+/', '', $clean);
        $clean = preg_replace('/[^0-9\+\-\*\/\.()]/', '', $clean);
        $clean = preg_replace('/[\+\-\*\/]+$/', '', $clean);

        if ($clean === '') {
            return 0.0;
        }
        if (is_numeric($clean)) {
            return max(0.0, (float) $clean);
        }

        $tokens = [];
        $len = strlen($clean);
        $i = 0;
        while ($i < $len) {
            $ch = $clean[$i];
            if (ctype_digit($ch) || $ch === '.') {
                $numStr = '';
                while ($i < $len && (ctype_digit($clean[$i]) || $clean[$i] === '.')) {
                    $numStr .= $clean[$i];
                    $i++;
                }
                if (! is_numeric($numStr)) {
                    return 0.0;
                }
                $tokens[] = (float) $numStr;

                continue;
            }
            if (in_array($ch, ['+', '-', '*', '/', '(', ')'], true)) {
                $tokens[] = $ch;
                $i++;

                continue;
            }
            $i++;
        }

        if (empty($tokens)) {
            return 0.0;
        }

        $pos = 0;
        $val = $this->evalExpr($tokens, $pos);

        return max(0.0, round((float) $val, 4));
    }

    /**
     * @param  list<string|float|int>  $tokens
     */
    private function evalExpr(array $tokens, int &$pos): float
    {
        $left = $this->evalTerm($tokens, $pos);
        while ($pos < count($tokens) && ($tokens[$pos] === '+' || $tokens[$pos] === '-')) {
            $op = $tokens[$pos++];
            $right = $this->evalTerm($tokens, $pos);
            $left = ($op === '+') ? ($left + $right) : ($left - $right);
        }

        return $left;
    }

    /**
     * @param  list<string|float|int>  $tokens
     */
    private function evalTerm(array $tokens, int &$pos): float
    {
        $left = $this->evalFactor($tokens, $pos);
        while ($pos < count($tokens) && ($tokens[$pos] === '*' || $tokens[$pos] === '/')) {
            $op = $tokens[$pos++];
            $right = $this->evalFactor($tokens, $pos);
            if ($op === '*') {
                $left *= $right;
            } else {
                $left = ($right != 0.0) ? ($left / $right) : 0.0;
            }
        }

        return $left;
    }

    /**
     * @param  list<string|float|int>  $tokens
     */
    private function evalFactor(array $tokens, int &$pos): float
    {
        if ($pos >= count($tokens)) {
            return 0.0;
        }
        $tok = $tokens[$pos];
        if ($tok === '+') {
            $pos++;

            return $this->evalFactor($tokens, $pos);
        }
        if ($tok === '-') {
            $pos++;

            return -$this->evalFactor($tokens, $pos);
        }
        if ($tok === '(') {
            $pos++;
            $val = $this->evalExpr($tokens, $pos);
            if ($pos < count($tokens) && $tokens[$pos] === ')') {
                $pos++;
            }

            return $val;
        }
        if (is_float($tok) || is_int($tok)) {
            $pos++;

            return (float) $tok;
        }

        return 0.0;
    }

    /**
     * Hitung F, W, S, G lengkap (gross, pajak, net, harga) beserta ringkasan order.
     *
     * @param  array<string, mixed>  $rawInputs
     * @return array<string, mixed>
     */
    public function computeTotals(array $rawInputs, string $mode = 'deduct_tax', float $taxPercentage = 8.0, float $pricePerM = 0.0): array
    {
        $taxPercentage = max(0.0, min(99.9, $taxPercentage));
        $taxDecimal = $taxPercentage / 100;
        $pricePerM = max(0.0, $pricePerM);

        $results = [];
        $totalGross = 0.0;
        $totalNet = 0.0;
        $totalTax = 0.0;
        $breakdownGross = [];
        $breakdownNet = [];
        $nonZeroKeys = [];

        foreach (self::RES_KEYS as $key) {
            $raw = (string) ($rawInputs[$key] ?? '');
            $amount = $this->parseMathExpression($raw);

            if ($mode === 'deduct_tax') {
                $gross = round($amount, 2);
                $taxVal = round($gross * $taxDecimal, 2);
                $net = round($gross - $taxVal, 2);
            } else {
                $net = round($amount, 2);
                $gross = $taxDecimal >= 1.0 ? $net : round($net / (1 - $taxDecimal), 2);
                $taxVal = round($gross - $net, 2);
            }

            $priceSubtotal = round($net * $pricePerM, 0);

            $results[$key] = [
                'raw' => trim($raw),
                'input' => $amount,
                'gross' => $gross,
                'tax' => $taxVal,
                'net' => $net,
                'subtotal_price' => $priceSubtotal,
            ];

            $breakdownGross[$key] = $gross;
            $breakdownNet[$key] = $net;

            if ($amount > 0) {
                $nonZeroKeys[] = $key;
            }

            $totalGross += $gross;
            $totalNet += $net;
            $totalTax += $taxVal;
        }

        $rssTypeLabel = 'Paket FWSG';
        if (count($nonZeroKeys) === 1) {
            $rssTypeLabel = ucfirst($nonZeroKeys[0]);
        } elseif (! empty($nonZeroKeys)) {
            $shortMap = ['food' => 'F', 'wood' => 'W', 'stone' => 'S', 'gold' => 'G'];
            $parts = [];
            foreach (self::RES_KEYS as $k) {
                if ($breakdownGross[$k] > 0) {
                    $parts[] = $shortMap[$k].':'.$this->fmtNum($breakdownGross[$k]);
                }
            }
            $rssTypeLabel = implode(' ', $parts);
        }

        return [
            'mode' => $mode,
            'tax' => $taxPercentage,
            'price_per_m' => $pricePerM,
            'results' => $results,
            'breakdown_gross' => $breakdownGross,
            'breakdown_net' => $breakdownNet,
            'total_gross' => round($totalGross, 2),
            'total_tax' => round($totalTax, 2),
            'total_net' => round($totalNet, 2),
            'total_price' => round($totalNet * $pricePerM, 0),
            'rss_type_label' => $rssTypeLabel,
        ];
    }

    /**
     * Parse pesan WhatsApp berformat:
     *   [kirim|order|stok] [kd] [pembeli] [pajak X%] [harga X] [bersih]
     *   f 2+2+3+5+6+8+9
     *   w 2 +4
     *   s 1+3
     *   g 3+5
     * Mengembalikan null jika pesan bukan blok hitung/kirim RSS.
     *
     * @return array<string, mixed>|null
     */
    public function parseWhatsAppRssMessage(string $message): ?array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($message)) ?: [];
        $rawInputs = ['food' => '', 'wood' => '', 'stone' => '', 'gold' => ''];
        $matchedRssLines = 0;
        $hasArithmeticOrMultiLine = false;
        $headerLines = [];
        $proseLines = [];

        $aliasMap = [
            'f' => 'food', 'food' => 'food',
            'w' => 'wood', 'wood' => 'wood',
            's' => 'stone', 'stone' => 'stone',
            'g' => 'gold', 'gold' => 'gold',
        ];

        // Cek apakah satu baris tunggal mengandung beberapa item inline, misal: "f 10+5 w 2+4 s 1+3 g 3+5"
        $normalizedLines = [];
        foreach ($lines as $ln) {
            $trimLn = trim($ln);
            if ($trimLn === '') {
                continue;
            }

            // Jika dalam 1 baris ada > 1 pasangan f/w/s/g angka, pecah ke per-baris
            $inlineSplit = preg_replace('/\s+(?=(?:f|food|w|wood|s|stone|g|gold)\s*[:=]?\s*\d)/i', "\n", $trimLn);
            foreach (explode("\n", $inlineSplit) as $sub) {
                $sub = trim($sub);
                if ($sub !== '') {
                    $normalizedLines[] = $sub;
                }
            }
        }

        foreach ($normalizedLines as $line) {
            // Baris RSS murni: f 2+2+3, w 2 +4, s 1+3, g 3+5, food: 10m+20m (harus dipisah operator bila > 1 angka)
            if (preg_match('/^(f|food|w|wood|s|stone|g|gold)\s*[:=]?\s*([0-9]+(?:[.,][0-9]+)?\s*m?(?:\s*[\+\-\*\/]\s*[0-9]+(?:[.,][0-9]+)?\s*m?)*)$/i', $line, $m)) {
                $key = $aliasMap[strtolower($m[1])];
                $expr = trim(preg_replace('/\s*m\b/i', '', $m[2]));
                $rawInputs[$key] = $rawInputs[$key] === '' ? $expr : ($rawInputs[$key].' + '.$expr);
                $matchedRssLines++;
                if (preg_match('/[\+\-\*\/]/', $expr)) {
                    $hasArithmeticOrMultiLine = true;
                }

                continue;
            }

            // Baris header / opsi yang dikenal (kirim, order, stok/masuk, hitung, pajak/tp, harga, bersih)
            if (preg_match('/^[!\/]?(?:kirim(?:\s*rss)?|order|catat\s*order|stok|masuk|tambah\s*stok|hitung|cek\s*rss|pajak|tp|tax|harga|rate|bersih|net|mode)\b/i', $line)
                || preg_match('/^(?:kd\s*#?|#)\d{3,5}\b/i', $line)) {
                $headerLines[] = $line;

                continue;
            }

            $proseLines[] = $line;
        }

        if ($matchedRssLines === 0 || ! empty($proseLines)) {
            return null;
        }

        $headerAll = trim(implode(' ', $headerLines));

        // Guard anti-false-positive jika cuma 1 baris tanpa header dan tanpa tanda hitung (misal "f 1")
        if ($matchedRssLines === 1 && empty($headerLines) && ! $hasArithmeticOrMultiLine) {
            return null;
        }

        // Parse opsi dari header lines
        $intent = 'calc';
        if (preg_match('/^[!\/]?(?:kirim(?:\s*rss)?)\b/i', $headerAll)) {
            $intent = 'kirim';
        } elseif (preg_match('/\b(?:kirim\s*rss|kirim)\b/i', $headerAll)) {
            $intent = 'kirim';
        } elseif (preg_match('/\b(?:order|catat\s*order)\b/i', $headerAll)) {
            $intent = 'order';
        } elseif (preg_match('/\b(?:stok|masuk|tambah\s*stok)\b/i', $headerAll)) {
            $intent = 'stok';
        }

        $mode = preg_match('/\b(?:bersih|target\s*bersih|net)\b/i', $headerAll) ? 'target_net' : 'deduct_tax';

        $tax = 8.0;
        if (preg_match('/\b(?:pajak|tp|tax)\s*[:=]?\s*(\d+(?:[.,]\d+)?)\s*%?/i', $headerAll, $tm)) {
            $tax = (float) str_replace(',', '.', $tm[1]);
        }

        $pricePerM = 0.0;
        if (preg_match('/(?:harga|rate|hrg)\s*[:=]?\s*(?:rp\s*)?([\d.,]+)/i', $headerAll, $pm)
            || preg_match('/@\s*(?:rp\s*)?([\d.,]+)/i', $headerAll, $pm)
            || preg_match('/\brp\s*([\d.,]+)/i', $headerAll, $pm)) {
            $numCleaned = str_replace('.', '', $pm[1]);
            $numCleaned = str_replace(',', '.', $numCleaned);
            $pricePerM = (float) $numCleaned;
        }

        $kdNumber = null;
        $tmpHeader = preg_replace('/\b(?:pajak|tp|tax)\s*[:=]?\s*\d+(?:[.,]\d+)?\s*%?/i', ' ', $headerAll);
        $tmpHeader = preg_replace('/(?:harga|rate|hrg)\s*[:=]?\s*(?:rp\s*)?[\d.,]+/i', ' ', $tmpHeader);
        $tmpHeader = preg_replace('/@\s*(?:rp\s*)?[\d.,]+/i', ' ', $tmpHeader);
        $tmpHeader = preg_replace('/\brp\s*[\d.,]+/i', ' ', $tmpHeader);
        if (preg_match('/(?:kd\s*#?|#)?\b(\d{3,5})\b/i', $tmpHeader, $km)) {
            $kdNumber = (int) $km[1];
            $tmpHeader = preg_replace('/(?:kd\s*#?|#)?\b'.$km[1].'\b/i', ' ', $tmpHeader, 1);
        }

        // Sisa teks bersih menjadi nama pembeli (jika ada)
        $buyerCleaned = trim(preg_replace('/\b(?:kirim|rss|order|catat|stok|masuk|tambah|hitung|cek|bersih|target|net|mode|ke|untuk)\b/i', ' ', $tmpHeader));
        $buyerCleaned = trim(ltrim(preg_replace('/\s+/', ' ', $buyerCleaned), '@ '));

        $calc = $this->computeTotals($rawInputs, $mode, $tax, $pricePerM);
        if ($calc['total_gross'] <= 0 && $calc['total_net'] <= 0) {
            return null;
        }

        return [
            'intent' => $intent,
            'kd_number' => $kdNumber,
            'buyer_name' => $buyerCleaned,
            'calc' => $calc,
            'matched_lines' => $matchedRssLines,
        ];
    }

    public function fmtNum(float $num): string
    {
        if (abs($num - round($num)) < 0.001) {
            return number_format($num, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($num, 2, ',', '.'), '0'), ',');
    }
}

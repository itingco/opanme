<?php

namespace App\Services;

use App\Models\StockOpnameCycle;

class CycleVariancePdf
{
    private const PAGE_WIDTH = 842;
    private const PAGE_HEIGHT = 595;
    private const INK = '0.08 0.18 0.27';
    private const TEAL = '0.01 0.40 0.40';
    private const RED = '0.68 0.15 0.12';
    private const GOLD = '0.58 0.32 0.02';
    private const LIGHT = '0.92 0.95 0.97';
    private const WHITE = '1 1 1';

    private array $pages = [];
    private array $links = [];
    private array $counts = ['Kurang'=>0, 'Lebih'=>0, 'Belum diperiksa'=>0, 'Override'=>0];
    private int $y;
    private string $header;
    private string $body = '';
    private string $title;
    private int $number = 0;

    public function start(StockOpnameCycle $cycle, string $scope): void
    {
        $this->box(0, 0, 842, 56, self::INK);
        $this->label(26, 25, 'Selisih stok & riwayat scan', 470, 16, true, self::WHITE);
        $this->label(26, 43, $cycle->cycle_no.'   /   '.$cycle->status.'   /   Mulai '.$this->date($cycle->started_at), 405, 9, false, self::WHITE);
        $this->label(645, 24, 'STOCK OPNAME    /    AUDIT', 175, 10, true, self::WHITE);
        $this->label(645, 43, 'Dicetak '.now()->format('d/m/Y H:i:s'), 175, 9, false, self::WHITE);
        $this->label(26, 73, $scope, 790, 10, true, self::TEAL);
        $this->header = $this->body;
        $this->body = '';
        $this->y = 151;
    }

    public function item(object $r, array $scans): void
    {
        $pending = !$scans && $r->override_qty === null;
        $status = $pending ? 'Belum diperiksa' : ($r->variance < 0 ? 'Kurang' : 'Lebih');
        $color = $pending ? self::GOLD : ($r->variance < 0 ? self::RED : self::TEAL);
        $this->counts[$status]++;
        $this->counts['Override'] += (int) ($r->override_qty !== null);
        $users = $locations = [];
        foreach ($scans as $s) {
            $users[$s->checker_id] = true;
            $rack = mb_strtoupper(trim((string) $s->location));
            if ($rack !== '' && $rack !== '-') {
                $locations[$rack][$s->checker_id] = true;
            }
        }
        $repeat = array_filter($locations, fn ($ids) => count($ids) > 1);
        $this->title = (++$this->number).'.   '.$r->item_code.'   /   '.$r->warehouse_code
            .($r->row_type === 'NON_SYSTEM' ? '   /   NON-SYSTEM' : '').'     '.$r->item_name;
        if ($this->y + ($scans ? 105 : 62) > 555) {
            $this->nextPage();
        }
        $this->box(26, $this->y, 790, 22, self::INK);
        $this->label(34, $this->y + 15, $this->title, 666, 10, true, self::WHITE);
        $this->box(705, $this->y, 111, 22, $color);
        $this->label(712, $this->y + 15, strtoupper($status), 101, 8, true, self::WHITE);
        $this->y += 22;
        $this->box(26, $this->y, 790, 22, self::LIGHT);
        $values = ['Sistem'=>$r->opening_system_qty, 'Scan'=>$r->physical_qty, 'Override'=>$r->override_qty,
            'Final'=>$r->final_physical_qty, 'Selisih'=>$pending ? null : $r->variance];
        $x = 34;
        foreach ($values as $key => $value) {
            $sign = $key === 'Selisih' && $value > 0 ? '+' : '';
            $this->label($x, $this->y + 15, $key.'   '.$sign.$this->qty($value), 119, 9, true, $key === 'Selisih' ? $color : self::INK);
            $x += 120;
        }
        $this->label(634, $this->y+15, count($scans).' scan  /  '.count($users).' user  /  '.count($locations).' rak', 178, 9);
        $this->y += 22;
        if ($scans) {
            $this->columns();
            $sum = 0;
            foreach ($scans as $i => $s) {
                $sum += (float) $s->physical_qty;
                $input = $this->qty($s->input_qty ?? 1).' '.($s->input_uom_code ?? $s->uom_code ?? '-').' x '.$this->qty($s->ratio_used);
                $this->row([$this->date($s->scanned_at), $s->checker_name ?? '#'.$s->checker_id, $s->location ?? '-',
                    $s->alias_code ?? $r->alias_code ?? '-', $input, $this->qty($s->physical_qty), $this->qty($sum)], $i, $s->photo_url ?? null);
            }
        } else {
            $this->note($pending ? 'Belum ada scan atau override. Stok sistem tidak dihitung sebagai kekurangan.' : 'Tanpa scan. Qty final berasal dari override.', self::GOLD);
        }
        if ($r->override_qty !== null) {
            $this->note('Override   /   '.$this->date($r->override_updated_at).'   /   '.($r->override_by_name ?? '#'.$r->override_updated_by)
                .'   /   '.($r->override_comment ?: '-'), self::TEAL);
        }
        if ($repeat) {
            $this->note('Cek ulang rak yang dipindai beberapa checker: '.implode(', ', array_keys($repeat)).'. Qty tetap dihitung sesuai scan.', self::GOLD);
        }
        $this->y += 12;
    }

    private function columns(): void
    {
        $this->row(['Tanggal & waktu', 'Checker', 'Lokasi / rak', 'Barcode', 'Input x rasio', 'Qty fisik', 'Akumulasi'], -1);
    }

    private function row(array $cells, int $index, ?string $photo = null): void
    {
        $widths = [114, 136, 112, 134, 132, 78, 84];
        if ($photo) {
            $widths[3] -= 33;
        }
        $lines = [];
        foreach ($cells as $k => $value) {
            $lines[] = $this->wrap($value, $widths[$k]-12, 9);
        }
        $height = 7 + 11 * max(array_map('count', $lines));
        if ($index >= 0 && $this->y + $height > 555) {
            $this->nextPage(true);
            $this->columns();
        }
        if ($index % 2 !== 0) {
            $this->box(26, $this->y, 790, $height, $index < 0 ? '0.84 0.91 0.92' : '0.96 0.97 0.98');
        }
        $x = 32;
        foreach ($lines as $k => $parts) {
            foreach ($parts as $j => $part) {
                $this->label($x, $this->y+12+$j*11, $part, $widths[$k]-12, 9, $index < 0 || $k === 6);
            }
            $x += $widths[$k] + ($photo && $k === 3 ? 33 : 0);
        }
        if ($photo) {
            $this->label(492, $this->y+12, 'Foto', 31, 8, true, self::TEAL);
            $bottom = 595 - $this->y - 17;
            $url = str_replace(['\\', '(', ')', "\n", "\r"], ['\\\\', '\\(', '\\)', '', ''], $photo);
            $this->links[count($this->pages)][] = '<< /Type /Annot /Subtype /Link /Rect [490 '.$bottom.' 516 '.($bottom+17)
                .'] /Border [0 0 0] /A << /S /URI /URI ('.$url.') >> >>';
        }
        $this->y += $height;
    }

    private function note(string $text, string $color): void
    {
        foreach ($this->wrap($text, 770, 9) as $line) {
            if ($this->y + 16 > 555) {
                $this->nextPage(true);
            }
            $this->label(34, $this->y+12, $line, 770, 9, true, $color);
            $this->y += 16;
        }
    }

    private function nextPage(bool $continued = false): void
    {
        $this->pages[] = $this->body;
        $this->body = '';
        $this->y = 84;
        if ($continued) {
            $this->label(26, 97, 'Lanjutan   /   '.$this->title, 780, 10, true);
            $this->y = 105;
        }
    }

    public function finish(): string
    {
        if (!$this->number) {
            $this->note('Tidak ada item yang memenuhi filter laporan.', self::TEAL);
        }
        $this->nextPage();
        $x = 26;
        $colors = [self::INK, self::RED, self::TEAL, self::GOLD, self::INK];
        foreach (['Total selisih'=>$this->counts['Kurang']+$this->counts['Lebih']] + $this->counts as $key => $count) {
            $this->box($x, 84, 150, 32, self::LIGHT);
            $this->label($x+7, 104, $key, 102, 9, true);
            $this->label($x+103, 105, (string) $count, 45, 13, true, array_shift($colors));
            $x += 160;
        }
        $this->label(26, 134, 'Hitungan per SKU per gudang. Selisih = fisik final - stok awal. Override menggantikan qty scan. Item belum diperiksa dipisahkan.', 790, 9);
        $this->pages[0] = $this->body.$this->pages[0];
        foreach ($this->pages as $i => $content) {
            $this->body = $this->header.$content;
            $this->box(26, 565, 790, 1, self::LIGHT);
            $this->label(26, 581, 'Qty fisik dan akumulasi dalam satuan terkecil. Akumulasi menunjukkan hasil scan sebelum override.', 650, 8);
            $this->label(710, 581, 'Hal. '.($i+1).' / '.count($this->pages), 105, 9, true);
            $this->pages[$i] = $this->body;
        }
        return $this->buildPdf($this->pages);
    }

    private function qty($v): string
    {
        return $v === null ? '-' : rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ',');
    }

    private function date($v): string
    {
        return $v ? \Carbon\Carbon::parse($v)->format('d/m/Y H:i:s') : '-';
    }

    private function box($x, $top, $w, $h, $color): void
    {
        $this->body .= "$color rg $x ".(595-$top-$h)." $w $h re f\n";
    }

    private function wrap(string $value, int $width, int $size): array
    {
        $lines = [''];
        $i = $used = 0;
        foreach (mb_str_split(trim(preg_replace('/\s+/u', ' ', $value))) as $c) {
            $w = $size * (str_contains('MWmw@%', $c) ? 1 : (str_contains(' .,:/il1-', $c) ? ($c === '1' ? .56 : .34) : (is_numeric($c) ? .56 : .75)));
            if ($used + $w > $width) {
                $lines[++$i] = '';
                $used = 0;
            }
            $lines[$i] .= $c;
            $used += $w;
        }
        return $lines;
    }

    private function label($x, $top, string $value, $width, $size, $bold = false, $color = self::INK): void
    {
        $lines = $this->wrap($value, $width, $size);
        $text = count($lines) > 1 ? mb_substr($lines[0], 0, -3).'...' : $lines[0];
        $text = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        $text = strtr($text, ['\\'=>'\\\\', '('=>'\\(', ')'=>'\\)']);
        $this->body .= "$color rg BT /F".($bold ? 2 : 1)." $size Tf $x ".(595-$top)." Td ($text) Tj ET\n";
    }

    private function buildPdf(array $pageStreams): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /Encoding /WinAnsiEncoding /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /Encoding /WinAnsiEncoding /BaseFont /Helvetica-Bold >>';

        $kids = [];
        $next = 5;
        foreach ($pageStreams as $index => $stream) {
            $pageObject = $next++;
            $contentObject = $next++;
            $kids[] = $pageObject.' 0 R';

            $annotations = [];
            foreach ($this->links[$index] ?? [] as $link) {
                $annotations[] = $next.' 0 R';
                $objects[$next++] = $link;
            }
            $objects[$pageObject] = sprintf(
                '<< /Type /Page /Parent 2 0 R /Annots ['.implode(' ', $annotations).'] /MediaBox [0 0 %.0F %.0F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                self::PAGE_WIDTH,
                self::PAGE_HEIGHT,
                $contentObject
            );
            $objects[$contentObject] = "<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream";
        }

        $objects[2] = '<< /Type /Pages /Count '.count($kids).' /Kids ['.implode(' ', $kids).'] >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];
        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxObject = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxObject + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObject; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size ".($maxObject + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }
}

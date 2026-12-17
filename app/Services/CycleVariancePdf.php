<?php

namespace App\Services;

use App\Models\StockOpnameCycle;

class CycleVariancePdf
{
    private const PAGE_WIDTH = 595;
    private const PAGE_HEIGHT = 842;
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
    private string $group = '';
    private string $groupColor = '';

    public function start(StockOpnameCycle $cycle, string $scope): void
    {
        $this->box(0, 0, 595, 39, self::INK);
        $this->label(26, 17, 'Selisih stok & riwayat scan', 365, 12, true, self::WHITE);
        $this->label(26, 31, $cycle->cycle_no.'   /   '.$cycle->status.'   /   Mulai '.$this->date($cycle->started_at), 365, 8, false, self::WHITE);
        $this->label(405, 17, 'STOCK OPNAME    /    AUDIT', 175, 8, true, self::WHITE);
        $this->label(405, 31, 'Dicetak '.now()->format('d/m/Y H:i:s'), 175, 8, false, self::WHITE);
        $this->label(26, 51, $scope, 543, 8, true, self::TEAL);
        $this->header = $this->body;
        $this->body = '';
        $this->y = 102;
    }

    public function item(object $r, array $scans): void
    {
        $pending = !$scans && $r->override_qty === null;
        $status = $pending ? 'Belum diperiksa' : ($r->variance < 0 ? 'Kurang' : 'Lebih');
        $color = $pending ? self::GOLD : ($r->variance < 0 ? self::RED : self::TEAL);
        $this->number++;
        $this->counts[$status]++;
        $this->counts['Override'] += (int) ($r->override_qty !== null);
        $this->title = ($this->counts[$status]).'.   '.$r->item_code.'   /   '.$r->warehouse_code
            .($r->row_type === 'NON_SYSTEM' ? '   /   NON-SYSTEM' : '').'     '.$r->item_name;
        $titles = $this->wrap($this->title, 423, 8);
        $height = 5 + count($titles) * 10;
        $newGroup = $status !== $this->group;
        if ($this->y + ($newGroup ? 18 : 0) + $height + ($scans ? 43 : 14) > 798) {
            $this->nextPage();
            if (!$newGroup) {
                $this->groupHeading(true);
            }
        }
        if ($newGroup) {
            $this->group = $status;
            $this->groupColor = $color;
            $this->groupHeading(false);
        }
        $this->box(26, $this->y, 543, $height, self::INK);
        foreach ($titles as $i => $line) {
            $this->label(33, $this->y + 10 + 10*$i, $line, 423, 8, true, self::WHITE);
        }
        $this->box(462, $this->y, 107, $height, $color);
        $this->label(470, $this->y + 10, strtoupper($status), 97, 7, true, self::WHITE);
        $this->y += $height;
        $this->box(26, $this->y, 543, 14, self::LIGHT);
        $values = ['Sistem'=>$r->opening_system_qty, 'Scan'=>$r->physical_qty, 'Override'=>$r->override_qty,
            'Final'=>$r->final_physical_qty, 'Selisih'=>$pending ? null : $r->variance];
        $x = 34;
        foreach ($values as $key => $value) {
            $sign = $key === 'Selisih' && $value > 0 ? '+' : '';
            $text = $key.'   '.$sign.$this->qty($value);
            $size = 7;
            while ($size > 5 && count($this->wrap($text, 103, $size)) > 1) {
                $size--;
            }
            $this->label($x, $this->y + 10, $text, 103, $size, true, $key === 'Selisih' ? $color : self::INK);
            $x += 108;
        }
        $this->y += $scans ? 16 : 14;
        if ($scans) {
            $this->columns();
            foreach ($scans as $i => $s) {
                $this->row([$this->date($s->scanned_at), $s->checker_name ?? '#'.$s->checker_id,
                    $s->location ?? '-', $this->qty($s->physical_qty)], $i, $s->photo_url ?? null);
            }
        }
        $this->y += 5;
    }

    private function groupHeading(bool $continued): void
    {
        $title = $this->group === 'Belum diperiksa' ? 'BELUM DIPERIKSA' : 'SELISIH '.strtoupper($this->group);
        $this->box(26, $this->y, 543, 15, self::LIGHT);
        $this->box(26, $this->y, 3, 15, $this->groupColor);
        $this->label(33, $this->y + 10, $title.($continued ? '   /   LANJUTAN' : ''), 530, 8, true, $this->groupColor);
        $this->y += 18;
    }

    private function columns(): void
    {
        $this->row(['Tanggal & waktu', 'Checker', 'Lokasi / rak', 'Qty fisik'], -1);
    }

    private function row(array $cells, int $index, ?string $photo = null): void
    {
        $widths = [131, 146, 143, 91];
        if ($photo) {
            $widths[2] -= 33;
        }
        $lines = [];
        foreach ($cells as $k => $value) {
            $lines[] = $this->wrap($value, $widths[$k]-12, 7);
        }
        $height = 4 + 8 * max(array_map('count', $lines));
        if ($index >= 0 && $this->y + $height > 798) {
            $this->nextPage(true);
            $this->columns();
        }
        if ($index % 2 !== 0) {
            $this->box(46, $this->y, 511, $height, $index < 0 ? '0.87 0.91 0.95' : '0.96 0.97 0.98');
        }
        $x = 52;
        $bottom = self::PAGE_HEIGHT - $this->y - $height;
        $this->body .= "0.55 0.64 0.72 RG 0.5 w 46 $bottom 511 $height re S\n";
        foreach ($lines as $k => $parts) {
            foreach ($parts as $j => $part) {
                $this->label($x, $this->y+9+$j*8, $part, $widths[$k]-12, 7, $index < 0 || $k === 3);
            }
            $x += $widths[$k] + ($photo && $k === 2 ? 33 : 0);
            if ($k < 3) {
                $this->body .= ($x-6)." $bottom m ".($x-6)." ".($bottom+$height)." l S\n";
            }
        }
        if ($photo) {
            $this->label(435, $this->y+9, 'Foto', 31, 7, true, self::TEAL);
            $bottom = 842 - $this->y - 12;
            $url = str_replace(['\\', '(', ')', "\n", "\r"], ['\\\\', '\\(', '\\)', '', ''], $photo);
            $this->links[count($this->pages)][] = '<< /Type /Annot /Subtype /Link /Rect [432 '.$bottom.' 464 '.($bottom+12)
                .'] /Border [0 0 0] /A << /S /URI /URI ('.$url.') >> >>';
        }
        $this->y += $height;
    }

    private function note(string $text, string $color): void
    {
        foreach ($this->wrap($text, 515, 9) as $line) {
            if ($this->y + 16 > 798) {
                $this->nextPage(true);
            }
            $this->label(34, $this->y+12, $line, 515, 9, true, $color);
            $this->y += 16;
        }
    }

    private function nextPage(bool $continued = false): void
    {
        $this->pages[] = $this->body;
        $this->body = '';
        $this->y = 57;
        if ($continued) {
            $this->groupHeading(true);
            $this->label(26, $this->y + 10, 'Lanjutan   /   '.$this->title, 535, 8, true);
            $this->y += 15;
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
            $this->box($x, 57, 103, 26, self::LIGHT);
            $this->label($x+7, 66, $key, 94, 7, true);
            $this->label($x+7, 78, (string) $count, 86, 10, true, array_shift($colors));
            $x += 110;
        }
        $this->label(26, 95, 'Selisih = fisik final - stok awal. Item yang belum diperiksa tidak masuk total selisih.', 543, 7);
        $this->pages[0] = $this->body.$this->pages[0];
        foreach ($this->pages as $i => $content) {
            $this->body = $this->header.$content;
            $this->box(26, 810, 543, 1, self::LIGHT);
            $this->label(26, 825, 'Qty fisik dalam satuan terkecil. Jika ada override, qty final mengikuti override.', 422, 7);
            $this->label(476, 825, 'Hal. '.($i+1).' / '.count($this->pages), 105, 7, true);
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
        $this->body .= "$color rg $x ".(842-$top-$h)." $w $h re f\n";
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
        $this->body .= "$color rg BT /F".($bold ? 2 : 1)." $size Tf $x ".(842-$top)." Td ($text) Tj ET\n";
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

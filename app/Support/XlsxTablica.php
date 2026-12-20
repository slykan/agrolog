<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Jednostavna .xlsx tablica bez dodatnih biblioteka: naslov, podnaslov, podebljano zaglavlje s filterom,
 * zamrznuto zaglavlje, brojevi kao brojevi (Excel ih zbraja), ostalo kao tekst.
 */
class XlsxTablica
{
    /**
     * @param  array<int, string>  $zaglavlje
     * @param  iterable<array<int, mixed>>  $redovi  vrijednost int/float = broj, null = prazno, ostalo tekst
     * @param  array<int, float>  $sirine  širina stupaca (znakova)
     * @return string putanja privremene datoteke
     */
    public static function napravi(string $list, string $naslov, string $podnaslov, array $zaglavlje, iterable $redovi, array $sirine = []): string
    {
        $prviRed = 4; // 1 naslov, 2 podnaslov, 3 prazno, 4 zaglavlje
        $stupaca = count($zaglavlje);
        $zadnjiStupac = self::stupac($stupaca - 1);

        $x = [];
        $x[] = '<row r="1"><c r="A1" t="inlineStr" s="3"><is><t>'.self::e($naslov).'</t></is></c></row>';
        $x[] = '<row r="2"><c r="A2" t="inlineStr" s="4"><is><t>'.self::e($podnaslov).'</t></is></c></row>';

        $c = '';
        foreach (array_values($zaglavlje) as $i => $z) {
            $c .= '<c r="'.self::stupac($i).$prviRed.'" t="inlineStr" s="1"><is><t>'.self::e($z).'</t></is></c>';
        }
        $x[] = '<row r="'.$prviRed.'">'.$c.'</row>';

        $red = $prviRed;
        foreach ($redovi as $r) {
            $red++;
            $c = '';
            foreach (array_values($r) as $i => $v) {
                $ref = self::stupac($i).$red;
                if ($v === null || $v === '') {
                    continue;
                }
                $c .= is_int($v) || is_float($v)
                    ? '<c r="'.$ref.'" s="2"><v>'.(0 + $v).'</v></c>'
                    : '<c r="'.$ref.'" t="inlineStr"><is><t xml:space="preserve">'.self::e((string) $v).'</t></is></c>';
            }
            $x[] = '<row r="'.$red.'">'.$c.'</row>';
        }

        $cols = '';
        for ($i = 0; $i < $stupaca; $i++) {
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.($sirine[$i] ?? 14).'" customWidth="1"/>';
        }

        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="'.$prviRed.'" topLeftCell="A'.($prviRed + 1).'" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<cols>'.$cols.'</cols><sheetData>'.implode('', $x).'</sheetData>'
            .'<autoFilter ref="A'.$prviRed.':'.$zadnjiStupac.max($red, $prviRed).'"/>'
            .'<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';

        $imeLista = self::e(mb_substr(preg_replace('#[\\\\/?*\[\]:]#', '', $list), 0, 31));
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$imeLista.'" sheetId="1" r:id="rId1"/></sheets>'
            .'<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">\''.$imeLista.'\'!$A$'.$prviRed.':$'.$zadnjiStupac.'$'.max($red, $prviRed).'</definedName>'
            .'<definedName name="_xlnm.Print_Titles" localSheetId="0">\''.$imeLista.'\'!$'.$prviRed.':$'.$prviRed.'</definedName></definedNames>'
            .'</workbook>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.##"/></numFmts>'
            .'<fonts count="4"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font><font><sz val="10"/><color rgb="FF555555"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF2E7D32"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment wrapText="1" vertical="center"/></xf>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';

        $put = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        $zip = new ZipArchive();
        if ($zip->open($put, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Excel datoteku nije moguće napraviti.');
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return $put;
    }

    private static function stupac(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private static function e(string $v): string
    {
        // bez kontrolnih znakova koje XML ne dopušta
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}

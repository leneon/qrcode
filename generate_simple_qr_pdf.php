<?php
// generate_simple_qr_pdf.php
// ──────────────────────────────────────────────────────────────
// Takes:   1) <input.xlsx>   (combined Excel produced by process_simple_combined.php)
//         2) <output.pdf>   (where to write the QR‐PDF)
//         3) <offset_x>     (in mm, can be negative/decimal)
//         4) <offset_y>     (in mm)
// Outputs: a labeled PDF with QR codes, paginated at 8 rows per page,
//          grouping by Odf and Pointure (new pointure starts new page),
//          using "Numéro Opérateur" from the combined Excel, with bold text above QR.
// ──────────────────────────────────────────────────────────────

require __DIR__ . '/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
if (!class_exists('TCPDF')) {
    require_once(__DIR__ . '/tcpdf_min/tcpdf.php');
}
function debug_log($msg) {
    file_put_contents(__DIR__ . '/generate_pdf_debug.txt', date('[Y-m-d H:i:s] ') . $msg . "\n", FILE_APPEND);
}
function prepareDataList($xlsx) {
    debug_log("Reading XLSX file: $xlsx");
    $list = [];
    try { $ss = IOFactory::load($xlsx); } catch (Exception $e) { debug_log($e->getMessage()); return $list; }
    $sh = $ss->getActiveSheet();
    $rows = $sh->toArray(null,true,true,true);
    $hdrs = array_map('trim', $rows[1]);
    for ($r=2; $r<=count($rows); $r++) {
        $row = $rows[$r];
        $item = [
            'atelier'    => trim($row[array_search('Atelier',$hdrs)] ?? ''),
            'modele'     => trim($row[array_search('Modèle',$hdrs)] ?? ''),
            'prg'        => trim($row[array_search('Prg',$hdrs)] ?? ''),
            'odf'        => trim($row[array_search('Odf',$hdrs)] ?? ''),
            'operation'  => trim($row[array_search('Opération',$hdrs)] ?? ''),
            'pointure'   => trim($row[array_search('Pointure',$hdrs)] ?? ''),
            'tps_u'      => trim($row[array_search('Tps U',$hdrs)] ?? ''),
            'operator'   => intval($row[array_search('Numéro Opérateur',$hdrs)] ?? 0),
            'quantite'   => trim($row[array_search('Quantité',$hdrs)] ?? ''),
            'tps_total'  => trim($row[array_search('Tps total',$hdrs)] ?? ''),
        ];
        $item['code_value'] = implode(';', [
            $item['atelier'], $item['modele'], $item['prg'], $item['odf'],
            $item['operation'], $item['pointure'], $item['tps_u'],
            $item['quantite'], $item['tps_total']
        ]);
        $list[] = $item;
    }
    debug_log("Total labels: " . count($list));
    return $list;
}
function generateLabels($xlsx, $pdfOut, $offX_mm, $offY_mm) {
    debug_log("Start PDF gen: $xlsx");
    $data = prepareDataList($xlsx);
    if (empty($data)) { debug_log("No data"); return; }
    usort($data, function($a,$b){
        if ($a['odf']!==$b['odf']) return strcmp($a['odf'],$b['odf']);
        return strcmp($a['pointure'],$b['pointure']);
    });
    $pdf=new TCPDF('P','mm','A4',true,'UTF-8',false);
    $pdf->setPrintHeader(false); $pdf->setPrintFooter(false);
    $pdf->SetMargins(0,0,0); $pdf->SetAutoPageBreak(false);
    $pdf->AddPage();
    $pw=210; $lw=45; $lh=32; $st=11;
    $colsPos=[23.5,92.5,163.5]; $numCols=count($colsPos); $maxRows=8;
    $mi=2.5; $ta=($lh-2*$mi)/2; $lhgt=3; $rline=4*$lhgt;
    $row=0; $col=0; $prevOdf=null; $prevPt=null;
    $drawLine=function($r)use($pdf,$st,$lh,$offY_mm,$pw){$y=$st+$r*$lh+$offY_mm;$pdf->Line(0,$y,$pw,$y);};
    $drawLine(0);
    foreach($data as $it) {
        if($prevOdf!==null && $prevOdf!==$it['odf']){ $pdf->AddPage(); $row=0; $col=0; $drawLine(0); $prevPt=null; }
        if($prevPt!==null && $prevPt!==$it['pointure']){ $pdf->AddPage(); $row=0; $col=0; $drawLine(0); }
        $prevOdf=$it['odf']; $prevPt=$it['pointure'];
        if($row>=$maxRows){ $pdf->AddPage(); $row=0; $col=0; $drawLine(0);}        
        $x=$colsPos[$col]+$offX_mm; $y=$st+$row*$lh+$offY_mm;
        $pdf->Rect($x,$y,$lw,$lh);
        // Bold text above QR
        $pdf->SetFont('helvetica','B',6);
        $pdf->SetXY($x+$mi,$y+$mi+(($ta-$rline)/2));
        $pdf->Cell(0,$lhgt,"Atelier: {$it['atelier']} - Modèle: {$it['modele']}",0,2);
        $pdf->Cell(0,$lhgt,"Prg: {$it['prg']} - Odf: {$it['odf']} - Pt: {$it['pointure']}",0,2);
        $pdf->Cell(0,$lhgt,"Op: {$it['operation']}",0,2);
        $pdf->Cell(0,$lhgt,"Tps U: {$it['tps_u']} - Qté: {$it['quantite']} - Tot: {$it['tps_total']}",0,2);
        // operator number
        $pdf->SetFont('helvetica','B',18);
        $pdf->SetXY($x+$mi,$y+$mi+$ta+2);
        $pdf->Cell(15,10,(string)$it['operator'],0,0,'L',false,'',0,false,'T','M');
        // QR code
        $pdf->SetFont('helvetica','',6);
        $qrSize=$ta;
        $pdf->write2DBarcode($it['code_value'],'QRCODE,H',$x+$mi+16,$y+$lh-$mi-$qrSize,$qrSize,$qrSize,['border'=>0,'padding'=>0,'fgcolor'=>[0,0,0],'bgcolor'=>false,'module_width'=>1],'N');
        $col++; if($col>=$numCols){ $col=0; $row++; $drawLine($row);}    }
    if($row<$maxRows) $drawLine($row);
    try{ $pdf->Output($pdfOut,'F'); debug_log("PDF saved: $pdfOut");} catch(Exception $e){debug_log($e->getMessage());}
}
function main(){ $a=$_SERVER['argv']; if(count($a)<5){echo"Usage...\n";return;} generateLabels($a[1],$a[2],floatval($a[3]),floatval($a[4])); }
main();

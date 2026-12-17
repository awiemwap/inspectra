<?php
namespace App\Services;

/** Bounded report table renderer. No external URLs, formulas, user HTML, or temporary files. */
final class InspectionTableWriter
{
    private const MAX_ROWS=2500;
    private const MAX_BYTES=8*1024*1024;
    private const MAX_TEXT=8192;
    private const MAX_PAGES=150;

    public function validate(array $d): void {
        $bytes=0;$count=0;
        $check=function($text)use(&$bytes){
            abort_unless(is_string($text)&&mb_check_encoding($text,'UTF-8'),422);
            $bytes+=strlen($text);
            abort_if(strlen($text)>self::MAX_TEXT||$bytes>3*1024*1024,422,__('asset-report.limit'));
        };
        foreach(['title','company','period','summary','disclaimer'] as $k)$check($d[$k]??null);
        abort_if(count($d['sections'])>self::MAX_ROWS,422,__('asset-report.limit'));
        foreach($d['sections'] as $s){
            $check($s['heading']);$n=count($s['headers']);abort_unless($n>=2&&$n<=8,422);
            foreach($s['headers'] as $h)$check($h);
            foreach($s['rows'] as $row){
                if(++$count>self::MAX_ROWS)$this->limit();
                abort_unless(array_is_list($row)&&count($row)===$n,422);
                foreach($row as $v)$check($v);
            }
        }
    }
    private function limit(): never {abort(422,__('asset-report.limit'));}
    public function encode(array $d,string $format): string {
        $this->validate($d);
        $bytes=match($format){'xlsx'=>$this->xlsx($d),'pdf'=>$this->pdf($d),default=>abort(422)};
        if(strlen($bytes)>self::MAX_BYTES)$this->limit();
        return $bytes;
    }
    private function xml(string $text): string {
        $text=preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u',"\u{FFFD}",$text);
        $text=preg_replace('/_(?=x[0-9a-f]{4}_)/i','_x005F_',$text);
        return htmlspecialchars($text,ENT_XML1|ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    }
    private function zip(array $parts): string {
        // Fixed OOXML member names, stored ZIP, no extension dependency.
        $local='';$central='';
        foreach($parts as $name=>$value){
            $size=strlen($value);$len=strlen($name);$offset=strlen($local);$crc=crc32($value);
            $local.=pack('VvvvvvVVVvv',0x04034b50,20,0,0,0,0x21,$crc,$size,$size,$len,0).$name.$value;
            $central.=pack('VvvvvvvVVVvvvvvVV',0x02014b50,20,20,0,0,0,0x21,$crc,$size,$size,$len,0,0,0,0,0,$offset).$name;
        }
        return $local.$central.pack('VvvvvVVv',0x06054b50,0,0,count($parts),count($parts),strlen($central),strlen($local),0);
    }
    private function xlsx(array $d): string {
        $ns='http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rels='http://schemas.openxmlformats.org/package/2006/relationships';
        $office='http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $ct='http://schemas.openxmlformats.org/package/2006/content-types';
        $n=1;$body='';$merges=[];$last='H';
        // Styled full-width report headers; section blocks use dynamic checklist columns.
        $row=function(array $values,int $style,bool $merge=false)use(&$n,&$body,&$merges,$last){
            $height=18;
            foreach($values as $i=>$v){
                $width=$merge?120:(in_array($style,[4,5],true)&&$i===count($values)-1?max(22,22*(9-count($values))):22);
                $height=max($height,min(409,15*(1+max(substr_count($v,"\n"),(int)ceil(mb_strlen($v)/$width)))));
            }
            $body.='<row r="'.$n.'" ht="'.$height.'" customHeight="1">';
            foreach($values as $i=>$value){
                $ref=chr(65+$i).$n;$body.='<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$this->xml($value).'</t></is></c>';
            }
            $body.='</row>';
            if($merge)$merges[]='A'.$n.':'.$last.$n;
            elseif(in_array($style,[4,5],true)&&count($values)<8)$merges[]=chr(64+count($values)).$n.':'.$last.$n;
            $n++;
            if(strlen($body)>self::MAX_BYTES)$this->limit();
        };
        $row([$d['title']],1,true);$row([$d['company']],2,true);$row([$d['period']],2,true);$row([$d['summary']],2,true);$row([$d['disclaimer']],2,true);
        foreach($d['sections'] as $section){
            $row([''],0,true);$row([$section['heading']],3,true);$row($section['headers'],4);
            foreach($section['rows'] as $values)$row($values,5);
            if(!$section['rows'])$row([__('asset-report.empty')],2,true);
        }
        if(!$d['sections'])$row([__('asset-report.empty')],2,true);
        $sheet='<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="'.$ns.'"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr><dimension ref="A1:H'.($n-1).'"/><sheetViews><sheetView workbookViewId="0"/></sheetViews><sheetFormatPr defaultRowHeight="18"/><cols>';
        $sheet.='<col min="1" max="1" width="21" customWidth="1"/><col min="2" max="7" width="28" customWidth="1"/><col min="8" max="8" width="60" customWidth="1"/></cols><sheetData>'.$body.'</sheetData>';
        $sheet.='<mergeCells count="'.count($merges).'">';foreach($merges as $ref)$sheet.='<mergeCell ref="'.$ref.'"/>';$sheet.='</mergeCells><pageSetup orientation="landscape" paperSize="9" fitToWidth="1" fitToHeight="0"/></worksheet>';
        $styles=<<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>
<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF17365D"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFE8EFF7"/><bgColor indexed="64"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFF8AC60"/><bgColor indexed="64"/></patternFill></fill></fills>
<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left style="thin"><color rgb="FFACB7C5"/></left><right style="thin"><color rgb="FFACB7C5"/></right><top style="thin"><color rgb="FFACB7C5"/></top><bottom style="thin"><color rgb="FFACB7C5"/></bottom><diagonal/></border></borders>
<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
<cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf><xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>
XML;
        return $this->zip([
            '[Content_Types].xml'=>'<?xml version="1.0" encoding="UTF-8"?><Types xmlns="'.$ct.'"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>',
            '_rels/.rels'=>'<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="'.$rels.'"><Relationship Id="rId1" Type="'.$office.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml'=>'<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="'.$ns.'" xmlns:r="'.$office.'"><sheets><sheet name="INSPECTRA" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels'=>'<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="'.$rels.'"><Relationship Id="rId1" Type="'.$office.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.$office.'/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml'=>$styles,'xl/worksheets/sheet1.xml'=>$sheet,
        ]);
    }
    private function plain(string $text): string {
        $out='';
        foreach(preg_split('//u',str_replace(["\r\n","\r","\t"],["\n","\n"," "],$text),-1,PREG_SPLIT_NO_EMPTY)?:[] as $char){
            $code=mb_ord($char,'UTF-8');
            if($char==="\n"||($code>=32&&$code<=126)){$out.=$char;continue;}
            $ansi=mb_convert_encoding($char,'Windows-1252','UTF-8');
            $out.=$code>=160&&strlen($ansi)===1&&mb_convert_encoding($ansi,'UTF-8','Windows-1252')===$char?$ansi:sprintf('[U+%04X]',$code);
        }
        return $out;
    }
    private function literal(string $text): string {
        $out='';
        for($i=0;$i<strlen($text);$i++){
            $b=ord($text[$i]);$out.=$b<32||$b>126?sprintf('\\%03o',$b):(in_array($text[$i],['\\','(',')'],true)?'\\'.$text[$i]:$text[$i]);
        }
        return '('.$out.')';
    }
    private function lines(string $value,int $width): array {
        return explode("\n",wordwrap($this->plain($value),max(5,$width),"\n",true));
    }
    /** Landscape A4 table, repeated column headings, long cells continued across pages. */
    private function pdf(array $d): string {
        $pages=[];$stream='';$y=0;
        $text=function(string $value,float $x,float $baseline,int $size=8,bool $bold=false)use(&$stream){
            $stream.="0 0 0 rg BT /".($bold?'F2':'F1')." $size Tf ".sprintf('%.2F %.2F',$x,$baseline)." Td ".$this->literal($value)." Tj ET\n";
        };
        $newPage=function()use(&$pages,&$stream,&$y,$d,$text){
            if($stream!=='')$pages[]=$stream;
            if(count($pages)>=self::MAX_PAGES)$this->limit();
            $stream='';$y=568;
            foreach($this->lines($d['title'],95) as $line){$text($line,30,$y,12,true);$y-=15;}
            foreach([$d['company'],$d['period'],$d['summary'],$d['disclaimer']] as $meta)
                foreach($this->lines($meta,156) as $line){$text($line,30,$y,8);$y-=10;}
            $y-=8;
            abort_if($y<240,422,__('asset-report.limit'));
        };
        $draw=function(array $cells,array $widths,float $height,bool $header=false)use(&$stream,&$y,$text){
            $x=30.0;
            foreach($widths as $i=>$w){
                if($header)$stream.="0.98 0.70 0.42 rg ".sprintf('%.2F %.2F %.2F %.2F',$x,$y-$height,$w,$height)." re f\n";
                $stream.="0.62 G 0.45 w ".sprintf('%.2F %.2F %.2F %.2F',$x,$y-$height,$w,$height)." re S\n";
                foreach($cells[$i] as $j=>$line)$text($line,$x+3,$y-11-10*$j,8,$header);
                $x+=$w;
            }
            $y-=$height;
        };
        $newPage();
        foreach($d['sections'] as $s){
            $n=count($s['headers']);$weights=array_fill(0,$n,1.0);$weights[$n-1]=1.8;$sum=array_sum($weights);
            $widths=array_map(fn($w)=>782*$w/$sum,$weights);
            $wrap=function(array $r)use($widths){$cells=[];foreach($r as $i=>$v)$cells[]=$this->lines($v,(int)floor(($widths[$i]-6)/4.8));return $cells;};
            $heading=$this->lines($s['heading'],130);$head=$wrap($s['headers']);
            $headHeight=6+10*max(array_map('count',$head));$sectionHeight=12*count($heading)+$headHeight+21;
            abort_if($sectionHeight>200,422,__('asset-report.limit'));
            $begin=function()use(&$y,$heading,$head,$headHeight,$widths,$text,$draw){foreach($heading as $line){$text($line,30,$y-10,9,true);$y-=12;}$y-=3;$draw($head,$widths,$headHeight,true);};
            if($y-$sectionHeight<42)$newPage();
            $begin();
            $rows=$s['rows']?:[array_pad([__('asset-report.empty')],$n,'')];
            foreach($rows as $row){
                $cells=$wrap($row);$total=max(array_map('count',$cells));$offset=0;
                while($offset<$total){
                    $capacity=(int)floor(($y-42-6)/10);
                    if($capacity<1){$newPage();$begin();$capacity=(int)floor(($y-42-6)/10);abort_if($capacity<1,422,__('asset-report.limit'));}
                    $take=min($capacity,$total-$offset);$part=array_map(fn($lines)=>array_slice($lines,$offset,$take),$cells);
                    $draw($part,$widths,6+10*$take);$offset+=$take;
                    if($offset<$total){$newPage();$begin();}
                }
            }
            $y-=14;
        }
        if(!$d['sections'])$text($this->plain(__('asset-report.empty')),30,$y-12);
        $pages[]=$stream;
        $objects=[1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',4=>'<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>'];$kids=[];
        foreach($pages as $index=>$body){
            $p=5+2*$index;$c=$p+1;$kids[]=$p.' 0 R';
            $body.="0 0 0 rg BT /F1 8 Tf 30 23 Td ".$this->literal('INSPECTRA | '.($index+1).' / '.count($pages))." Tj ET\n";
            $objects[$p]='<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$c.' 0 R >>';
            $objects[$c]='<< /Length '.strlen($body)." >>\nstream\n".$body."endstream";
        }
        $objects[2]='<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.count($pages).' >>';ksort($objects);
        $pdf="%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";$offsets=[0];
        foreach($objects as $id=>$object){$offsets[$id]=strlen($pdf);$pdf.=$id." 0 obj\n".$object."\nendobj\n";}
        $xref=strlen($pdf);$pdf.="xref\n0 ".count($offsets)."\n0000000000 65535 f \n";
        foreach(array_slice($offsets,1) as $offset)$pdf.=sprintf("%010d 00000 n \n",$offset);
        return $pdf."trailer\n<< /Size ".count($offsets)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}

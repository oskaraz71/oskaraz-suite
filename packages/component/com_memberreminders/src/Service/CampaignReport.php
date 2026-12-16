<?php
namespace Oskaras\Component\Memberreminders\Administrator\Service;
defined('_JEXEC') or die;

final class CampaignReport
{
    // Inline strings keep sender-supplied values literal, including leading '='.
    public static function xlsx(array $rows,string $zone): string
    {
        if (!class_exists(\ZipArchive::class)) throw new \RuntimeException('Eksportui reikia PHP ZIP plėtinio.');
        $tmp=tempnam(sys_get_temp_dir(),'okx');
        if (!$tmp) throw new \RuntimeException('Nepavyko sukurti ataskaitos.');
        try {
            $zip=new \ZipArchive();
            if ($zip->open($tmp,\ZipArchive::OVERWRITE)!==true) throw new \RuntimeException('Nepavyko atidaryti ataskaitos.');
            $ns='http://schemas.openxmlformats.org';
            $sheet=$ns.'/spreadsheetml/2006/main';
            $rel=$ns.'/officeDocument/2006/relationships';
            $base='application/vnd.openxmlformats-';
            $zip->addFromString('[Content_Types].xml','<Types xmlns="'.$ns.'/package/2006/content-types"><Default Extension="rels" ContentType="'.$base.'package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="'.$base.'officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="'.$base.'officedocument.spreadsheetml.worksheet+xml"/></Types>');
            foreach (['_rels/.rels'=>['officeDocument','xl/workbook.xml'],'xl/_rels/workbook.xml.rels'=>['worksheet','worksheets/sheet1.xml']] as $file=>[$type,$target]) {
                $zip->addFromString($file,'<Relationships xmlns="'.$ns.'/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/'.$type.'" Target="'.$target.'"/></Relationships>');
            }
            $zip->addFromString('xl/workbook.xml','<workbook xmlns="'.$sheet.'" xmlns:r="'.$rel.'"><sheets><sheet name="Kampanija" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $xml='<worksheet xmlns="'.$sheet.'"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews><cols>';
            foreach ([25,34,40,22,12,25,60,55] as $i=>$w) {
                $n=$i+1;
                $xml.='<col min="'.$n.'" max="'.$n.'" width="'.$w.'" customWidth="1"/>';
            }
            $xml.='</cols><sheetData>';
            $add=static function(array $cells) use (&$xml) {
                $xml.='<row>';
                foreach ($cells as $value) {
                    $text=htmlspecialchars((string)$value,ENT_XML1|ENT_SUBSTITUTE|ENT_DISALLOWED,'UTF-8');
                    $xml.='<c t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
                $xml.='</row>';
            };
            $add(['Vardas','El. paštas','Tema','Būsena','Bandymai','Laikas ('.$zone.')','Priežastis','Laiško ID']);
            $tz=new \DateTimeZone($zone);
            foreach ($rows as $r) {
                $date=$r->finished_at ?: $r->send_at;
                $add([$r->name,$r->email,$r->subject,Campaigns::STATES[$r->state] ?? $r->state,$r->attempts,
                    (new \DateTimeImmutable($date,new \DateTimeZone('UTC')))->setTimezone($tz)->format('Y-m-d H:i:s'),$r->reason,$r->delivery_id]);
            }
            $zip->addFromString('xl/worksheets/sheet1.xml',$xml.'</sheetData><autoFilter ref="A1:H'.(count($rows)+1).'"/></worksheet>');
            if (!$zip->close()) throw new \RuntimeException('Nepavyko baigti ataskaitos.');
            return file_get_contents($tmp);
        } finally { unlink($tmp); }
    }
}

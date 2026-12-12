<?php
namespace App\Support\Ui;
final class LocaleFormat {
 public static function number(mixed $value, int $precision=1, ?string $locale=null): string {
  if ($value===null) return '—';
  if (!is_int($value) && !is_float($value)) return (string)$value;
  $id=($locale??app()->getLocale())==='id';
  return number_format($value,is_int($value)?0:max(0,min(6,$precision)),$id?',':'.',$id?'.':',');
 }
 public static function date(\DateTimeInterface $value, bool $withTime=false, ?string $locale=null): string {
  $id=($locale??app()->getLocale())==='id';
  $months=$id?['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  $month=$months[(int)$value->format('n')-1];
  return ($id?$value->format('d').' '.$month.' '.$value->format('Y'):$month.' '.$value->format('d, Y')).($withTime?' '.$value->format('H:i'):'');
 }
}

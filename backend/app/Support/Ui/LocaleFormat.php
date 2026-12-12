<?php
namespace App\Support\Ui;
final class LocaleFormat {
 public static function number(mixed $value, int $precision=1, ?string $locale=null): string {
  if ($value===null) return '—';
  if (!is_int($value) && !is_float($value)) return (string)$value;
  $id=($locale??app()->getLocale())==='id';
  return number_format($value,is_int($value)?0:max(0,min(6,$precision)),$id?',':'.',$id?'.':',');
 }
 /** Only call for explicitly numeric fields, never identifiers. */
 public static function numeric(mixed $value, int $precision=2, ?string $locale=null): string {
  if ($value===null || $value==='') return '—';
  if (!is_numeric($value) || !is_finite((float)$value)) return '—';
  return self::number((float)$value,$precision,$locale);
 }
 public static function percent(mixed $value, int $precision=2, ?string $locale=null): string {
  $formatted=self::numeric($value,$precision,$locale);
  return $formatted==='—' ? $formatted : $formatted.'%';
 }
 /** Database timestamps are UTC; preserve timezone on typed date objects. */
 public static function timestamp(mixed $value, bool $withTime=true, ?string $locale=null): string {
  if ($value===null || $value==='') return '—';
  if ($value instanceof \DateTimeInterface) return self::date($value,$withTime,$locale);
  if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?)?$/D',$value)) return '—';
  try { $date=new \DateTimeImmutable($value,new \DateTimeZone('UTC')); $errors=\DateTimeImmutable::getLastErrors(); if ($errors!==false && ($errors['warning_count'] || $errors['error_count'])) return '—'; return self::date($date,$withTime,$locale); } catch (\Exception) { return '—'; }
 }
 public static function date(\DateTimeInterface $value, bool $withTime=false, ?string $locale=null): string {
  $id=($locale??app()->getLocale())==='id';
  $months=$id?['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']:['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  $month=$months[(int)$value->format('n')-1];
  return ($id?$value->format('d').' '.$month.' '.$value->format('Y'):$month.' '.$value->format('d, Y')).($withTime?' '.$value->format('H:i'):'');
 }
}

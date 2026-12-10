<?php
namespace App\Services;
use App\Models\InspectionSchedule;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
final class InspectionRecurrence {
 /** Local midnight anchored to the original start date, returned in UTC. */
 public function occurrence(InspectionSchedule $schedule, int $index): ?DateTimeImmutable {
  if ($index < 0 || $index > 100000 || $schedule->interval < 1 || $schedule->interval > 365) throw new InvalidArgumentException('Invalid recurrence index or interval.');
  $zone = new DateTimeZone($schedule->timezone);
  $anchor = new DateTimeImmutable($schedule->start_date->format('Y-m-d').' 00:00:00', $zone);
  $n = $index * $schedule->interval;
  $months = match($schedule->frequency) {'monthly'=>1,'quarterly'=>3,'semiannual'=>6,'annual'=>12,'daily','weekly','custom'=>0,default=>throw new InvalidArgumentException('Unknown frequency.')};
  if ($months) {
   $first = $anchor->modify('first day of this month')->modify('+'.($n*$months).' months');
   $local = $first->setDate((int)$first->format('Y'),(int)$first->format('m'),min((int)$anchor->format('d'),(int)$first->format('t')))->setTime(0,0);
  } else { $local = $anchor->modify('+'.($n*($schedule->frequency==='weekly'?7:1)).' days')->setTime(0,0); }
  if ((int)$local->format('Y') > 9999) return null;
  if ($schedule->end_date && $local->format('Y-m-d') > $schedule->end_date->format('Y-m-d')) return null;
  return $local->setTimezone(new DateTimeZone('UTC'));
 }
 /** First occurrence at or after the supplied instant. No database writes. */
 public function next(InspectionSchedule $schedule, DateTimeImmutable $from): ?DateTimeImmutable {
  if (!$schedule->is_active) return null;
  $lo=0; $hi=100000;
  while ($lo<$hi) { $mid=intdiv($lo+$hi,2); $date=$this->occurrence($schedule,$mid); if ($date===null || $date >= $from) $hi=$mid; else $lo=$mid+1; }
  $date=$this->occurrence($schedule,$lo);
  return $date!==null && $date >= $from ? $date : null;
 }
}

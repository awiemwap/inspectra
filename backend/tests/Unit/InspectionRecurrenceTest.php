<?php
namespace Tests\Unit;
use App\Models\InspectionSchedule;
use App\Services\InspectionRecurrence;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
class InspectionRecurrenceTest extends TestCase {
 private function schedule(array $overrides=[]): InspectionSchedule { return new InspectionSchedule(array_replace(['start_date'=>'2027-01-31','frequency'=>'monthly','interval'=>1,'timezone'=>'Asia/Jakarta','is_active'=>true],$overrides)); }
 public static function cases(): array { return [
 'daily'=>['daily',2,'2027-02-02'], 'weekly'=>['weekly',2,'2027-02-14'], 'monthly'=>['monthly',1,'2027-02-28'], 'quarterly'=>['quarterly',1,'2027-04-30'], 'semiannual'=>['semiannual',1,'2027-07-31'], 'annual'=>['annual',1,'2028-01-31'], 'custom'=>['custom',10,'2027-02-10']]; }
 #[DataProvider('cases')]
 public function test_frequency(string $frequency,int $interval,string $expected): void { $date=(new InspectionRecurrence)->occurrence($this->schedule(compact('frequency','interval')),1); $this->assertSame($expected,$date->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d')); }
 public function test_anchor_restored(): void { $this->assertSame('2027-03-30 17:00:00',(new InspectionRecurrence)->occurrence($this->schedule(),2)->format('Y-m-d H:i:s')); }
 public function test_leap_year(): void { $this->assertSame('2028-02-28 17:00:00',(new InspectionRecurrence)->occurrence($this->schedule(['start_date'=>'2028-01-31']),1)->format('Y-m-d H:i:s')); }
 public function test_end_inclusive(): void { $s=$this->schedule(['end_date'=>'2027-02-28']); $e=new InspectionRecurrence; $this->assertNotNull($e->occurrence($s,1)); $this->assertNull($e->occurrence($s,2)); }
 public function test_next_inclusive(): void { $e=new InspectionRecurrence; $s=$this->schedule(); $d=$e->occurrence($s,1); $this->assertEquals($d,$e->next($s,$d)); $this->assertEquals($e->occurrence($s,2),$e->next($s,$d->modify('+1 second'))); }
 public function test_inactive(): void { $this->assertNull((new InspectionRecurrence)->next($this->schedule(['is_active'=>false]),new DateTimeImmutable('2027-01-01Z'))); }
 public function test_dst(): void { $e=new InspectionRecurrence; $s=$this->schedule(['start_date'=>'2027-03-13','frequency'=>'daily','timezone'=>'America/New_York']); $this->assertSame('05:00',$e->occurrence($s,1)->format('H:i')); $this->assertSame('04:00',$e->occurrence($s,2)->format('H:i')); }
}

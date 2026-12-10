<?php
namespace Tests\Feature;
use App\Services\InspectionQuestionRules as R;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
class InspectionQuestionRulesTest extends TestCase {
 public function test_number_outside_range_is_finding():void {$this->assertTrue(R::answer('number',['min'=>12,'max'=>18],10)['finding']); $this->assertFalse(R::answer('number',['min'=>12,'max'=>18],15)['finding']);}
 public function test_invalid_range():void {$this->expectException(ValidationException::class);R::config('number',['min'=>18,'max'=>12]);}
 public function test_na_disabled():void {$this->expectException(ValidationException::class);R::answer('pass_fail_na',['allow_na'=>false],'na');}
 public function test_expected_answer():void {$this->assertTrue(R::answer('boolean',['expected'=>'yes'],'no')['finding']);}
 public function test_select():void {$this->assertSame(['A','B'],R::answer('multiple_select',['options'=>"A\nB"],['A','B'])['value']);}
 public function test_duplicate_options():void {$this->expectException(ValidationException::class);R::config('single_select',['options'=>"A\nA"]);}
 public function test_required():void {$this->expectException(ValidationException::class);R::answer('text',[],null);}
 public function test_optional():void {$this->assertNull(R::answer('text',[],null,false)['value']);}
 public function test_date_outside_range():void {$this->assertTrue(R::answer('date',['max_date'=>'2026-12-01'],'2026-12-10')['finding']);}
 public function test_photo_not_accepted_yet():void {$this->expectException(ValidationException::class);R::answer('photo',[],'fake.jpg');}
}

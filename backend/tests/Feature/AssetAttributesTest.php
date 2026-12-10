<?php
namespace Tests\Feature;
use App\Services\AssetAttributes;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
class AssetAttributesTest extends TestCase {
    private function row(): array { return ['key'=>'capacity','label'=>'Capacity','type'=>'number','required'=>true]; }
    public function test_valid_number(): void { $this->assertSame(['capacity'=>6],AssetAttributes::values(AssetAttributes::schema([$this->row()]),['capacity'=>6])); }
    public function test_missing_required(): void { $this->expectException(ValidationException::class); AssetAttributes::values([$this->row()],[]); }
    public function test_invalid_number(): void { $this->expectException(ValidationException::class); AssetAttributes::values([$this->row()],['capacity'=>'abc']); }
    public function test_unknown_key(): void { $this->expectException(ValidationException::class); AssetAttributes::values([$this->row()],['capacity'=>6,'forged'=>1]); }
    public function test_duplicate_key(): void { $this->expectException(ValidationException::class); AssetAttributes::schema([$this->row(),$this->row()]); }
    public function test_invalid_key(): void { $this->expectException(ValidationException::class); AssetAttributes::schema([array_replace($this->row(),['key'=>'a.b'])]); }
    public function test_select_options(): void { $schema=AssetAttributes::schema([array_replace($this->row(),['type'=>'select','options'=>"A\nB"])]); $this->expectException(ValidationException::class); AssetAttributes::values($schema,['capacity'=>'C']); }
    public function test_false_is_valid(): void { $this->assertSame(['capacity'=>false],AssetAttributes::values([array_replace($this->row(),['type'=>'boolean'])],['capacity'=>false])); }
}

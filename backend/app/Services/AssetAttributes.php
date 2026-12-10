<?php
namespace App\Services;
use Illuminate\Validation\ValidationException;
final class AssetAttributes {
    public static function schema(array $rows): array {
        $rows = array_values($rows);
        $rows = validator(['rows'=>$rows], ['rows'=>'array|max:30','rows.*'=>'array:key,label,type,unit,required,options','rows.*.key'=>'required|string|max:50|regex:/^[a-z][a-z0-9_]*$/|distinct','rows.*.label'=>'required|string|max:100','rows.*.type'=>'required|in:text,number,date,boolean,select,textarea','rows.*.unit'=>'nullable|string|max:30','rows.*.required'=>'required|boolean','rows.*.options'=>'nullable|string|max:2000'])->validate()['rows'];
        foreach ($rows as &$row) {
            $row['required'] = (bool) $row['required'];
            $row['unit'] = $row['unit'] ?? null;
            $row['options'] = $row['type'] === 'select' ? trim($row['options'] ?? '') : null;
            if ($row['type'] === 'select' && !self::options($row)) throw ValidationException::withMessages(['attribute_schema'=>'Select requires options.']);
        }
        return $rows;
    }
    public static function options(array $row): array {
        $values = array_values(array_unique(array_filter(array_map('trim', explode("\n", $row['options'] ?? '')), fn ($v) => $v !== '')));
        return array_combine($values,$values);
    }
    public static function values(array $schema, array $values): array {
        $rules=[];
        foreach ($schema as $row) {
            $rules[$row['key']] = [$row['required'] ? 'required' : 'nullable', ...match($row['type']) {
                'number'=>['numeric'], 'date'=>['date_format:Y-m-d'], 'boolean'=>['boolean'], 'select'=>[\Illuminate\Validation\Rule::in(array_values(self::options($row)))], 'textarea'=>['string','max:5000'], default=>['string','max:255'],
            }];
        }
        if (array_diff_key($values,$rules)) throw ValidationException::withMessages(['attributes_data'=>'Unknown attribute.']);
        return validator($values,$rules)->validate();
    }
}

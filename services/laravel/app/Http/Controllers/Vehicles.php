<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Vehicles extends Operations
{
    public function submit(Request $r)
    {
        $a = $this->account($r);
        abort_unless($this->role($r, $a) === 'Mobility Partner', 403);
        $data = $r->validate(['make' => 'required|string|max:60', 'model' => 'required|string|max:60', 'year' => 'required|integer|min:1980|max:'.(date('Y') + 1), 'registration' => 'required|string|max:30', 'seats' => 'required|integer|min:1|max:8', 'bags' => 'required|integer|min:0|max:6', 'condition' => 'required|string|max:220',
            'photo' => 'required|file|mimes:jpg,jpeg,png|max:5120', 'registration_file' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120', 'insurance' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120']);
        $rule = DB::table('models')->whereRaw('lower(make) = ? and lower(model) = ?', [strtolower($data['make']), strtolower($data['model'])])->where('min_year', '<=', $data['year'])->latest('id')->first();
        $files = [];
        try {
            foreach (['photo', 'registration_file', 'insurance'] as $type) {
                $files[$type] = $r->file($type)->store('vehicles/'.$a->id, 'local');
                if (! $files[$type]) {
                    throw new \RuntimeException('File storage failed.');
                }
                unset($data[$type]);
            }
            DB::table('vehicles')->insert($data + ['operator_id' => $a->id, 'category' => $rule?->category ?? 'Unclassified', 'status' => 'Pending review', 'files' => json_encode($files), 'created_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $e) {
            foreach (array_filter($files) as $file) {
                Storage::disk('local')->delete($file);
            } throw $e;
        }

        return ['status' => 'Pending review'];
    }
}

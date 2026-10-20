<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AiModel;

class AiModelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $models = [
            [
                'name' => 'IndoBERT Scholarship Fine-Tuned (Default)',
                'folder_name' => 'best_indobert_scholarship',
                'description' => 'Model rekomendasi utama berbasis IndoBERT hasil fine-tuning dataset kriteria beasiswa Indonesia. Menghasilkan embedding 768-D dengan akurasi semantik tinggi.',
                'version' => '1.0',
                'hidden_size' => 768,
                'size_mb' => 474.74,
                'is_active' => true,
                'is_valid' => true,
                'last_used_at' => now(),
            ],
            [
                'name' => 'IndoBERT Base 96 GridSearch',
                'folder_name' => 'best_indobert_base_96_gridsearch',
                'description' => 'Varian model hasil optimasi hyperparameter grid search (batch 96) untuk perbandingan performa inferensi dan akurasi cosine similarity.',
                'version' => '1.1',
                'hidden_size' => 768,
                'size_mb' => 474.74,
                'is_active' => false,
                'is_valid' => true,
                'last_used_at' => null,
            ],
        ];

        foreach ($models as $data) {
            AiModel::updateOrCreate(
                ['folder_name' => $data['folder_name']],
                $data
            );
        }
    }
}

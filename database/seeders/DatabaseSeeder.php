<?php

namespace Database\Seeders;

use App\Models\{Campaign, CampaignCategory, CampaignContribution, Role, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Transporte', 'Alimentación', 'Hospedaje', 'Renta', 'Material educativo', 'Inscripciones',
            'Congresos académicos', 'Competencias', 'Intercambios estudiantiles', 'Emergencias',
            'Salud', 'Servicios básicos', 'Gastos familiares'] as $name) {
            CampaignCategory::firstOrCreate(['name' => $name]);
        }
        foreach (['admin', 'estudiante', 'persona', 'colaborador'] as $name) {
            Role::firstOrCreate(['name' => $name]);
        }
        $this->importPreviousApp();
    }

    /** Une la app anterior (TANDA Viajera): copia su administrador y sus viajes. No modifica sus tablas. */
    private function importPreviousApp(): void
    {
        $connection = DB::connection();
        $prefix = $connection->getTablePrefix();
        if ($prefix === '' || Campaign::exists()) {
            return;
        }
        $connection->setTablePrefix('');
        try {
            $has = $connection->getSchemaBuilder()->hasTable('trips');
            $old = $has ? $connection->table('users')->where('username', 'admin')->first() : null;
            $trips = $has ? $connection->table('trips')->get() : collect();
            $contributions = $has ? $connection->table('contributions')->where('status', 'Confirmada')->get() : collect();
        } finally {
            $connection->setTablePrefix($prefix);
        }
        if (! $old) {
            return;
        }
        $email = 'admin@viajanda.local';
        // Se copia el hash tal cual (sin volver a cifrarlo), así la contraseña sigue siendo la misma.
        DB::table('users')->updateOrInsert(['email' => $email],
            ['name' => 'Administrador', 'password' => $old->password, 'created_at' => now(), 'updated_at' => now()]);
        $admin = User::where('email', $email)->first();
        $admin->roles()->syncWithoutDetaching(Role::where('name', 'admin')->pluck('id'));
        $category = CampaignCategory::where('name', 'Transporte')->value('id');
        foreach ($trips as $trip) {
            $mine = $contributions->where('trip_id', $trip->id);
            $campaign = Campaign::create([
                'user_id' => $admin->id, 'campaign_category_id' => $category, 'slug' => $trip->token ?: (string) Str::uuid(),
                'title' => $trip->destination, 'description' => $trip->purpose, 'goal_amount' => $trip->goal,
                'collected_amount' => $mine->sum('amount'), 'starts_at' => substr($trip->created_at ?? (string) today(), 0, 10),
                'ends_at' => $trip->departure, 'status' => 'activa',
            ]);
            foreach ($mine as $row) {
                CampaignContribution::create(['campaign_id' => $campaign->id, 'contributor_name' => $row->name,
                    'amount' => $row->amount, 'source' => 'importado', 'created_at' => $row->created_at]);
            }
        }
    }
}

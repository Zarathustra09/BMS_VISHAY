<?php

namespace Database\Seeders;

use App\Enums\AppModule;
use App\Models\Building;
use App\Models\Floor;
use App\Models\Machine;
use App\Models\MachineParameter;
use App\Models\MachineType;
use Illuminate\Database\Seeder;

/**
 * The single machine a fresh (Docker) install ships with, ready for a NodeMCU/ESP8266 to POST
 * temperature and humidity readings to /api/machine-logs. Its device key is
 * config('app.demo_device_key') when set, otherwise a random one (printed below).
 *
 * Temperature comes with alert limits, so a fresh install raises alerts with no setup: warning
 * below 20 or above 40 °C, critical below 10 or above 80 °C (the values send-reading.bat's menu
 * is built around). Humidity has none.
 */
class DemoMachineSeeder extends Seeder
{
    public function run(): void
    {
        // Buildings & Floors are switched off in the lite edition (config/modules.php), where
        // nothing in the UI could show or edit a location — so the machine just has none.
        $building = $floor = null;

        if (AppModule::Buildings->isEnabled()) {
            $building = Building::create([
                'name' => 'Main Building',
                'code' => 'MB-001',
                'type' => 'Manufacturing',
                'status' => 'Operational',
            ]);

            $floor = Floor::create([
                'building_id' => $building->id,
                'name' => 'Ground Floor',
                'floor_number' => 0,
                'status' => 'Active',
            ]);
        }

        $machine = Machine::create([
            'name' => 'Demo Machine',
            'machine_code' => 'DEMO-001',
            'machine_type_id' => MachineType::where('name', 'Other')->value('id'),
            'building_id' => $building?->id,
            'floor_id' => $floor?->id,
            'description' => 'Sample machine for testing a NodeMCU sensor. POST readings to /api/machine-logs.',
            'status' => 'active',
            'is_critical' => false,
        ]);

        MachineParameter::create([
            'machine_id' => $machine->id,
            'key' => 'temperature',
            'label' => 'Temperature',
            'unit' => '°C',
            'data_type' => 'number',
            'required' => false,
            'warning_min' => 20,
            'warning_max' => 40,
            'critical_min' => 10,
            'critical_max' => 80,
            'sort_order' => 0,
        ]);

        MachineParameter::create([
            'machine_id' => $machine->id,
            'key' => 'humidity',
            'label' => 'Humidity',
            'unit' => '%',
            'data_type' => 'number',
            'required' => false,
            'sort_order' => 1,
        ]);

        $deviceKey = $machine->generateDeviceKey(config('app.demo_device_key'));

        $this->command?->info("Demo machine DEMO-001 created. Device key: {$deviceKey}");
    }
}

<?php

namespace Database\Seeders;

use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\Category;
use App\Models\CmdbCustomList;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\Company;
use App\Models\Component;
use App\Models\Department;
use App\Models\Location;
use App\Models\Manufacturer;
use App\Models\Statuslabel;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class CmdbDemoSeeder extends Seeder
{
    public const PREFIX = 'CMDB-DEMO';

    /** @var array<string, Model> */
    private array $locations = [];

    /** @var array<string, Model> */
    private array $owners = [];

    /** @var array<string, Model> */
    private array $types = [];

    /** @var array<string, Model> */
    private array $assets = [];

    /** @var array<string, CmdbObject> */
    private array $objects = [];

    /** @var array<string, object> */
    private array $mounts = [];

    private Company $company;

    private Department $department;

    /**
     * Add an independent demonstration dataset without running the general DatabaseSeeder.
     * Existing records, including changes made during a demonstration, are preserved on reruns.
     */
    public function run(): void
    {
        if (! Schema::hasTable('cmdb_custom_lists') || ! Schema::hasColumn('cmdb_rack_mounts', 'parent_mount_id')) {
            throw new RuntimeException('Run php artisan migrate before seeding the CMDB demonstration.');
        }

        Model::withoutEvents(function (): void {
            DB::transaction(function (): void {
                $this->createLocationsAndOwners();
                $this->createTypes();
                $this->createEquipment();
                $this->createApplicationsAndServices();
                $this->createRelationships();
                $this->createIncidentAndHistoryExamples();
            });
        });
        Statuslabel::clearIdCache();
        $this->command?->info('CMDB-DEMO is ready. Search for CMDB-DEMO in CMDB objects, locations, custom lists and server rooms.');
        $this->command?->info('Existing records were preserved. Demo owners are disabled and have no login credentials to distribute.');
    }

    private function createLocationsAndOwners(): void
    {
        $this->company = $this->model(Company::class, ['name' => $this->name('Demonstration')]);
        foreach ([
            'hq' => ['Main Office', null], 'hq-room' => ['Main Data Centre', 'hq'],
            'branch' => ['Field Office', null], 'branch-room' => ['Field Network Room', 'branch'],
        ] as $key => [$label, $parent]) {
            $this->locations[$key] = $this->model(Location::class, ['name' => $this->name($label), 'company_id' => $this->company->id], [
                'parent_id' => $parent ? $this->locations[$parent]->id : null,
                'is_warehouse' => false, 'notes' => 'بيانات تجريبية لعرض بنية CMDB على staging.',
            ]);
        }
        $this->department = $this->model(Department::class, ['name' => $this->name('Information Technology'), 'company_id' => $this->company->id]);
        foreach (['infrastructure' => 'Infrastructure', 'network' => 'Network Operations', 'applications' => 'Business Applications'] as $key => $label) {
            $subdepartment = $this->model(Department::class, ['name' => $this->name($label), 'company_id' => $this->company->id], ['parent_id' => $this->department->id]);
            $owner = $this->model(User::class, ['username' => 'cmdb.demo.'.$key], [
                'first_name' => self::PREFIX, 'last_name' => $label, 'display_name' => $this->name($label.' owner'),
                'email' => 'cmdb-demo-'.$key.'@example.invalid', 'password' => Hash::make(Str::random(64)),
                'activated' => false, 'permissions' => '{}', 'locale' => 'en-US',
                'location_id' => $this->locations['hq']->id, 'department_id' => $subdepartment->id,
                'notes' => 'جهة مسؤولية تجريبية فقط. الحساب غير مفعل ولا يمتلك صلاحيات دخول.',
            ]);
            $this->row('company_user', ['user_id' => $owner->id, 'company_id' => $this->company->id]);
            $this->owners[$key] = $owner;
        }
    }

    private function createTypes(): void
    {
        $lists = [];
        foreach ([
            'environment' => ['Environment', ['Production', 'Staging', 'Disaster recovery']],
            'os' => ['Operating system', ['Linux', 'Windows Server', 'Hypervisor']],
            'role' => ['Network role', ['Core switch', 'Access switch', 'Firewall', 'Router']],
            'tier' => ['Service tier', ['Gold - 24x7', 'Silver - business hours', 'Bronze - best effort']],
        ] as $key => [$label, $values]) {
            $lists[$key] = $this->model(CmdbCustomList::class, ['name' => $this->name($label)], [
                'description' => 'قائمة تجريبية مشتركة بين أنواع عناصر CMDB.', 'values' => $values,
            ]);
        }
        $environment = ['name' => 'Environment', 'type' => 'list', 'list_id' => $lists['environment']->id, 'required' => true];
        $os = ['name' => 'Operating system', 'type' => 'list', 'list_id' => $lists['os']->id, 'required' => true];
        $hostname = ['name' => 'Hostname', 'type' => 'text', 'required' => true];
        $managed = ['name' => 'Monitoring enabled', 'type' => 'checkbox', 'required' => true];
        $definitions = [
            'server' => ['Physical server', 'fas fa-server', false, [$hostname, $environment, $os, $managed,
                ['name' => 'Management IP', 'type' => 'text', 'required' => true], ['name' => 'RAM GiB', 'type' => 'number', 'required' => true],
                ['name' => 'Installed on', 'type' => 'date'], ['name' => 'Installation notes', 'type' => 'textarea']]],
            'network' => ['Network device', 'fas fa-network-wired', false, [$hostname, $environment, $managed,
                ['name' => 'Management IP', 'type' => 'text', 'required' => true],
                ['name' => 'Network role', 'type' => 'list', 'list_id' => $lists['role']->id, 'required' => true],
                ['name' => 'Ports', 'type' => 'number']]],
            'power' => ['Power system', 'fas fa-plug', false, [$environment, $managed,
                ['name' => 'Capacity VA', 'type' => 'number', 'required' => true], ['name' => 'Battery test passed', 'type' => 'checkbox']]],
            'vm' => ['Virtual machine', 'fas fa-diagram-project', false, [$hostname, $environment, $os,
                ['name' => 'vCPU', 'type' => 'number', 'required' => true], ['name' => 'RAM GiB', 'type' => 'number', 'required' => true],
                ['name' => 'Backup enabled', 'type' => 'checkbox', 'required' => true], ['name' => 'IP address', 'type' => 'text']]],
            'database' => ['Database', 'fas fa-database', false, [$environment,
                ['name' => 'Engine', 'type' => 'text', 'required' => true], ['name' => 'Port', 'type' => 'number', 'required' => true],
                ['name' => 'Replication enabled', 'type' => 'checkbox', 'required' => true]]],
            'application' => ['Business application', 'fas fa-globe', false, [$environment,
                ['name' => 'Application URL', 'type' => 'url', 'required' => true], ['name' => 'Version', 'type' => 'text', 'required' => true],
                ['name' => 'Single sign-on', 'type' => 'checkbox', 'required' => true]]],
            'service' => ['IT service', 'fas fa-cloud', true, [
                ['name' => 'Service tier', 'type' => 'list', 'list_id' => $lists['tier']->id, 'required' => true],
                ['name' => 'Business owner', 'type' => 'text', 'required' => true], ['name' => 'Recovery target hours', 'type' => 'number'],
                ['name' => 'External facing', 'type' => 'checkbox', 'required' => true]]],
        ];
        foreach ($definitions as $key => [$name, $icon, $service, $schema]) {
            $this->types[$key] = $this->model(CmdbObjectType::class, ['name' => $this->name($name)], [
                'icon' => $icon, 'is_service' => $service, 'schema_definition' => $schema,
                'description' => 'نوع تجريبي يتضمن حقولاً إلزامية وقوائم مشتركة وقيم True وFalse.',
                'default_location_id' => $this->locations['hq']->id, 'default_sublocation_id' => $this->locations['hq-room']->id,
                'default_department_id' => $this->department->id,
            ]);
        }
    }

    private function createEquipment(): void
    {
        $status = $this->model(Statuslabel::class, ['name' => $this->name('In service')], ['deployable' => 1, 'pending' => 0, 'archived' => 0]);
        $manufacturer = $this->model(Manufacturer::class, ['name' => $this->name('Lab equipment')]);
        $root = $this->model(Category::class, ['name' => $this->name('Infrastructure'), 'category_type' => 'asset']);
        $models = [];
        foreach (['server' => 'Rack server 2U', 'network' => 'Network appliance 1U', 'power' => 'Rack UPS'] as $key => $label) {
            $category = $this->model(Category::class, ['name' => $this->name($label), 'category_type' => 'asset'], ['parent_id' => $root->id]);
            $models[$key] = $this->model(AssetModel::class, ['name' => $this->name($label), 'model_number' => self::PREFIX.'-'.strtoupper($key)], [
                'category_id' => $category->id, 'manufacturer_id' => $manufacturer->id, 'eol' => 60,
            ]);
        }
        $racks = [];
        foreach (['hq' => ['Main server room', ['compute' => 'Compute rack', 'network' => 'Network rack']], 'branch' => ['Field server room', ['branch' => 'Field rack']]] as $site => [$name, $entries]) {
            $room = $this->row('cmdb_server_rooms', ['name' => $this->name($name), 'location_id' => $this->locations[$site.'-room']->id]);
            foreach ($entries as $key => $label) {
                $racks[$key] = $this->row('cmdb_racks', ['room_id' => $room->id, 'name' => $this->name($label)], [
                    'capacity' => 24, 'grid_row' => 1, 'grid_col' => count($racks) + 1,
                ]);
            }
        }
        $equipment = [
            'HQ-HV-01' => ['server', 'hq', 'compute', 6, 2, 'operational', 'critical'],
            'HQ-HV-02' => ['server', 'hq', 'compute', 9, 2, 'operational', 'high'],
            'HQ-BACKUP-01' => ['server', 'hq', 'compute', 12, 2, 'maintenance', 'high'],
            'HQ-CORE-01' => ['network', 'hq', 'network', 20, 1, 'operational', 'critical'],
            'HQ-FW-01' => ['network', 'hq', 'network', 18, 1, 'operational', 'critical'],
            'HQ-UPS-01' => ['power', 'hq', 'compute', 1, 3, 'operational', 'high'],
            'FIELD-EDGE-01' => ['network', 'branch', 'branch', 12, 1, 'down', 'high'],
            'FIELD-DR-01' => ['server', 'branch', 'branch', 5, 2, 'operational', 'high'],
            'FIELD-UPS-01' => ['power', 'branch', 'branch', 1, 2, 'degraded', 'medium'],
        ];
        foreach ($equipment as $code => [$kind, $site, $rack, $unit, $height, $state, $criticality]) {
            $owner = $kind === 'network' ? 'network' : 'infrastructure';
            $asset = $this->model(Asset::class, ['asset_tag' => self::PREFIX.'-'.$code], [
                'name' => $this->name($code), 'serial' => self::PREFIX.'-SERIAL-'.$code,
                'model_id' => $models[$kind]->id, 'status_id' => $status->id, 'company_id' => $this->company->id,
                'location_id' => $this->locations[$site.'-room']->id, 'rtd_location_id' => $this->locations[$site.'-room']->id,
                'assigned_type' => Location::class, 'assigned_to' => $this->locations[$site.'-room']->id,
                'last_checkout' => now()->subDays(30)->format('Y-m-d H:i:s'),
                'notes' => 'أصل تجريبي لعرض الرفوف وربط CMDB. لا يمثل جهازاً فعلياً.',
            ]);
            $this->assets[$code] = $asset;
            $attributes = ['Environment' => $site === 'hq' ? 'Production' : 'Disaster recovery', 'Monitoring enabled' => true];
            if ($kind === 'server') {
                $attributes += ['Hostname' => strtolower($code), 'Operating system' => $code === 'HQ-BACKUP-01' ? 'Linux' : 'Hypervisor',
                    'Management IP' => '192.0.2.'.(10 + count($this->assets)), 'RAM GiB' => 128,
                    'Installed on' => now()->subMonths(6)->toDateString(), 'Installation notes' => 'توصيل شبكتين ومصدري طاقة للتوضيح.'];
            } elseif ($kind === 'network') {
                $attributes += ['Hostname' => strtolower($code), 'Management IP' => '192.0.2.'.(10 + count($this->assets)),
                    'Network role' => $code === 'HQ-CORE-01' ? 'Core switch' : ($code === 'HQ-FW-01' ? 'Firewall' : 'Router'), 'Ports' => 24];
            } else {
                $attributes += ['Capacity VA' => 3000, 'Battery test passed' => $state !== 'degraded'];
            }
            $this->object($code, $kind, $site, $owner, $attributes, $state, $criticality);
            $this->mounts[$code] = $this->row('cmdb_rack_mounts', ['kind' => 'asset', 'device_id' => $asset->id, 'piece' => 1], [
                'rack_id' => $racks[$rack]->id, 'start_u' => $unit, 'height_u' => $height, 'physical_asset_id' => $asset->id,
                'custom_name' => $this->name($code), 'manifest' => "Port 1 → Core network\nPower A → UPS\nManagement → VLAN 10",
                'notes' => 'موضع الأصل الفعلي. العناصر التابعة تظهر تحته ولا تشغل وحدات U إضافية.',
            ]);
            $this->installObject($code, $code);
        }
        $this->createComponents($manufacturer);
    }

    private function createComponents(Manufacturer $manufacturer): void
    {
        $category = $this->model(Category::class, ['name' => $this->name('Server components'), 'category_type' => 'component']);
        foreach ([
            'RAM-32GB' => ['32 GiB memory module', 12, ['HQ-HV-01', 'HQ-HV-02', 'FIELD-DR-01']],
            'SSD-960GB' => ['960 GB SSD', 8, ['HQ-HV-01', 'HQ-HV-02', 'HQ-BACKUP-01']],
        ] as $code => [$label, $quantity, $hosts]) {
            $stock = $this->model(Component::class, ['name' => $this->name($label)], [
                'model_number' => self::PREFIX.'-'.$code, 'qty' => $quantity, 'category_id' => $category->id,
                'company_id' => $this->company->id, 'manufacturer_id' => $manufacturer->id, 'location_id' => $this->locations['hq-room']->id,
                'notes' => 'مخزون تجريبي. كل عملية تركيب مرتبطة بالأصل المستلم للمكوّن.',
            ]);
            foreach ($hosts as $host) {
                $assignment = $this->row('components_assets', ['component_id' => $stock->id, 'asset_id' => $this->assets[$host]->id], [
                    'assigned_qty' => 2, 'created_by' => $this->owners['infrastructure']->id, 'created_at' => now()->subDays(20),
                    'note' => self::PREFIX.' | Demonstration installation',
                ]);
                for ($piece = 1; $piece <= min(2, (int) $assignment->assigned_qty); $piece++) {
                    $this->attachment('component', $assignment->id, $host, $this->name($label).' #'.$piece, $piece);
                }
            }
        }
    }

    private function createApplicationsAndServices(): void
    {
        foreach ([
            'HQ-APP-01' => ['HQ-HV-01', 'hq', 'Linux', 8, 32, true],
            'HQ-APP-02' => ['HQ-HV-02', 'hq', 'Linux', 4, 16, true],
            'HQ-DB-01' => ['HQ-HV-01', 'hq', 'Linux', 8, 64, true],
            'HQ-IDENTITY-01' => ['HQ-HV-02', 'hq', 'Windows Server', 4, 16, true],
            'HQ-MONITOR-01' => ['HQ-HV-02', 'hq', 'Linux', 2, 8, false],
            'FIELD-APP-DR' => ['FIELD-DR-01', 'branch', 'Linux', 4, 16, true],
        ] as $code => [$host, $site, $os, $cpu, $memory, $backup]) {
            $this->object($code, 'vm', $site, 'infrastructure', [
                'Hostname' => strtolower($code), 'Environment' => $site === 'hq' ? 'Production' : 'Disaster recovery',
                'Operating system' => $os, 'vCPU' => $cpu, 'RAM GiB' => $memory, 'Backup enabled' => $backup,
                'IP address' => '198.51.100.'.(10 + count($this->objects)),
            ]);
            $this->installObject($code, $host);
        }
        foreach (['Inventory database' => 'inventory', 'Helpdesk database' => 'helpdesk'] as $name => $schema) {
            $this->object($name, 'database', 'hq', 'applications', ['Environment' => 'Production', 'Engine' => 'PostgreSQL / '.$schema, 'Port' => 5432, 'Replication enabled' => true]);
            $this->installObject($name, 'HQ-HV-01');
        }
        foreach (['Inventory application' => ['inventory', 'HQ-HV-01', true], 'Helpdesk application' => ['helpdesk', 'HQ-HV-02', true], 'Employee portal' => ['portal', 'HQ-HV-02', false]] as $name => [$host, $asset, $sso]) {
            $this->object($name, 'application', 'hq', 'applications', [
                'Environment' => 'Production', 'Application URL' => 'https://'.$host.'.example.invalid', 'Version' => '1.4.0', 'Single sign-on' => $sso,
            ]);
            $this->installObject($name, $asset);
        }
        foreach ([
            'Asset management service' => ['hq', 'Gold - 24x7', 'Asset management team', false, 'operational'],
            'Employee self-service' => ['hq', 'Silver - business hours', 'Human resources', false, 'operational'],
            'Field connectivity' => ['branch', 'Gold - 24x7', 'Field operations', true, 'degraded'],
        ] as $name => [$site, $tier, $owner, $external, $state]) {
            $this->object($name, 'service', $site, 'applications', [
                'Service tier' => $tier, 'Business owner' => $owner, 'Recovery target hours' => 4, 'External facing' => $external,
            ], $state, 'critical');
        }
        $this->object('Field network expansion', 'network', 'branch', 'network', [
            'Hostname' => 'field-access-planned', 'Environment' => 'Staging', 'Monitoring enabled' => false,
            'Management IP' => '203.0.113.25', 'Network role' => 'Access switch', 'Ports' => 48,
        ], 'planned', 'low');
    }

    private function createRelationships(): void
    {
        $definitions = [
            'Depends On' => ['يعتمد على', '#c05836', 'dashed', 'forward', 'reverse'],
            'Hosted On' => ['مستضاف على', '#7358ba', 'solid', 'forward', 'reverse'],
            'Runs On' => ['يعمل على', '#148274', 'solid', 'forward', 'reverse'],
            'Connected To' => ['متصل بـ', '#4379ad', 'solid', 'both', 'ignore'],
            'Powered By' => ['يتغذى بالكهرباء من', '#b77919', 'dashed', 'forward', 'reverse'],
            'Backup For' => ['احتياطي لـ', '#21855c', 'dotted', 'forward', 'ignore'],
        ];
        $relations = [];
        foreach ($definitions as $name => [$arabic, $color, $style, $direction, $impact]) {
            $relations[$name] = $this->row('cmdb_relationship_types', ['name' => $name], [
                'name_ar' => $arabic, 'color' => $color, 'line_style' => $style, 'direction' => $direction, 'impact' => $impact,
            ]);
        }
        $links = [
            ['Asset management service', 'Inventory application', 'Depends On'],
            ['Asset management service', 'Helpdesk application', 'Depends On'],
            ['Employee self-service', 'Employee portal', 'Depends On'],
            ['Field connectivity', 'FIELD-EDGE-01', 'Depends On'],
            ['Inventory application', 'Inventory database', 'Depends On'],
            ['Helpdesk application', 'Helpdesk database', 'Depends On'],
            ['Employee portal', 'HQ-IDENTITY-01', 'Depends On'],
            ['Inventory application', 'HQ-APP-01', 'Runs On'], ['Helpdesk application', 'HQ-APP-02', 'Runs On'],
            ['Employee portal', 'HQ-APP-02', 'Runs On'], ['Inventory database', 'HQ-DB-01', 'Runs On'], ['Helpdesk database', 'HQ-DB-01', 'Runs On'],
            ['HQ-APP-01', 'HQ-HV-01', 'Hosted On'], ['HQ-DB-01', 'HQ-HV-01', 'Hosted On'],
            ['HQ-APP-02', 'HQ-HV-02', 'Hosted On'], ['HQ-IDENTITY-01', 'HQ-HV-02', 'Hosted On'], ['HQ-MONITOR-01', 'HQ-HV-02', 'Hosted On'],
            ['FIELD-APP-DR', 'FIELD-DR-01', 'Hosted On'], ['FIELD-APP-DR', 'HQ-APP-01', 'Backup For'],
            ['HQ-HV-01', 'HQ-CORE-01', 'Connected To'], ['HQ-HV-02', 'HQ-CORE-01', 'Connected To'], ['HQ-BACKUP-01', 'HQ-CORE-01', 'Connected To'],
            ['HQ-CORE-01', 'HQ-FW-01', 'Connected To'], ['HQ-FW-01', 'FIELD-EDGE-01', 'Connected To'],
            ['FIELD-EDGE-01', 'FIELD-DR-01', 'Connected To'],
            ['HQ-HV-01', 'HQ-UPS-01', 'Powered By'], ['HQ-HV-02', 'HQ-UPS-01', 'Powered By'], ['HQ-BACKUP-01', 'HQ-UPS-01', 'Powered By'],
            ['HQ-CORE-01', 'HQ-UPS-01', 'Powered By'], ['HQ-FW-01', 'HQ-UPS-01', 'Powered By'],
            ['FIELD-DR-01', 'FIELD-UPS-01', 'Powered By'], ['FIELD-EDGE-01', 'FIELD-UPS-01', 'Powered By'],
        ];
        foreach ($links as [$from, $to, $type]) {
            $this->row('cmdb_object_relations', ['parent_id' => $this->objects[$from]->id, 'child_id' => $this->objects[$to]->id], [
                'relationship_type_id' => $relations[$type]->id, 'relation_type' => $type, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function createIncidentAndHistoryExamples(): void
    {
        $owner = $this->owners['network']->id;
        $this->row('cmdb_incidents', ['object_id' => $this->objects['FIELD-EDGE-01']->id, 'description' => $this->name('Field uplink outage / انقطاع تجريبي لاتصال الفرع')], [
            'priority' => 'high', 'started_at' => now()->subHours(2), 'assigned_to' => $owner, 'created_by' => $owner,
            'root_cause' => 'سيناريو عرض لتتبع أثر تعطل الموجّه على خدمة الاتصال بالفرع.', 'created_at' => now()->subHours(2), 'updated_at' => now(),
        ]);
        $this->row('cmdb_incidents', ['object_id' => $this->objects['Inventory application']->id, 'description' => $this->name('Resolved application latency / بطء تجريبي تمت معالجته')], [
            'priority' => 'medium', 'started_at' => now()->subDays(2)->subMinutes(45), 'ended_at' => now()->subDays(2),
            'assigned_to' => $this->owners['applications']->id, 'created_by' => $this->owners['applications']->id, 'closed_by' => $this->owners['applications']->id,
            'root_cause' => 'ارتفاع مؤقت في زمن تنفيذ استعلامات التقرير التجريبي.', 'solution' => 'تحسين الاستعلام وإعادة اختبار التطبيق بنجاح.',
            'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2),
        ]);
        $item = $this->objects['Inventory application'];
        $snapshot = $item->configuration();
        $snapshot['attributes']['Version'] = '1.3.0';
        $this->row('cmdb_versions', ['object_id' => $item->id, 'changed_by' => $this->owners['applications']->id], [
            'site_id' => $item->sublocation_id ?: $item->location_id, 'snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now()->subDay(),
        ]);
        foreach ($this->objects as $object) {
            $this->model(Actionlog::class, ['item_type' => CmdbObject::class, 'item_id' => $object->id, 'action_type' => 'create', 'note' => self::PREFIX.' | Demonstration configuration'], [
                'created_by' => $object->created_by, 'created_at' => $object->created_at,
            ]);
        }
    }

    /** @param array<string, mixed> $attributes */
    private function object(string $label, string $kind, string $site, string $owner, array $attributes, string $state = 'operational', string $criticality = 'high'): CmdbObject
    {
        $object = $this->model(CmdbObject::class, ['name' => $this->name($label)], [
            'type_id' => $this->types[$kind]->id, 'location_id' => $this->locations[$site]->id, 'sublocation_id' => $this->locations[$site.'-room']->id,
            'department_id' => $this->department->id, 'subdepartment_id' => $this->owners[$owner]->department_id,
            'responsible_id' => $this->owners[$owner]->id, 'created_by' => $this->owners[$owner]->id,
            'attributes' => $attributes, 'operational_status' => $state, 'criticality' => $criticality,
            'pre_incident_status' => $state === 'down' ? 'operational' : null, 'incident_controls_status' => $state === 'down',
            'notes' => 'عنصر تجريبي لعرض البنية والعلاقات وتحليل الأثر. جميع العناوين والقيم افتراضية.',
        ]);
        $this->objects[$label] = $object;

        return $object;
    }

    private function installObject(string $object, string $asset): void
    {
        $this->row('asset_cmdb_object', ['cmdb_object_id' => $this->objects[$object]->id, 'asset_id' => $this->assets[$asset]->id], ['created_at' => now(), 'updated_at' => now()]);
        $this->attachment('object', $this->objects[$object]->id, $asset, $this->objects[$object]->name);
    }

    private function attachment(string $kind, int $device, string $host, string $name, int $piece = 1): void
    {
        $parent = $this->mounts[$host];
        $this->row('cmdb_rack_mounts', ['kind' => $kind, 'device_id' => $device, 'piece' => $piece], [
            'parent_mount_id' => $parent->id, 'rack_id' => $parent->rack_id, 'start_u' => $parent->start_u, 'height_u' => $parent->height_u,
            'custom_name' => $name, 'notes' => 'تركيب تجريبي تابع للأصل الحاضن، دون استهلاك U إضافية.',
        ]);
    }

    private function name(string $label): string
    {
        return self::PREFIX.' | '.$label;
    }

    /**
     * @template TModel of Model
     * @param class-string<TModel> $class
     * @param array<string, mixed> $identity
     * @param array<string, mixed> $values
     * @return TModel
     */
    private function model(string $class, array $identity, array $values = []): Model
    {
        $model = $class::withoutGlobalScopes()->where($identity)->first();
        if ($model) {
            return $model;
        }
        $model = new $class;
        $model->forceFill($identity + $values);
        if (! $model->save()) {
            throw new RuntimeException('Could not create CMDB demonstration record for '.$class.'.');
        }

        return $model;
    }

    /**
     * @param array<string, mixed> $identity
     * @param array<string, mixed> $values
     */
    private function row(string $table, array $identity, array $values = []): object
    {
        $query = DB::table($table);
        $existing = (clone $query)->where($identity)->first();
        if ($existing) {
            return $existing;
        }
        $id = $query->insertGetId($identity + $values);

        return DB::table($table)->find($id);
    }
}

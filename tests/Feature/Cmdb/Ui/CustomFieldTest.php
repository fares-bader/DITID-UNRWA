<?php

namespace Tests\Feature\Cmdb\Ui;

use App\Models\CmdbCustomList;
use App\Models\CmdbObject;
use App\Models\CmdbObjectType;
use App\Models\User;
use Tests\TestCase;

class CustomFieldTest extends TestCase
{
    public function test_object_type_supports_boolean_and_shared_list_fields(): void
    {
        $list = CmdbCustomList::factory()->create(['name' => 'Environment']);
        $this->actingAs(User::factory()->superuser()->create());
        $this->get(route('cmdb.types.create'))->assertOk()->assertSee('value="checkbox"', false)->assertSee('value="list"', false)->assertSee($list->name);
        $payload = ['name' => 'Virtual server', 'field_name' => ['Enabled', 'Environment'], 'field_type' => ['checkbox', 'list'], 'field_list_id' => ['', $list->id]];
        $this->post(route('cmdb.types.store'), $payload)->assertSessionHasNoErrors();
        $type = CmdbObjectType::where('name', 'Virtual server')->sole();
        $this->assertSame([['name' => 'Enabled', 'type' => 'checkbox'], ['name' => 'Environment', 'type' => 'list', 'list_id' => $list->id]], $type->schema_definition);
        $this->get(route('cmdb.types.edit', $type))->assertOk()->assertSee('name="field_list_id[]"', false);
        $this->post(route('cmdb.types.update', $type), ['name' => 'Edited server'] + $payload)->assertSessionHasNoErrors();
        $this->assertSame($list->id, $type->refresh()->schema_definition[1]['list_id']);
    }

    public function test_types_reject_missing_or_deleted_lists_and_invalid_field_types(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $data = ['name' => 'Invalid type', 'field_name' => ['Environment'], 'field_type' => ['list']];
        $this->post(route('cmdb.types.store'), $data)->assertSessionHasErrors('field_list_id.0');
        $list = CmdbCustomList::factory()->create();
        $list->delete();
        $this->post(route('cmdb.types.store'), $data + ['field_list_id' => [$list->id]])->assertSessionHasErrors('field_list_id.0');
        $this->post(route('cmdb.types.store'), ['field_type' => ['bogus']] + $data)->assertSessionHasErrors('field_type.0');
        $this->post(route('cmdb.types.store'), ['field_name' => ['A', 'A'], 'field_type' => ['text', 'text']] + $data)->assertSessionHasErrors('field_name.0');
        $this->assertSame(0, CmdbObjectType::count());
    }

    public function test_objects_save_actual_booleans_and_validate_list_membership(): void
    {
        $list = CmdbCustomList::factory()->create();
        $type = CmdbObjectType::factory()->create(['schema_definition' => [
            ['name' => 'Backup.enabled', 'type' => 'checkbox'], ['name' => 'Environment', 'type' => 'list', 'list_id' => $list->id],
        ]]);
        $this->actingAs(User::factory()->superuser()->create());
        $data = ['name' => 'Server 1', 'type_id' => $type->id];
        $this->get(route('cmdb.objects.create'))->assertOk()->assertSee('Production')->assertSee('type: \'checkbox\'', false);
        $this->post(route('cmdb.objects.store'), $data + ['dynamic_fields' => ['Backup.enabled' => '1', 'Environment' => 'Production']])->assertSessionHasNoErrors();
        $item = CmdbObject::sole();
        $this->assertTrue($item->attributes['Backup.enabled']);
        $this->assertSame('Production', $item->attributes['Environment']);
        $this->put(route('cmdb.objects.update', $item), $data + ['dynamic_fields' => ['Backup.enabled' => '0', 'Environment' => 'Testing']])->assertSessionHasNoErrors();
        $this->assertFalse($item->refresh()->attributes['Backup.enabled']);
        $this->get(route('cmdb.objects.show', $item))->assertOk()->assertSee(trans('cmdb.boolean_false'))->assertSee('Testing');
        $this->get(route('cmdb.objects.index'))->assertOk()->assertSee(trans('cmdb.boolean_false'));
        $this->post(route('cmdb.objects.store'), $data + ['dynamic_fields' => ['Backup.enabled' => 'maybe', 'Environment' => 'Other']])->assertSessionHasErrors(['dynamic_fields.Backup.enabled', 'dynamic_fields.Environment']);
        $this->assertSame(1, CmdbObject::count());
    }

    public function test_required_settings_are_saved_restored_and_can_be_disabled(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $payload = [
            'name' => 'Required settings', 'field_name' => ['Hostname', 'Enabled', 'Notes'],
            'field_type' => ['text', 'checkbox', 'textarea'], 'field_required' => ['1', '0', '1'],
        ];
        $this->post(route('cmdb.types.store'), $payload)->assertSessionHasNoErrors();
        $type = CmdbObjectType::where('name', $payload['name'])->sole();
        $this->assertTrue($type->schema_definition[0]['required']);
        $this->assertFalse($type->schema_definition[1]['required'] ?? false);
        $this->assertTrue($type->schema_definition[2]['required']);
        $response = $this->get(route('cmdb.types.edit', $type))->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(3, $xpath->query('//input[@name="field_required[]"]')->length);
        $this->assertSame(2, $xpath->query('//input[contains(@class,"field-required-toggle")][@checked]')->length);
        $this->assertSame(1, $xpath->query('//input[@id="field-required-0"][@checked]')->length);
        $this->assertSame(0, $xpath->query('//input[@id="field-required-1"][@checked]')->length);
        $this->get(route('cmdb.types.show', $type))->assertOk()->assertSee(trans('cmdb.field_required'));
        $this->post(route('cmdb.types.update', $type), ['field_required' => ['0', '0', '0']] + $payload)->assertSessionHasNoErrors();
        foreach ($type->refresh()->schema_definition as $field) {
            $this->assertFalse($field['required'] ?? false);
        }
        $this->post(route('cmdb.types.update', $type), ['field_required' => ['invalid', '0', '0']] + $payload)->assertSessionHasErrors('field_required.0');
    }

    public function test_required_fields_of_every_type_reject_missing_and_empty_values_on_create_and_update(): void
    {
        $list = CmdbCustomList::factory()->create();
        $schema = [
            ['name' => 'Host.name', 'type' => 'text', 'required' => true],
            ['name' => 'Notes', 'type' => 'textarea', 'required' => true],
            ['name' => 'Capacity', 'type' => 'number', 'required' => true],
            ['name' => 'Installed', 'type' => 'date', 'required' => true],
            ['name' => 'Website', 'type' => 'url', 'required' => true],
            ['name' => 'Environment', 'type' => 'list', 'required' => true, 'list_id' => $list->id],
            ['name' => 'Enabled', 'type' => 'checkbox', 'required' => true],
        ];
        $type = CmdbObjectType::factory()->create(['schema_definition' => $schema]);
        $this->actingAs(User::factory()->superuser()->create());
        $payload = ['name' => 'Required server', 'type_id' => $type->id];
        $errorKeys = array_map(fn (array $field): string => 'dynamic_fields.'.$field['name'], $schema);
        $this->post(route('cmdb.objects.store'), $payload)->assertSessionHasErrors($errorKeys);
        $this->post(route('cmdb.objects.store'), $payload + ['dynamic_fields' => array_fill_keys(array_column($schema, 'name'), '')])->assertSessionHasErrors($errorKeys);
        $this->assertSame(0, CmdbObject::count());
        $values = [
            'Host.name' => '0', 'Notes' => 'Configured', 'Capacity' => '0', 'Installed' => '2026-12-29',
            'Website' => 'https://example.org', 'Environment' => 'Production', 'Enabled' => '0',
        ];
        $this->post(route('cmdb.objects.store'), $payload + ['dynamic_fields' => $values])->assertSessionHasNoErrors();
        $object = CmdbObject::sole();
        $this->assertSame('0', $object->attributes['Host.name']);
        $this->assertFalse($object->attributes['Enabled']);
        $this->get(route('cmdb.objects.edit', $object))->assertOk()->assertSee('Host.name')->assertSee(trans('cmdb.required_boolean_help'));
        $this->put(route('cmdb.objects.update', $object), $payload)->assertSessionHasErrors($errorKeys);
        $this->put(route('cmdb.objects.update', $object), $payload + ['dynamic_fields' => ['Host.name' => 'Changed']])->assertSessionHasErrors(array_slice($errorKeys, 1));
        $this->assertSame('0', $object->refresh()->attributes['Host.name']);
        $this->put(route('cmdb.objects.update', $object), $payload + ['dynamic_fields' => ['Host.name' => 'Updated', 'Enabled' => true] + $values])->assertSessionHasNoErrors();
        $this->assertTrue($object->refresh()->attributes['Enabled']);
        $this->assertSame('Updated', $object->attributes['Host.name']);
    }

    public function test_turning_an_existing_field_required_preserves_records_and_applies_to_the_next_save(): void
    {
        $type = CmdbObjectType::factory()->create(['schema_definition' => [['name' => 'Hostname', 'type' => 'text']]]);
        $object = CmdbObject::factory()->create(['type_id' => $type->id, 'attributes' => ['Legacy' => 'Keep this value']]);
        $this->actingAs(User::factory()->superuser()->create());
        $payload = ['name' => $object->name, 'type_id' => $type->id];
        $this->put(route('cmdb.objects.update', $object), $payload)->assertSessionHasNoErrors();
        $this->post(route('cmdb.types.update', $type), ['name' => $type->name, 'field_name' => ['Hostname'], 'field_type' => ['text'], 'field_required' => ['1']])->assertSessionHasNoErrors();
        $this->get(route('cmdb.objects.show', $object))->assertOk()->assertSee('Keep this value');
        $this->put(route('cmdb.objects.update', $object), $payload)->assertSessionHasErrors('dynamic_fields.Hostname');
        $this->assertSame(['Legacy' => 'Keep this value'], $object->refresh()->attributes);
        $this->put(route('cmdb.objects.update', $object), $payload + ['dynamic_fields' => ['Hostname' => 'server-1']])->assertSessionHasNoErrors();
        $this->assertSame(['Legacy' => 'Keep this value', 'Hostname' => 'server-1'], $object->refresh()->attributes);
    }

    public function test_required_configuration_is_preserved_after_a_type_validation_error(): void
    {
        $this->actingAs(User::factory()->superuser()->create());
        $create = route('cmdb.types.create');
        $this->from($create)->post(route('cmdb.types.store'), [
            'field_name' => ['Required text', 'Optional text'], 'field_type' => ['text', 'text'], 'field_required' => ['1', '0'],
        ])->assertSessionHasErrors('name')->assertRedirect($create);
        $response = $this->get($create)->assertOk();
        $document = new \DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
        $xpath = new \DOMXPath($document);
        $this->assertSame(1, $xpath->query('//input[@id="field-required-0"][@checked]')->length);
        $this->assertSame(0, $xpath->query('//input[@id="field-required-1"][@checked]')->length);
    }

    public function test_unchecked_defaults_and_existing_list_values_are_preserved(): void
    {
        $list = CmdbCustomList::factory()->create(['values' => ['Old', 'New']]);
        $type = CmdbObjectType::factory()->create(['schema_definition' => [
            ['name' => 'Enabled', 'type' => 'checkbox'], ['name' => 'Environment', 'type' => 'list', 'list_id' => $list->id],
        ]]);
        $this->actingAs(User::factory()->superuser()->create());
        $data = ['name' => 'Server 2', 'type_id' => $type->id];
        $this->post(route('cmdb.objects.store'), $data + ['dynamic_fields' => ['Environment' => 'Old']])->assertSessionHasNoErrors();
        $item = CmdbObject::sole();
        $this->assertFalse($item->attributes['Enabled']);
        $list->update(['values' => ['New']]);
        $this->get(route('cmdb.objects.edit', $item))->assertOk()->assertSee('Old')->assertSee('New');
        $this->put(route('cmdb.objects.update', $item), $data + ['dynamic_fields' => ['Enabled' => 0, 'Environment' => 'Old']])->assertSessionHasNoErrors();
        $this->post(route('cmdb.objects.store'), $data + ['dynamic_fields' => ['Environment' => 'Old']])->assertSessionHasErrors('dynamic_fields.Environment');
        $this->post(route('cmdb.objects.store'), $data + ['dynamic_fields' => ['Environment' => 'New']])->assertSessionHasNoErrors();
    }
}

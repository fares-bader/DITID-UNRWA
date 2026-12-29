<?php

namespace Tests\Feature\Assets\Ui;

use App\Models\Asset;
use App\Models\AssetModel;
use App\Models\CustomField;
use App\Models\CustomFieldset;
use App\Models\User;
use Tests\TestCase;

class CustomFieldSelectLayoutTest extends TestCase
{
    public function test_custom_list_fields_fill_their_column_and_have_matching_labels_on_asset_forms(): void
    {
        $this->markIncompleteIfMySQL('Custom Fields tests do not work on MySQL');
        $field = CustomField::factory()->create([
            'name' => 'Asset condition', 'element' => 'listbox', 'field_values' => "New\nUsed",
            'display_checkout' => 1, 'display_checkin' => 1, 'display_audit' => 1,
        ]);
        $field->refresh();
        $fieldset = CustomFieldset::factory()->create();
        $fieldset->fields()->attach($field, ['order' => 1, 'required' => false]);
        $model = AssetModel::factory()->create(['fieldset_id' => $fieldset->id]);
        $asset = Asset::factory()->create(['model_id' => $model->id]);
        $checked = Asset::factory()->assignedToUser()->create(['model_id' => $model->id]);
        $this->actingAs(User::factory()->superuser()->create());
        foreach ([['hardware.edit', $asset], ['hardware.checkout.create', $asset], ['hardware.checkin.create', $checked], ['asset.audit.create', $checked]] as [$route, $item]) {
            $response = $this->get(route($route, $item))->assertOk();
            $document = new \DOMDocument;
            @$document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
            $xpath = new \DOMXPath($document);
            $select = $xpath->query('//fieldset[@name="custom-fields"]//select[@name="'.$field->db_column_name().'"]')->item(0);
            $this->assertNotNull($select);
            $this->assertSame($field->db_column_name(), $select->getAttribute('id'));
            $this->assertSame('100%', $select->getAttribute('data-width'));
            $this->assertStringContainsString('width: 100%', $select->getAttribute('style'));
            $this->assertSame(1, $xpath->query('//label[@for="'.$field->db_column_name().'"]')->length);
        }
    }
}

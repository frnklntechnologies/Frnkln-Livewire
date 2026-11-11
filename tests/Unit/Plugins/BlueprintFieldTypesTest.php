<?php

use Plugins\Blueprints\FieldTypes\ColorFieldType;
use Plugins\Blueprints\FieldTypes\EmailFieldType;
use Plugins\Blueprints\FieldTypes\RadioFieldType;
use Plugins\Blueprints\FieldTypes\RangeFieldType;
use Plugins\Blueprints\FieldTypes\UrlFieldType;
use Plugins\Blueprints\Models\BlueprintField;
use Plugins\Blueprints\Registries\FieldTypeRegistry;
use Plugins\Blueprints\Support\BlueprintFormAdapter;

test('new field types are registered in FieldTypeRegistry', function () {
    /** @var FieldTypeRegistry $registry */
    $registry = app(FieldTypeRegistry::class);

    expect($registry->has('radio'))->toBeTrue()
        ->and($registry->has('range'))->toBeTrue()
        ->and($registry->has('color'))->toBeTrue()
        ->and($registry->has('email'))->toBeTrue()
        ->and($registry->has('url'))->toBeTrue();

    expect($registry->get('radio'))->toBeInstanceOf(RadioFieldType::class)
        ->and($registry->get('range'))->toBeInstanceOf(RangeFieldType::class)
        ->and($registry->get('color'))->toBeInstanceOf(ColorFieldType::class)
        ->and($registry->get('email'))->toBeInstanceOf(EmailFieldType::class)
        ->and($registry->get('url'))->toBeInstanceOf(UrlFieldType::class);
});

test('range field type handles options and validation rules', function () {
    $range = new RangeFieldType;
    $field = new BlueprintField([
        'name' => 'volume',
        'label' => 'Volume',
        'type' => 'range',
        'is_required' => true,
        'options' => ['min' => 10, 'max' => 90, 'step' => 5],
    ]);

    $rules = $range->getValidationRules($field);
    expect($rules)->toContain('required')
        ->toContain('numeric')
        ->toContain('min:10')
        ->toContain('max:90');

    expect($range->deserialize('45', $field))->toBe(45)
        ->and($range->deserialize(null, $field))->toEqual(10);
});

test('radio field type handles validation rules', function () {
    $radio = new RadioFieldType;
    $field = new BlueprintField([
        'name' => 'theme_mode',
        'label' => 'Theme',
        'type' => 'radio',
        'is_required' => false,
    ]);

    $rules = $radio->getValidationRules($field);
    expect($rules)->toContain('nullable')
        ->toContain('string');
});

test('blueprint form adapter converts radio and range fields properly', function () {
    $radioField = new BlueprintField([
        'name' => 'display_mode',
        'label' => 'Display Mode',
        'type' => 'radio',
        'options' => [
            'choices' => [
                ['value' => 'light', 'label' => 'Light'],
                ['value' => 'dark', 'label' => 'Dark'],
            ],
        ],
    ]);

    $convertedRadio = BlueprintFormAdapter::convertField($radioField);
    expect($convertedRadio)->not->toBeNull();
    $arrayRadio = $convertedRadio->toArray();
    expect($arrayRadio['type'])->toBe('radio')
        ->and($arrayRadio['options'])->toHaveCount(2);

    $rangeField = new BlueprintField([
        'name' => 'zoom_level',
        'label' => 'Zoom Level',
        'type' => 'range',
        'options' => [
            'min' => 1,
            'max' => 5,
            'step' => 1,
        ],
    ]);

    $convertedRange = BlueprintFormAdapter::convertField($rangeField);
    expect($convertedRange)->not->toBeNull();
    $arrayRange = $convertedRange->toArray();
    expect($arrayRange['type'])->toBe('range')
        ->and(((array) $arrayRange['extra'])['min'])->toBe(1)
        ->and(((array) $arrayRange['extra'])['max'])->toBe(5);
});

test('blueprint form adapter sets proper column span based on field width option', function () {
    $widths = [
        '100' => 12,
        '75' => 9,
        '66' => 8,
        '50' => 6,
        '33' => 4,
        '25' => 3,
        null => 12,
    ];

    foreach ($widths as $width => $expectedSpan) {
        $field = new BlueprintField([
            'name' => 'field_'.$width,
            'label' => 'Field '.$width,
            'type' => 'text',
            'options' => $width !== null ? ['width' => $width] : [],
        ]);

        $converted = BlueprintFormAdapter::convertField($field);
        expect($converted)->not->toBeNull();
        $array = $converted->toArray();
        expect($array['span'])->toBe($expectedSpan);
    }
});

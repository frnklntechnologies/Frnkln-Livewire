<?php

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('revisions snapshot and revert complex array data without double json encoding', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $initialSections = [
        [
            'id' => 'sec_1',
            'type' => 'container',
            'settings' => ['backgroundColor' => '#ffffff'],
            'rows' => [
                [
                    'id' => 'row_1',
                    'columns' => [
                        [
                            'id' => 'col_1',
                            'blocks' => [
                                ['id' => 'b_1', 'type' => 'core/heading', 'props' => ['text' => 'Version 1']],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $page = Page::create([
        'title' => 'Revision Test Page',
        'slug' => 'revision-test-page',
        'template' => 'default',
        'status' => 'draft',
        'builder_content' => ['sections' => $initialSections],
    ]);

    // Update page with Version 2 to produce a revision
    $updatedSections = [
        [
            'id' => 'sec_1',
            'type' => 'container',
            'settings' => ['backgroundColor' => '#000000'],
            'rows' => [
                [
                    'id' => 'row_1',
                    'columns' => [
                        [
                            'id' => 'col_1',
                            'blocks' => [
                                ['id' => 'b_1', 'type' => 'core/heading', 'props' => ['text' => 'Version 2']],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ];

    $page->update([
        'builder_content' => ['sections' => $updatedSections],
    ]);

    $revision = $page->revisions()->first();
    expect($revision)->not->toBeNull()
        ->and($revision->data)->toBeArray()
        ->and($revision->data['builder_content'])->toBeArray()
        ->and($revision->data['builder_content']['sections'][0]['rows'][0]['columns'][0]['blocks'][0]['props']['text'])->toBe('Version 1');

    // Revert to revision
    $reverted = $page->revertToRevision($revision->id);
    expect($reverted)->toBeTrue();

    $freshPage = $page->fresh();
    expect($freshPage->builder_content)->toBeArray()
        ->and($freshPage->builder_content['sections'][0]['rows'][0]['columns'][0]['blocks'][0]['props']['text'])->toBe('Version 1');
});

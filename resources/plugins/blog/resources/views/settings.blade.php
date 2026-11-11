@props([
    'settings' => [],
    'pages' => [],
])

@php
    $blogPage = old('blog_page', $settings['blog_page'] ?? '');
    $postsPerPage = old('posts_per_page', $settings['posts_per_page'] ?? 10);
    $enableSchema = old('enable_schema', $settings['enable_schema'] ?? true);
    $schemaType = old('schema_type', $settings['schema_type'] ?? 'Article');
@endphp

<x-layouts.system-settings>
    <div
        class="space-y-6"
        x-data="{
            enableSchema: {{ $enableSchema ? 'true' : 'false' }},
            postsPerPage: {{ $postsPerPage }}
        }"
    >
        <x-heading
            variant="xsmall"
            :title="trans_fb('blog::settings.title', 'Configurações do Blog')"
            :description="trans_fb('blog::settings.description', 'Configure a página principal, listagem de artigos e marcação estruturada de SEO.')" />

        <form method="POST" action="{{ route('settings.blog.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <x-ui.card>
                <x-card-head
                    icon="newspaper"
                    :title="trans_fb('blog::settings.title', 'Configurações do Blog')"
                    :description="trans_fb('blog::settings.description', 'Personalize como o blog é renderizado no site.')" />
                <x-ui.card-content class="space-y-6">
                    <div class="space-y-2">
                        <label for="blog_page" class="text-sm font-medium">
                            {{ trans_fb('blog::settings.fields.blog_page', 'Página do Blog') }}
                        </label>
                        @php
                            $blogPageOptions = collect([['value' => '', 'label' => trans_fb('blog::settings.placeholders.select_page', 'Selecione a página')]])
                                ->concat(collect($pages)->map(fn($p) => [
                                    'value' => (string) (is_array($p) ? $p['id'] : $p->id),
                                    'label' => is_array($p) ? $p['title'] : $p->title,
                                ]))->values()->all();
                        @endphp
                        <x-ui.combobox
                            id="blog_page"
                            name="blog_page"
                            :options="$blogPageOptions"
                            :value="$blogPage"
                            class="w-full"
                        />
                        <p class="text-xs text-muted-foreground">
                            {{ __('blog.settings.help.blog_page') }}
                        </p>
                    </div>

                    {{-- Posts Per Page --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <label for="posts_per_page" class="text-sm font-medium">
                                {{ __('blog.settings.fields.posts_per_page') }}
                            </label>
                            <span class="text-sm font-semibold text-muted-foreground" x-text="postsPerPage + ' artigos'"></span>
                        </div>
                        <input
                            id="posts_per_page"
                            name="posts_per_page"
                            type="range"
                            min="5"
                            max="25"
                            step="1"
                            :value="postsPerPage"
                            x-model.number="postsPerPage"
                            class="w-full accent-primary h-2 bg-muted rounded-lg appearance-none cursor-pointer" />
                        <div class="flex justify-between text-xs text-muted-foreground px-0.5">
                            <span>5</span>
                            <span>10</span>
                            <span>15</span>
                            <span>20</span>
                            <span>25</span>
                        </div>
                    </div>

                    {{-- Schema Org --}}
                    <div class="rounded-xl border border-border/80 p-4 space-y-4 bg-card/60">
                        <div class="flex items-center justify-between gap-4">
                            <div class="space-y-0.5">
                                <label for="enable_schema" class="text-sm font-medium cursor-pointer">
                                    {{ __('blog.settings.fields.enable_schema') }}
                                </label>
                                <p class="text-xs text-muted-foreground">
                                    {{ __('blog::views.settings.automatically_generates_structured_micro') }}
                                </p>
                            </div>
                            <x-ui.switch
                                name="enable_schema"
                                id="enable_schema"
                                :checked="$enableSchema"
                                x-model="enableSchema" />
                        </div>

                        <div x-show="enableSchema" class="pt-3 border-t border-border/60 space-y-2">
                            <label for="schema_type" class="text-sm font-medium">
                                {{ __('blog.settings.fields.schema_type') }}
                            </label>
                            <x-ui.combobox
                                id="schema_type"
                                name="schema_type"
                                :options="[
                                    ['value' => 'Article', 'label' => __('client.schema_article')],
                                    ['value' => 'NewsArticle', 'label' => __('client.schema_news_article')],
                                    ['value' => 'BlogPosting', 'label' => __('client.schema_blog_posting')],
                                ]"
                                :value="$schemaType"
                                :searchable="false"
                                class="w-full"
                            />
                        </div>
                    </div>
                </x-ui.card-content>
            </x-ui.card>

            {{-- Action bar (always aligned to the left, like the other settings pages) --}}
            <div class="flex items-center justify-start gap-3 pt-4 border-t">
                <x-ui.button type="submit">
                    <x-hugeicons-floppy-disk class="mr-2 h-4 w-4" />
                    <span>{{ __('settings.save_changes') }}</span>
                </x-ui.button>
            </div>
        </form>
    </div>
</x-layouts.system-settings>

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class EditLockRequest extends FormRequest
{
    /**
     * Map resource types to required authorization abilities.
     */
    protected const ABILITY_MAP = [
        'pages' => 'pages.edit',
        'page' => 'pages.edit',
        'posts' => 'blog.posts.edit',
        'post' => 'blog.posts.edit',
        'blog_posts' => 'blog.posts.edit',
        'blog.posts' => 'blog.posts.edit',
        'categories' => 'blog.categories.edit',
        'category' => 'blog.categories.edit',
        'blog_categories' => 'blog.categories.edit',
        'blog.categories' => 'blog.categories.edit',
        'sliders' => 'slider.edit',
        'slider' => 'slider.edit',
        'slider.sliders' => 'slider.edit',
        'users' => 'users.edit',
        'user' => 'users.edit',
        'roles' => 'roles.edit',
        'role' => 'roles.edit',
        'menus' => 'menus.edit',
        'menu' => 'menus.edit',
        'members' => 'members.edit',
        'member' => 'members.edit',
        'members.members' => 'members.edit',
        'contacts' => 'contacts.update',
        'contact' => 'contacts.update',
        'contacts.contacts' => 'contacts.update',
        'blueprints' => 'blueprints.edit',
        'blueprints.blueprints' => 'blueprints.edit',
        'faq.categories' => 'faq.categories.edit',
        'faq.faq_categories' => 'faq.categories.edit',
        'faq.items' => 'faq.items.edit',
        'faq.faq_items' => 'faq.items.edit',
        'kanban' => 'kanban.manage',
        'tasks' => 'kanban.manage',
        'task' => 'kanban.manage',
        'settings' => 'settings.general',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (! $user) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Admin'])) {
            return true;
        }

        $type = (string) $this->input('type');
        $ability = self::ABILITY_MAP[$type] ?? null;

        if ($ability !== null) {
            return Gate::allows($ability);
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', 'max:100'],
            'id' => ['required', 'string', 'max:100'],
        ];
    }
}

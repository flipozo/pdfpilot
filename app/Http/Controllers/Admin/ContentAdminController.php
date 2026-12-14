<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\BlogTag;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Page;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentAdminController extends Controller
{
    public function storePage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:160', Rule::unique('pages', 'slug')],
            'content' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
        ]);

        $slug = Str::slug(($validated['slug'] ?? null) ?: $validated['title']);
        $page = Page::query()->create([
            'title' => $validated['title'],
            'slug' => $slug,
            'content' => $validated['content'] ?? '',
            'meta_description' => $validated['meta_description'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $page->slug])->log('content.page_created');

        return response()->json(['ok' => true, 'page' => $page], 201);
    }

    public function updatePage(Request $request, Page $page): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'max:160', Rule::unique('pages', 'slug')->ignore($page->id)],
            'content' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'is_published' => ['boolean'],
        ]);

        $page->update([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['slug']),
            'content' => $validated['content'] ?? '',
            'meta_description' => $validated['meta_description'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $page->slug])->log('content.page_updated');

        return response()->json(['ok' => true, 'page' => $page->fresh()]);
    }

    public function destroyPage(Request $request, Page $page): JsonResponse
    {
        $slug = $page->slug;
        $page->delete();
        activity('admin')->causedBy($request->user())->withProperties(['target' => $slug])->log('content.page_deleted');

        return response()->json(['ok' => true]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('blog_categories', 'slug')],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $category = BlogCategory::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug(($validated['slug'] ?? null) ?: $validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $category->slug])->log('content.category_created');

        return response()->json(['ok' => true, 'category' => $category->loadCount('posts')], 201);
    }

    public function updateCategory(Request $request, BlogCategory $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('blog_categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug']),
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json(['ok' => true, 'category' => $category->fresh()->loadCount('posts')]);
    }

    public function destroyCategory(Request $request, BlogCategory $category): JsonResponse
    {
        $slug = $category->slug;
        $category->delete();
        activity('admin')->causedBy($request->user())->withProperties(['target' => $slug])->log('content.category_deleted');

        return response()->json(['ok' => true]);
    }

    public function storeTag(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('blog_tags', 'slug')],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $tag = BlogTag::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug(($validated['slug'] ?? null) ?: $validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $tag->slug])->log('content.tag_created');

        return response()->json(['ok' => true, 'tag' => $tag], 201);
    }

    public function updateTag(Request $request, BlogTag $tag): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('blog_tags', 'slug')->ignore($tag->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $tag->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug']),
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json(['ok' => true, 'tag' => $tag->fresh()]);
    }

    public function destroyTag(Request $request, BlogTag $tag): JsonResponse
    {
        $slug = $tag->slug;
        $tag->delete();
        activity('admin')->causedBy($request->user())->withProperties(['target' => $slug])->log('content.tag_deleted');

        return response()->json(['ok' => true]);
    }

    public function storeTag(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', Rule::unique('blog_tags', 'slug')],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $tag = BlogTag::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug(($validated['slug'] ?? null) ?: $validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $tag->slug])->log('content.tag_created');

        return response()->json(['ok' => true, 'tag' => $tag->loadCount('posts')], 201);
    }

    public function updateTag(Request $request, BlogTag $tag): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', Rule::unique('blog_tags', 'slug')->ignore($tag->id)],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $tag->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['slug']),
            'description' => $validated['description'] ?? null,
        ]);

        activity('admin')->causedBy($request->user())->withProperties(['target' => $tag->slug])->log('content.tag_updated');

        return response()->json(['ok' => true, 'tag' => $tag->fresh()->loadCount('posts')]);
    }

    public function destroyTag(Request $request, BlogTag $tag): JsonResponse
    {
        $slug = $tag->slug;
        $tag->delete();
        activity('admin')->causedBy($request->user())->withProperties(['target' => $slug])->log('content.tag_deleted');

        return response()->json(['ok' => true]);
    }

    public function storePost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('blog_posts', 'slug')],
            'blog_category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:blog_tags,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'is_published' => ['boolean'],
        ]);

        $isPublished = (bool) ($validated['is_published'] ?? true);
        $post = BlogPost::query()->create([
            'title' => $validated['title'],
            'slug' => Str::slug(($validated['slug'] ?? null) ?: $validated['title']),
            'blog_category_id' => $validated['blog_category_id'] ?? null,
            'user_id' => $request->user()?->id,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        if (isset($validated['tag_ids'])) {
            $post->tags()->sync($validated['tag_ids']);
        }

        activity('admin')->causedBy($request->user())->withProperties(['target' => $post->slug])->log('content.post_created');

        return response()->json(['ok' => true, 'post' => $post->load(['category:id,name,slug', 'tags:id,name,slug'])], 201);
    }

    public function updatePost(Request $request, BlogPost $post): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('blog_posts', 'slug')->ignore($post->id)],
            'blog_category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:blog_tags,id'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'is_published' => ['boolean'],
        ]);

        $isPublished = (bool) ($validated['is_published'] ?? true);
        $post->update([
            'title' => $validated['title'],
            'slug' => Str::slug($validated['slug']),
            'blog_category_id' => $validated['blog_category_id'] ?? null,
            'excerpt' => $validated['excerpt'] ?? null,
            'content' => $validated['content'],
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($post->published_at ?? now()) : null,
        ]);

        if (isset($validated['tag_ids'])) {
            $post->tags()->sync($validated['tag_ids']);
        }

        activity('admin')->causedBy($request->user())->withProperties(['target' => $post->slug])->log('content.post_updated');

        return response()->json(['ok' => true, 'post' => $post->fresh()->load(['category:id,name,slug', 'tags:id,name,slug'])]);
    }

    public function destroyPost(Request $request, BlogPost $post): JsonResponse
    {
        $slug = $post->slug;
        $post->delete();
        activity('admin')->causedBy($request->user())->withProperties(['target' => $slug])->log('content.post_deleted');

        return response()->json(['ok' => true]);
    }

    public function storeFaq(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['boolean'],
        ]);

        $faq = Faq::query()->create([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'category' => $validated['category'] ?? 'General',
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        return response()->json(['ok' => true, 'faq' => $faq], 201);
    }

    public function updateFaq(Request $request, Faq $faq): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_published' => ['boolean'],
        ]);

        $faq->update([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'category' => $validated['category'] ?? 'General',
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        return response()->json(['ok' => true, 'faq' => $faq->fresh()]);
    }

    public function destroyFaq(Faq $faq): JsonResponse
    {
        $faq->delete();

        return response()->json(['ok' => true]);
    }

    public function toggleMessageRead(ContactMessage $message): JsonResponse
    {
        $message->update(['is_read' => ! $message->is_read]);

        return response()->json(['ok' => true, 'is_read' => $message->is_read]);
    }

    public function destroyMessage(ContactMessage $message): JsonResponse
    {
        $message->delete();

        return response()->json(['ok' => true]);
    }
}

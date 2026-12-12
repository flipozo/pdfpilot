<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ContentController extends Controller
{
    public function showPage(string $slug): Response
    {
        $page = Page::query()
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return Inertia::render('Content/Page', [
            'page' => [
                'title' => $page->title,
                'slug' => $page->slug,
                'content' => $page->content,
                'meta_description' => $page->meta_description,
            ],
        ]);
    }

    public function blogIndex(Request $request): Response
    {
        $categorySlug = trim((string) $request->query('category', ''));

        $postsQuery = BlogPost::query()
            ->with('category:id,name,slug')
            ->where('is_published', true)
            ->latest('published_at');

        if ($categorySlug !== '') {
            $postsQuery->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        return Inertia::render('Content/BlogIndex', [
            'posts' => $postsQuery->paginate(12)->through(fn (BlogPost $post): array => [
                'id' => $post->id,
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'category' => $post->category ? ['name' => $post->category->name, 'slug' => $post->category->slug] : null,
                'published_at' => $post->published_at?->toDateString(),
            ]),
            'categories' => BlogCategory::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'activeCategory' => $categorySlug,
        ]);
    }

    public function blogShow(string $slug): Response
    {
        $post = BlogPost::query()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        return Inertia::render('Content/BlogShow', [
            'post' => [
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'content' => $post->content,
                'category' => $post->category ? ['name' => $post->category->name, 'slug' => $post->category->slug] : null,
                'author' => $post->author?->name ?? 'Admin',
                'published_at' => $post->published_at?->toDateString(),
            ],
        ]);
    }

    public function faq(): Response
    {
        $faqs = Faq::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'question', 'answer', 'category']);

        return Inertia::render('Content/Faq', [
            'faqs' => $faqs,
        ]);
    }

    public function contactShow(): Response
    {
        $config = array_merge(
            Setting::defaults()['contact_form'],
            (array) Setting::getValue('contact_form', []),
        );

        abort_if(empty($config['enabled']), 404);

        return Inertia::render('Content/Contact', [
            'contactConfig' => $config,
        ]);
    }

    public function contactStore(Request $request): RedirectResponse
    {
        $config = array_merge(
            Setting::defaults()['contact_form'],
            (array) Setting::getValue('contact_form', []),
        );

        abort_if(empty($config['enabled']), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $msg = ContactMessage::query()->create([
            ...$validated,
            'ip_address' => $request->ip(),
        ]);

        $recipient = trim((string) ($config['recipient_email'] ?? ''));
        if ($recipient !== '') {
            try {
                Mail::raw(
                    "From: {$msg->name} ({$msg->email})\nSubject: ".($msg->subject ?? 'Contact Message')."\n\n{$msg->message}",
                    function ($mail) use ($recipient, $msg): void {
                        $mail->to($recipient)
                            ->replyTo($msg->email, $msg->name)
                            ->subject('[Contact] '.($msg->subject ?: 'New message'));
                    },
                );
            } catch (Throwable) {
                // Keep message stored even if mail transport fails
            }
        }

        return back()->with('success', (string) ($config['success_message'] ?? 'Thanks! Your message has been received.'));
    }
}

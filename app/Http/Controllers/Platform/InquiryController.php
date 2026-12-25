<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Mail\InquiryReplyMail;
use App\Models\ActivityLog;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/** Enquiries inbox: contact-form messages, with status, internal notes and email replies. */
class InquiryController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), Inquiry::STATUSES) ? $request->query('status') : null;
        $topic = in_array($request->query('topic'), Inquiry::TOPICS, true) ? $request->query('topic') : null;
        $search = trim((string) $request->query('q'));

        $inquiries = Inquiry::query()
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->where('status', '!=', Inquiry::STATUS_CLOSED))
            ->when($topic, fn ($q) => $q->where('topic', $topic))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('company', 'like', "%{$search}%")
                ->orWhere('message', 'like', "%{$search}%")))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $counts = Inquiry::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('platform.inquiries.index', compact('inquiries', 'status', 'topic', 'search', 'counts'));
    }

    public function show(Inquiry $inquiry): View
    {
        if ($inquiry->status === Inquiry::STATUS_NEW) {
            $inquiry->update(['status' => Inquiry::STATUS_OPEN]);
        }

        $inquiry->load('replies.author');
        $others = Inquiry::where('email', $inquiry->email)->whereKeyNot($inquiry->id)->latest()->limit(5)->get();

        return view('platform.inquiries.show', compact('inquiry', 'others'));
    }

    public function update(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Inquiry::STATUSES))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $inquiry->update($data);
        ActivityLog::record('inquiries', "Marked the enquiry from {$inquiry->name} as {$inquiry->statusLabel()}", route('platform.inquiries.show', $inquiry));

        return back()->with('success', 'Enquiry updated.');
    }

    public function reply(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'min:2', 'max:10000'],
        ]);

        $reply = $inquiry->replies()->make($data + ['user_id' => $request->user()->id]);

        try {
            Mail::to($inquiry->email, $inquiry->name)->send(new InquiryReplyMail($inquiry, $reply));
        } catch (Throwable $e) {
            Log::warning('Enquiry reply email failed', ['inquiry_id' => $inquiry->id, 'error' => $e->getMessage()]);

            return back()->withInput()->withErrors(['body' => 'The reply could not be sent, so it was not saved. Check the email settings and try again.']);
        }

        $reply->save();
        $inquiry->update(['status' => Inquiry::STATUS_REPLIED, 'replied_at' => now()]);
        ActivityLog::record('inquiries', "Replied to {$inquiry->name} ({$inquiry->email})", route('platform.inquiries.show', $inquiry));

        return back()->with('success', "Reply sent to {$inquiry->email}.");
    }

    public function destroy(Inquiry $inquiry): RedirectResponse
    {
        $inquiry->delete();
        ActivityLog::record('inquiries', "Deleted the enquiry from {$inquiry->name}");

        return redirect()->route('platform.inquiries.index')->with('success', 'Enquiry deleted.');
    }
}

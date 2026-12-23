<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;
use Inertia\Response;

class SupportDeskController extends Controller
{
    public function index(): Response
    {
        $status = $this->api('get', '/status');
        $tickets = $this->api('get', '/tickets');

        return Inertia::render('Admin/Support/Index', [
            'licenseStatus' => $status,
            'tickets' => $tickets['tickets'] ?? $tickets['data'] ?? (is_array($tickets) && array_is_list($tickets) ? $tickets : []),
            'domain' => $this->domain(),
            'remote' => $this->baseUrl(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
            'priority' => ['nullable', 'string', 'max:40'],
            'name' => ['nullable', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:160'],
        ]);

        $user = $request->user();
        $payload = [
            'subject' => $data['subject'],
            'message' => $data['message'],
            'priority' => $data['priority'] ?? 'normal',
            'name' => $data['name'] ?? $user?->name,
            'email' => $data['email'] ?? $user?->email,
        ];

        $result = $this->api('post', '/tickets', $payload);

        if (($result['_http'] ?? 200) >= 400) {
            return back()->with('error', $result['message'] ?? 'Could not create support ticket.');
        }

        return back()->with('success', 'Support ticket created.');
    }

    public function show(string $id): Response
    {
        $ticket = $this->api('get', '/tickets/'.$id);

        return Inertia::render('Admin/Support/Show', [
            'ticket' => $ticket,
            'domain' => $this->domain(),
        ]);
    }

    public function reply(Request $request, string $id)
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:10000'],
        ]);

        $result = $this->api('post', '/tickets/'.$id.'/reply', $data);

        if (($result['_http'] ?? 200) >= 400) {
            return back()->with('error', $result['message'] ?? 'Reply failed.');
        }

        return back()->with('success', 'Reply sent.');
    }

    public function close(string $id)
    {
        $result = $this->api('post', '/tickets/'.$id.'/close');

        if (($result['_http'] ?? 200) >= 400) {
            return back()->with('error', $result['message'] ?? 'Could not close ticket.');
        }

        return back()->with('success', 'Ticket closed.');
    }

    protected function baseUrl(): string
    {
        return rtrim((string) env('SUPPORT_REMOTE_URL', 'https://surokkhait.com'), '/');
    }

    protected function domain(): string
    {
        $raw = strtolower(trim((string) request()->getHost()));
        $raw = preg_replace('#^www\.#', '', $raw) ?? $raw;

        return explode(':', $raw)[0] ?? $raw;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function api(string $method, string $path, array $payload = []): array
    {
        $key = (string) env('SUPPORT_LICENSE_KEY', env('LICENSE_KEY', ''));

        if ($key === '') {
            return ['_http' => 400, 'message' => 'SUPPORT_LICENSE_KEY is not set.'];
        }

        try {
            $request = Http::timeout(25)
                ->acceptJson()
                ->withHeaders([
                    'X-License-Key' => $key,
                    'X-Site-Domain' => $this->domain(),
                ]);

            $url = $this->baseUrl().'/api/support/v1'.$path;
            $response = $method === 'get'
                ? $request->get($url, $payload)
                : $request->asForm()->post($url, $payload);

            $json = $response->json();
            if (! is_array($json)) {
                $json = ['message' => $response->body()];
            }
            $json['_http'] = $response->status();

            return $json;
        } catch (\Throwable $e) {
            return ['_http' => 500, 'message' => $e->getMessage()];
        }
    }
}

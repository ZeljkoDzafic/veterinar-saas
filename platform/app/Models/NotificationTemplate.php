<?php

namespace App\Models;

class NotificationTemplate extends BaseModel
{
    protected $table = 'notification_templates';

    protected $fillable = [
        'organization_id',
        'key',
        'channel',
        'subject',
        'body',
        'variables',
        'is_active',
    ];

    protected $casts = [
        'subject' => 'array',
        'body' => 'array',
        'variables' => 'array',
    ];

    public function getSubject(string $locale = 'bs'): string
    {
        return $this->subject[$locale] ?? $this->subject['bs'] ?? '';
    }

    public function getBody(string $locale = 'bs'): string
    {
        return $this->body[$locale] ?? $this->body['bs'] ?? '';
    }

    public function render(array $variables, string $locale = 'bs'): array
    {
        $subject = $this->getSubject($locale);
        $body = $this->getBody($locale);

        foreach ($variables as $key => $value) {
            $subject = str_replace("{{$key}}", $value, $subject);
            $body = str_replace("{{$key}}", $value, $body);
        }

        return ['subject' => $subject, 'body' => $body];
    }
}

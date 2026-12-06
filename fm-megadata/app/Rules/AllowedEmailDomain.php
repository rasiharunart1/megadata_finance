<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Email pendaftaran harus memakai domain yang diizinkan (security.registration.allowed_email_domains,
 * bawaan: gmail.com). Pencocokan domain persis, tanpa subdomain: "x@mail.gmail.com" ditolak.
 */
class AllowedEmailDomain implements ValidationRule
{
    /** @param  list<string>|null  $domains */
    public function __construct(private ?array $domains = null)
    {
        $this->domains ??= (array) config('security.registration.allowed_email_domains', ['gmail.com']);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->domains === []) {
            return;
        }

        $domain = strtolower((string) substr(strrchr((string) $value, '@') ?: '', 1));

        if (! in_array($domain, $this->domains, true)) {
            $list = implode(', ', array_map(fn ($d) => '@'.$d, $this->domains));
            $fail("Pendaftaran hanya menerima alamat {$list}.");
        }
    }
}
